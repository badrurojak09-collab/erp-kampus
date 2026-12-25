<?php

namespace App\Http\Controllers;

use App\Http\Requests\PegawaiRequest;
use App\Models\Jabatan;
use App\Models\Pegawai;
use App\Models\PresensiPegawai;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use App\Models\UnitKerja;
use App\Services\ExcelService;
use App\Services\HonorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PegawaiController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Pegawai::class);

        $pengguna = $request->user();
        $prodiId = $pengguna->isOperatorProdi()
            ? $pengguna->prodi_id
            : ($request->integer('prodi_id') ?: null);

        $pegawai = Pegawai::query()
            ->cari($request->query('q'), ['nip', 'nama', 'email'])
            ->when($prodiId, fn ($query, $prodi) => $query->where('prodi_id', $prodi))
            ->when($request->filled('unit_kerja_id'), fn ($query) => $query->where('unit_kerja_id', $request->integer('unit_kerja_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status_kepegawaian', $request->input('status')))
            ->with(['unitKerja', 'jabatan', 'prodi', 'dosen'])
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return view('sdm.pegawai.index', [
            'pegawai' => $pegawai,
            'unitKerja' => UnitKerja::orderBy('nama')->get(),
            'prodi' => Prodi::aktif()->orderBy('nama')->get(),
            'filter' => [
                'q' => $request->query('q'),
                'unit_kerja_id' => $request->query('unit_kerja_id'),
                'prodi_id' => $prodiId,
                'status' => $request->query('status'),
            ],
        ]);
    }

    public function eksporCsv(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', Pegawai::class);

        $pengguna = $request->user();
        $prodiId = $pengguna->isOperatorProdi()
            ? $pengguna->prodi_id
            : ($request->integer('prodi_id') ?: null);

        $daftar = Pegawai::query()
            ->cari($request->query('q'), ['nip', 'nama', 'email'])
            ->when($prodiId, fn ($query, $prodi) => $query->where('prodi_id', $prodi))
            ->when($request->filled('unit_kerja_id'), fn ($query) => $query->where('unit_kerja_id', $request->integer('unit_kerja_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status_kepegawaian', $request->input('status')))
            ->with(['unitKerja', 'jabatan', 'prodi'])
            ->orderBy('nama')
            ->get();

        $namaBerkas = 'daftar-pegawai-'.($prodiId ? 'prodi-'.$prodiId.'-' : '').now()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($daftar) {
            $keluaran = fopen('php://output', 'w');
            fwrite($keluaran, "\xEF\xBB\xBF");
            fputcsv($keluaran, ['NIP', 'Nama', 'Unit Kerja', 'Jabatan', 'Prodi', 'Status Kepegawaian', 'Tanggal Masuk', 'Email', 'Telepon'], ';');

            foreach ($daftar as $item) {
                fputcsv($keluaran, [
                    $item->nip,
                    $item->nama,
                    $item->unitKerja?->nama ?? '-',
                    $item->jabatan?->nama ?? '-',
                    $item->prodi?->nama_lengkap ?? '-',
                    $item->label_status_kepegawaian,
                    $item->tanggal_masuk?->format('Y-m-d'),
                    $item->email,
                    $item->telepon,
                ], ';');
            }

            fclose($keluaran);
        }, $namaBerkas, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function eksporXlsx(Request $request, ExcelService $excel): BinaryFileResponse
    {
        $this->authorize('viewAny', Pegawai::class);

        $pengguna = $request->user();
        $prodiId = $pengguna->isOperatorProdi()
            ? $pengguna->prodi_id
            : ($request->integer('prodi_id') ?: null);

        $daftar = Pegawai::query()
            ->cari($request->query('q'), ['nip', 'nama', 'email'])
            ->when($prodiId, fn ($query, $prodi) => $query->where('prodi_id', $prodi))
            ->when($request->filled('unit_kerja_id'), fn ($query) => $query->where('unit_kerja_id', $request->integer('unit_kerja_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status_kepegawaian', $request->input('status')))
            ->with(['unitKerja', 'jabatan', 'prodi'])
            ->orderBy('nama')
            ->get();

        $baris = $daftar->map(fn (Pegawai $item) => [
            $item->nip,
            $item->nama,
            $item->unitKerja?->nama ?? '-',
            $item->jabatan?->nama ?? '-',
            $item->prodi?->nama_lengkap ?? '-',
            $item->label_status_kepegawaian,
            $item->tanggal_masuk?->format('Y-m-d'),
            $item->email,
            $item->telepon,
        ])->all();

        return $excel->ekspor(
            'daftar-pegawai-'.($prodiId ? 'prodi-'.$prodiId.'-' : '').now()->format('Ymd').'.xlsx',
            'Pegawai',
            ['NIP', 'Nama', 'Unit Kerja', 'Jabatan', 'Prodi', 'Status Kepegawaian', 'Tanggal Masuk', 'Email', 'Telepon'],
            $baris,
            [0 => 20, 1 => 30, 2 => 24, 3 => 22, 4 => 30, 5 => 18, 6 => 14, 7 => 28, 8 => 16],
        );
    }

    public function create(): View
    {
        $this->authorize('create', Pegawai::class);

        return view('sdm.pegawai.form', $this->dataForm(new Pegawai));
    }

    public function store(PegawaiRequest $request): RedirectResponse
    {
        Pegawai::create($request->validated());

        return redirect()->route('sdm.pegawai.index')->with('sukses', 'Data pegawai berhasil ditambahkan.');
    }

    public function show(Pegawai $pegawai, HonorService $honor): View
    {
        $this->authorize('view', $pegawai);

        $pegawai->load([
            'unitKerja',
            'jabatan',
            'prodi',
            'atasan',
            'dosen',
            'riwayatJabatan.jabatan',
            'riwayatJabatan.unitKerja',
            'riwayatPendidikan',
            'cuti.jenisCuti',
            'saldoCuti',
        ]);

        $mulaiBulan = now()->startOfMonth();
        $akhirBulan = now()->endOfMonth();

        $presensiBulan = PresensiPegawai::query()
            ->where('pegawai_id', $pegawai->id)
            ->whereBetween('tanggal', [$mulaiBulan->toDateString(), $akhirBulan->toDateString()])
            ->orderBy('tanggal')
            ->get();

        $rekap = [
            'hadir' => $presensiBulan->where('status', 'hadir')->count(),
            'telat' => $presensiBulan->where('status', 'telat')->count(),
            'alfa' => $presensiBulan->where('status', 'alfa')->count(),
        ];

        $tahunAkademik = TahunAkademik::aktif()->first();
        $honorBaris = null;

        if ($pegawai->dosen !== null && $tahunAkademik !== null) {
            $honorBaris = $honor->rekap($tahunAkademik, null, $pegawai->dosen->id)->first();
        }

        return view('sdm.pegawai.show', [
            'pegawai' => $pegawai,
            'jabatan' => Jabatan::orderBy('nama')->get(),
            'unitKerja' => UnitKerja::orderBy('nama')->get(),
            'presensiBulan' => $presensiBulan,
            'rekapPresensi' => $rekap,
            'tahunAkademik' => $tahunAkademik,
            'honor' => $honorBaris,
            'saldoTahunIni' => $pegawai->saldoCuti->firstWhere('tahun', now()->year),
        ]);
    }

    public function edit(Pegawai $pegawai): View
    {
        $this->authorize('update', Pegawai::class);

        return view('sdm.pegawai.form', $this->dataForm($pegawai));
    }

    public function update(PegawaiRequest $request, Pegawai $pegawai): RedirectResponse
    {
        $pegawai->update($request->validated());

        return redirect()->route('sdm.pegawai.show', $pegawai)->with('sukses', 'Data pegawai berhasil diperbarui.');
    }

    public function destroy(Pegawai $pegawai): RedirectResponse
    {
        $this->authorize('delete', Pegawai::class);

        if ($pegawai->dosen()->exists()) {
            return redirect()->route('sdm.pegawai.index')
                ->with('gagal', 'Pegawai terhubung ke data dosen. Putuskan relasi dosen lebih dulu.');
        }

        DB::transaction(fn () => $pegawai->delete());

        return redirect()->route('sdm.pegawai.index')->with('sukses', 'Data pegawai berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function dataForm(Pegawai $pegawai): array
    {
        return [
            'pegawai' => $pegawai,
            'unitKerja' => UnitKerja::orderBy('nama')->get(),
            'jabatan' => Jabatan::orderBy('nama')->get(),
            'prodi' => Prodi::aktif()->orderBy('nama')->get(),
            'atasan' => Pegawai::query()
                ->when($pegawai->exists, fn ($query) => $query->whereKeyNot($pegawai->id))
                ->orderBy('nama')
                ->get(),
        ];
    }
}
