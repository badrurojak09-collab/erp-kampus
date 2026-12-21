<?php

namespace App\Http\Controllers;

use App\Http\Requests\MbkmAktivitasRequest;
use App\Http\Requests\MbkmKonversiRequest;
use App\Http\Requests\MbkmProgramRequest;
use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\MbkmAktivitas;
use App\Models\MbkmKonversi;
use App\Models\MbkmPendaftar;
use App\Models\MbkmProgram;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use App\Services\ExcelService;
use App\Services\MbkmService;
use App\Services\PdfService;
use App\Services\QrCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class MbkmController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', MbkmProgram::class);

        $pengguna = $request->user();
        $program = MbkmProgram::query()
            ->with(['tahunAkademik'])
            ->withCount(['pendaftar' => fn ($query) => $query->whereNotIn('status', ['ditolak', 'batal'])])
            ->when($pengguna->isMahasiswa(), fn ($query) => $query->where('status', 'buka'))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $pendaftaran = MbkmPendaftar::query()
            ->with(['program.tahunAkademik', 'mahasiswa.prodi', 'dosenPembimbing'])
            ->withCount('aktivitas')
            ->when($pengguna->isMahasiswa(), fn ($query) => $query->where('mahasiswa_id', $pengguna->mahasiswa_id ?? 0))
            ->when($pengguna->isDosen(), fn ($query) => $query->where('dosen_pembimbing_id', $pengguna->dosen_id ?? 0))
            ->when($request->filled('status_pendaftar'), fn ($query) => $query->where('status', $request->query('status_pendaftar')))
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'halaman_pendaftar')
            ->withQueryString();

        return view('mbkm.index', [
            'program' => $program,
            'pendaftaran' => $pendaftaran,
            'daftarSaya' => $pengguna->isMahasiswa()
                ? MbkmPendaftar::where('mahasiswa_id', $pengguna->mahasiswa_id ?? 0)->pluck('program_id')->all()
                : [],
            'statusTerpilih' => $request->query('status'),
            'statusPendaftarTerpilih' => $request->query('status_pendaftar'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', MbkmProgram::class);

        return view('mbkm.program-form', [
            'program' => new MbkmProgram(['status' => 'buka', 'jenis' => 'magang', 'sks_akui' => 6, 'kuota' => 10]),
            'tahunAkademik' => TahunAkademik::orderByDesc('tahun')->orderByDesc('semester')->get(),
        ]);
    }

    public function store(MbkmProgramRequest $request, MbkmService $service): RedirectResponse
    {
        $this->authorize('create', MbkmProgram::class);

        MbkmProgram::create($request->validated() + [
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('mbkm.index')->with('sukses', 'Program MBKM berhasil dibuat.');
    }

    public function edit(MbkmProgram $program): View
    {
        $this->authorize('update', $program);

        return view('mbkm.program-form', [
            'program' => $program,
            'tahunAkademik' => TahunAkademik::orderByDesc('tahun')->orderByDesc('semester')->get(),
        ]);
    }

    public function update(MbkmProgramRequest $request, MbkmProgram $program): RedirectResponse
    {
        $this->authorize('update', $program);

        $program->update($request->validated());

        return redirect()->route('mbkm.index')->with('sukses', 'Program MBKM berhasil diperbarui.');
    }

    public function destroy(MbkmProgram $program): RedirectResponse
    {
        $this->authorize('delete', $program);

        $program->delete();

        return redirect()->route('mbkm.index')->with('sukses', 'Program MBKM berhasil dihapus.');
    }

    public function showProgram(MbkmProgram $program): View
    {
        $this->authorize('view', $program);

        $program->load([
            'tahunAkademik',
            'pendaftar.mahasiswa.prodi',
            'pendaftar.dosenPembimbing',
        ]);

        return view('mbkm.program-show', [
            'program' => $program,
            'sudahDaftar' => auth()->user()->isMahasiswa()
                && $program->pendaftar->contains('mahasiswa_id', auth()->user()->mahasiswa_id),
        ]);
    }

    public function daftar(Request $request, MbkmProgram $program, MbkmService $service): RedirectResponse
    {
        $this->authorize('create', MbkmPendaftar::class);

        $mahasiswa = $request->user()->mahasiswa;
        abort_if($mahasiswa === null, 403, 'Akun Anda belum terhubung ke data mahasiswa.');

        $pendaftar = $service->daftar($mahasiswa, $program);

        return redirect()->route('mbkm.pendaftaran.show', $pendaftar)->with('sukses', 'Pendaftaran MBKM berhasil dikirim.');
    }

    public function showPendaftaran(MbkmPendaftar $pendaftar): View
    {
        $this->authorize('view', $pendaftar);

        $pendaftar->load([
            'program.tahunAkademik',
            'mahasiswa.prodi',
            'dosenPembimbing',
            'aktivitas',
            'konversi.mataKuliah',
            'konversi.kelas',
            'konversi.disahkanOleh',
        ]);

        $pengguna = auth()->user();

        $mataKuliah = $pendaftar->mahasiswa
            ? MataKuliah::query()
                ->where('prodi_id', $pendaftar->mahasiswa->prodi_id)
                ->orderBy('kode')
                ->get()
            : collect();

        $kelas = Kelas::query()
            ->where('tahun_akademik_id', $pendaftar->program?->tahun_akademik_id)
            ->with('mataKuliah')
            ->orderBy('mata_kuliah_id')
            ->get();

        return view('mbkm.pendaftaran-show', [
            'pendaftar' => $pendaftar,
            'bisaKelola' => $pengguna->can('kelola', $pendaftar),
            'bisaIsiAktivitas' => $pengguna->can('isiAktivitas', $pendaftar),
            'bisaBimbing' => $pengguna->can('bimbing', $pendaftar),
            'daftarDosen' => $pengguna->isAdminAkademik() ? Dosen::aktif()->orderBy('nama')->get() : collect(),
            'mataKuliah' => $mataKuliah,
            'kelas' => $kelas,
        ]);
    }

    public function terima(Request $request, MbkmPendaftar $pendaftar, MbkmService $service): RedirectResponse
    {
        $this->authorize('kelola', $pendaftar);

        $data = $request->validate([
            'dosen_pembimbing_id' => ['nullable', 'integer', 'exists:dosen,id'],
        ]);

        $service->terima($pendaftar, $request->user(), isset($data['dosen_pembimbing_id']) ? (int) $data['dosen_pembimbing_id'] : null);

        return back()->with('sukses', 'Pendaftar MBKM diterima.');
    }

    public function tolak(Request $request, MbkmPendaftar $pendaftar, MbkmService $service): RedirectResponse
    {
        $this->authorize('kelola', $pendaftar);

        $data = $request->validate([
            'catatan' => ['required', 'string', 'min:3', 'max:2000'],
        ], [], ['catatan' => 'alasan penolakan']);

        $service->tolak($pendaftar, $data['catatan']);

        return back()->with('sukses', 'Pendaftar MBKM ditolak.');
    }

    public function mulai(MbkmPendaftar $pendaftar, MbkmService $service): RedirectResponse
    {
        $this->authorize('kelola', $pendaftar);

        $service->mulai($pendaftar);

        return back()->with('sukses', 'Kegiatan MBKM dimulai.');
    }

    public function selesai(MbkmPendaftar $pendaftar, MbkmService $service): RedirectResponse
    {
        $this->authorize('bimbing', $pendaftar);

        $service->selesai($pendaftar);

        return back()->with('sukses', 'Kegiatan MBKM ditandai selesai.');
    }

    public function tambahAktivitas(MbkmAktivitasRequest $request, MbkmPendaftar $pendaftar, MbkmService $service): RedirectResponse
    {
        $this->authorize('isiAktivitas', $pendaftar);

        $data = $request->validated();
        $data['file_bukti'] = $request->file('file_bukti');

        $service->tambahAktivitas($pendaftar, $data);

        return back()->with('sukses', 'Aktivitas MBKM disimpan.');
    }

    public function catatanDosen(Request $request, MbkmAktivitas $aktivitas, MbkmService $service): RedirectResponse
    {
        $pendaftar = $aktivitas->pendaftar;
        abort_if($pendaftar === null, 404);
        $this->authorize('bimbing', $pendaftar);

        $data = $request->validate([
            'catatan_dosen' => ['required', 'string', 'max:2000'],
        ]);

        $service->catatCatatanDosen($aktivitas, $data['catatan_dosen']);

        return back()->with('sukses', 'Catatan dosen disimpan.');
    }

    public function tambahKonversi(MbkmKonversiRequest $request, MbkmPendaftar $pendaftar, MbkmService $service): RedirectResponse
    {
        $this->authorize('kelola', $pendaftar);

        $data = $request->validated();

        if (! empty($data['kelas_id'])) {
            $kelas = Kelas::find($data['kelas_id']);

            if ($kelas !== null && (int) $kelas->mata_kuliah_id !== (int) $data['mata_kuliah_id']) {
                return back()->withInput()->withErrors(['kelas_id' => 'Kelas tidak sesuai dengan mata kuliah yang dipilih.']);
            }
        }

        $service->tambahKonversi($pendaftar, $data);

        return back()->with('sukses', 'Mata kuliah konversi ditambahkan.');
    }

    public function nilaiKonversi(Request $request, MbkmKonversi $konversi, MbkmService $service): RedirectResponse
    {
        $pendaftar = $konversi->pendaftar;
        abort_if($pendaftar === null, 404);
        $this->authorize('bimbing', $pendaftar);

        $data = $request->validate([
            'nilai_angka' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $service->nilaiKonversi($konversi, (float) $data['nilai_angka']);

        return back()->with('sukses', 'Nilai konversi disimpan.');
    }

    public function sahkanKonversi(MbkmKonversi $konversi, MbkmService $service): RedirectResponse
    {
        $pendaftar = $konversi->pendaftar;
        abort_if($pendaftar === null, 404);
        $this->authorize('kelola', $pendaftar);

        $service->sahkanKonversi($konversi, auth()->user());

        return back()->with('sukses', 'Konversi disahkan dan nilai masuk ke KHS mahasiswa.');
    }

    public function tolakKonversi(MbkmKonversi $konversi, MbkmService $service): RedirectResponse
    {
        $pendaftar = $konversi->pendaftar;
        abort_if($pendaftar === null, 404);
        $this->authorize('kelola', $pendaftar);

        $service->tolakKonversi($konversi);

        return back()->with('sukses', 'Konversi ditolak.');
    }

    public function transkrip(Request $request): View
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_if($mahasiswa === null, 403, 'Akun Anda belum terhubung ke data mahasiswa.');

        $konversi = MbkmKonversi::query()
            ->where('status', 'disetujui')
            ->whereHas('pendaftar', fn ($query) => $query->where('mahasiswa_id', $mahasiswa->id))
            ->with(['mataKuliah', 'pendaftar.program'])
            ->orderByDesc('disahkan_at')
            ->get();

        return view('mbkm.transkrip', [
            'mahasiswa' => $mahasiswa,
            'konversi' => $konversi,
        ]);
    }

    public function suratCetak(MbkmPendaftar $pendaftar, QrCodeService $qr, PdfService $pdf): Response|RedirectResponse
    {
        return $this->renderSurat($pendaftar, $qr, $pdf, false);
    }

    public function suratPdf(MbkmPendaftar $pendaftar, QrCodeService $qr, PdfService $pdf): Response|RedirectResponse
    {
        return $this->renderSurat($pendaftar, $qr, $pdf, true);
    }

    public function verifikasi(string $token): View
    {
        $pendaftar = MbkmPendaftar::with(['mahasiswa.prodi', 'program', 'konversi.mataKuliah'])
            ->where('token_verifikasi', $token)
            ->firstOrFail();

        return view('mbkm.verifikasi', [
            'pendaftar' => $pendaftar,
            'valid' => in_array($pendaftar->status, ['diterima', 'berjalan', 'selesai'], true),
        ]);
    }

    public function laporan(Request $request, MbkmService $service): View
    {
        $this->pastikanAdmin();

        $filter = $this->filterLaporan($request);

        return view('mbkm.laporan', [
            'filter' => $filter,
            'prodi' => Prodi::orderBy('nama')->get(),
            'tahunAkademik' => TahunAkademik::orderByDesc('tahun')->orderByDesc('semester')->get(),
            'baris' => $service->barisLaporan($filter),
        ]);
    }

    public function laporanXlsx(Request $request, MbkmService $service, ExcelService $excel): BinaryFileResponse
    {
        $this->pastikanAdmin();

        $baris = collect($service->barisLaporan($this->filterLaporan($request)))->map(fn (array $item) => [
            $item['nim'], $item['nama'], $item['prodi'], $item['program'], $item['jenis'], $item['mitra'],
            $item['tahun'], $item['status'], $item['dosen'], $item['mata_kuliah'], $item['sks'],
            $item['nilai_angka'], $item['nilai_huruf'], $item['status_konversi'],
        ])->all();

        return $excel->ekspor(
            'laporan-mbkm-per-prodi.xlsx',
            'Laporan MBKM',
            ['NIM', 'Nama', 'Prodi', 'Program', 'Jenis', 'Mitra', 'Tahun Akademik', 'Status Peserta', 'Dosen Pembimbing', 'Mata Kuliah Konversi', 'SKS', 'Nilai Angka', 'Nilai Huruf', 'Status Konversi'],
            $baris,
            [0 => 14, 1 => 26, 2 => 26, 3 => 34, 4 => 22, 5 => 24, 6 => 22, 7 => 14, 8 => 24, 9 => 36, 10 => 6, 11 => 12, 12 => 10, 13 => 16],
            [11 => '#,##0.00'],
        );
    }

    private function renderSurat(MbkmPendaftar $pendaftar, QrCodeService $qr, PdfService $pdf, bool $unduh): Response|RedirectResponse
    {
        $this->authorize('view', $pendaftar);

        if ($pendaftar->token_verifikasi === null) {
            return redirect()->route('mbkm.pendaftaran.show', $pendaftar)
                ->with('gagal', 'Surat keterangan belum tersedia karena pendaftaran belum diterima.');
        }

        $pendaftar->load(['mahasiswa.prodi.fakultas', 'program.tahunAkademik', 'dosenPembimbing', 'konversi.mataKuliah']);

        $url = route('mbkm.verifikasi', $pendaftar->token_verifikasi);
        $nama = 'surat-keterangan-mbkm-'.($pendaftar->mahasiswa?->nim ?? $pendaftar->id).'.pdf';

        return $pdf->render('mbkm.surat-keterangan', [
            'pendaftar' => $pendaftar,
            'mahasiswa' => $pendaftar->mahasiswa,
            'verifikasiUrl' => $url,
            'qrDataUri' => $qr->dataUri($url),
        ], $nama, $unduh);
    }

    private function pastikanAdmin(): void
    {
        abort_unless(request()->user()?->isAdminAkademik(), 403);
    }

    /**
     * @return array{prodi_id:int|null, tahun_akademik_id:int|null, status:string|null}
     */
    private function filterLaporan(Request $request): array
    {
        return [
            'prodi_id' => $request->filled('prodi_id') ? $request->integer('prodi_id') : null,
            'tahun_akademik_id' => $request->filled('tahun_akademik_id') ? $request->integer('tahun_akademik_id') : null,
            'status' => $request->filled('status') ? (string) $request->query('status') : null,
        ];
    }
}
