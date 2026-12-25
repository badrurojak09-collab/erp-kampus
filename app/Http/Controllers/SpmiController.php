<?php

namespace App\Http\Controllers;

use App\Models\AkreditasiInstitusi;
use App\Models\AmiPeriode;
use App\Models\AmiTemuan;
use App\Models\AmiTugas;
use App\Models\Prodi;
use App\Models\Rtm;
use App\Models\SpmiDokumen;
use App\Models\SpmiSiklus;
use App\Models\SpmiStandar;
use App\Models\TahunAkademik;
use App\Services\GoogleDriveService;
use App\Services\UnggahanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SpmiController extends Controller
{
    public function index(): View
    {
        $this->pastikanStafMutu();

        $dokumen = SpmiDokumen::with(['prodi', 'unitKerja'])
            ->orderByDesc('tahun')
            ->orderByDesc('id')
            ->get();

        $tahunAktif = TahunAkademik::aktif()->first();
        $siklusAktif = SpmiSiklus::with(['tahunAkademik', 'items.standar'])
            ->when($tahunAktif, fn ($query) => $query->where('tahun_akademik_id', $tahunAktif->id))
            ->orderByDesc('id')
            ->first();

        if ($siklusAktif === null) {
            $siklusAktif = SpmiSiklus::with(['tahunAkademik', 'items.standar'])->orderByDesc('id')->first();
        }

        $capaianStandar = collect();

        if ($siklusAktif) {
            $capaianStandar = $siklusAktif->items
                ->groupBy('standar_id')
                ->map(function (Collection $items) {
                    $standar = $items->first()->standar;
                    $totalTarget = (float) $items->sum(fn ($item) => (float) $item->target);
                    $totalRealisasi = (float) $items->sum(fn ($item) => (float) ($item->realisasi ?? 0));

                    return [
                        'standar' => $standar?->nama ?? '-',
                        'kode' => $standar?->kode ?? '-',
                        'target' => $totalTarget,
                        'realisasi' => $totalRealisasi,
                        'persentase' => $totalTarget > 0 ? round($totalRealisasi / $totalTarget * 100, 1) : null,
                    ];
                })
                ->values();
        }

        $akreditasiProdi = Prodi::with('akreditasiTerbaru')->orderBy('nama')->get();

        $hampirHabis = $akreditasiProdi
            ->map(fn (Prodi $prodi) => $prodi->akreditasiTerbaru)
            ->filter(fn ($akreditasi) => $akreditasi !== null && in_array($akreditasi->status_peringatan, ['segera', 'kritis', 'kedaluwarsa'], true))
            ->values();

        $siklusBerjalan = SpmiSiklus::with(['tahunAkademik', 'items'])
            ->whereIn('status', ['direncanakan', 'berjalan', 'dievaluasi'])
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('spmi.index', [
            'dokumen' => $dokumen,
            'dokumenBerlaku' => $dokumen->where('status', 'berlaku')->count(),
            'ringkasan' => [
                'standar' => SpmiStandar::count(),
                'standar_aktif' => SpmiStandar::where('is_aktif', true)->count(),
                'dokumen' => $dokumen->count(),
                'berlaku' => $dokumen->where('status', 'berlaku')->count(),
                'siklus' => SpmiSiklus::count(),
                'siklus_berjalan' => SpmiSiklus::where('status', 'berjalan')->count(),
                'temuan_terbuka' => AmiTemuan::whereIn('status', ['terbuka', 'dalam_perbaikan'])->count(),
                'temuan_selesai' => AmiTemuan::where('status', 'selesai')->count(),
                'periode_ami' => AmiPeriode::count(),
                'akreditasi_hampir_habis' => $hampirHabis->count(),
                'prodi' => $akreditasiProdi->count(),
                'rtm' => Rtm::count(),
            ],
            'siklusAktif' => $siklusAktif,
            'siklusBerjalan' => $siklusBerjalan,
            'capaianStandar' => $capaianStandar,
            'akreditasiProdi' => $akreditasiProdi,
            'hampirHabis' => $hampirHabis,
            'jadwalAudit' => AmiTugas::with(['periode', 'auditor', 'unitKerja', 'prodi'])
                ->whereDate('tanggal', '>=', today())
                ->orderBy('tanggal')
                ->limit(5)
                ->get(),
            'jadwalRtm' => Rtm::whereDate('tanggal', '>=', today())->orderBy('tanggal')->limit(5)->get(),
            'bisaKelola' => (bool) auth()->user()?->isAdminSpmi(),
        ]);
    }

    public function unggah(Request $request, GoogleDriveService $drive): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:200'],
            'kode' => ['nullable', 'string', 'max:50'],
            'jenis' => ['required', Rule::in(array_keys(SpmiDokumen::opsiJenis()))],
            'versi' => ['nullable', 'string', 'max:20'],
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'tanggal_terbit' => ['nullable', 'date'],
            'status' => ['required', Rule::in(array_keys(SpmiDokumen::opsiStatus()))],
            'dasar_hukum' => ['nullable', 'string', 'max:2000'],
            'prodi_id' => ['nullable', 'integer', 'exists:prodi,id'],
            'unit_kerja_id' => ['nullable', 'integer', 'exists:unit_kerja,id'],
            'pemilik' => ['nullable', 'string', 'max:150'],
            'ringkasan' => ['nullable', 'string', 'max:3000'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:8192'],
        ]);

        $berkas = $request->file('file');
        $unggahan = app(UnggahanService::class);
        $path = null;
        $hasilUpload = null;
        if ($unggahan->gdriveAktif()) {
            $hasilUpload = $unggahan->simpan($berkas, 'spmi', now()->year);
            $path = $hasilUpload['driver'] === 'lokal' ? $hasilUpload['path'] : null;
            $dokumen = SpmiDokumen::create(array_merge($data, [
                'file' => $path,
                'penyimpanan' => $hasilUpload['driver'],
                'drive_file_id' => $hasilUpload['drive_id'],
                'drive_url' => $hasilUpload['url'],
            ]));
        } else {
            $path = $berkas->store('spmi', 'unggahan');
            $dokumen = SpmiDokumen::create(array_merge($data, [
                'file' => $path,
                'penyimpanan' => 'lokal',
            ]));
            $drive->unggahBerkasSpmi(
                $dokumen,
                $path,
                $berkas->getClientOriginalName(),
                $berkas->getMimeType() ?: 'application/octet-stream',
            );
        }

        return back()->with('sukses', 'Dokumen SPMI disimpan.');
    }

    public function sinkronDrive(GoogleDriveService $drive): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $hasil = $drive->unggahDokumenLama();

        return back()->with($hasil['berhasil'] > 0 || $hasil['gagal'] === 0 ? 'sukses' : 'gagal', $hasil['pesan']);
    }

    /**
     * Halaman Informasi Mutu untuk dosen dan mahasiswa (read-only).
     */
    public function informasi(): View
    {
        return view('spmi.informasi', [
            'dokumen' => SpmiDokumen::with(['prodi', 'unitKerja'])
                ->where('status', 'berlaku')
                ->orderByDesc('tahun')
                ->orderByDesc('id')
                ->get(),
            'akreditasiProdi' => Prodi::with('akreditasiTerbaru')->orderBy('nama')->get(),
            'institusi' => AkreditasiInstitusi::aktif(),
        ]);
    }
}
