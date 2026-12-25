<?php

namespace App\Http\Controllers;

use App\Http\Requests\MahasiswaRequest;
use App\Models\BlokAkademik;
use App\Models\Mahasiswa;
use App\Models\PengaturanSistem;
use App\Models\Prodi;
use App\Services\AnggotaPerpustakaanService;
use App\Services\ExcelService;
use App\Services\RekapPresensiService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MahasiswaController extends Controller
{
    public function index(Request $request): View
    {
        $daftarMahasiswa = Mahasiswa::query()
            ->cari($request->query('q'), ['nim', 'nama', 'email'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->when($request->filled('prodi'), fn ($query) => $query->where('prodi_id', $request->integer('prodi')))
            ->with('prodi')
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('master.mahasiswa.index', [
            'daftarMahasiswa' => $daftarMahasiswa,
            'daftarProdi' => $this->daftarProdi(),
            'kataKunci' => $request->query('q'),
            'statusTerpilih' => $request->query('status'),
            'prodiTerpilih' => $request->query('prodi'),
        ]);
    }

    public function eksporCsv(Request $request): StreamedResponse
    {
        $prodiId = $request->filled('prodi') ? $request->integer('prodi') : null;
        $status = $request->filled('status') ? $request->query('status') : null;

        $daftar = Mahasiswa::query()
            ->cari($request->query('q'), ['nim', 'nama', 'email'])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($prodiId, fn ($query) => $query->where('prodi_id', $prodiId))
            ->with('prodi')
            ->orderBy('nim')
            ->get();

        $namaBerkas = 'daftar-mahasiswa-'.($prodiId ? 'prodi-'.$prodiId.'-' : '').now()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($daftar) {
            $keluaran = fopen('php://output', 'w');
            fwrite($keluaran, "\xEF\xBB\xBF");
            fputcsv($keluaran, ['NIM', 'Nama', 'Program Studi', 'Angkatan', 'Jenis Kelamin', 'Tanggal Lahir', 'No HP', 'Email', 'Status', 'Tanggal Masuk'], ';');

            foreach ($daftar as $mhs) {
                fputcsv($keluaran, [
                    $mhs->nim,
                    $mhs->nama,
                    $mhs->prodi?->nama_lengkap ?? '-',
                    $mhs->angkatan,
                    $mhs->jenis_kelamin,
                    $mhs->tanggal_lahir?->format('Y-m-d'),
                    $mhs->no_hp,
                    $mhs->email,
                    $mhs->label_status,
                    ($mhs->tanggal_masuk ?? $mhs->created_at)?->format('Y-m-d'),
                ], ';');
            }

            fclose($keluaran);
        }, $namaBerkas, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function eksporXlsx(Request $request, ExcelService $excel): BinaryFileResponse
    {
        $prodiId = $request->filled('prodi') ? $request->integer('prodi') : null;
        $status = $request->filled('status') ? $request->query('status') : null;

        $daftar = Mahasiswa::query()
            ->cari($request->query('q'), ['nim', 'nama', 'email'])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($prodiId, fn ($query) => $query->where('prodi_id', $prodiId))
            ->with('prodi')
            ->orderBy('nim')
            ->get();

        $baris = $daftar->map(fn (Mahasiswa $mhs) => [
            $mhs->nim,
            $mhs->nama,
            $mhs->prodi?->nama_lengkap ?? '-',
            (int) $mhs->angkatan,
            $mhs->jenis_kelamin,
            $mhs->tanggal_lahir?->format('Y-m-d'),
            $mhs->no_hp,
            $mhs->email,
            $mhs->label_status,
            ($mhs->tanggal_masuk ?? $mhs->created_at)?->format('Y-m-d'),
        ])->all();

        return $excel->ekspor(
            'daftar-mahasiswa-'.($prodiId ? 'prodi-'.$prodiId.'-' : '').now()->format('Ymd').'.xlsx',
            'Mahasiswa',
            ['NIM', 'Nama', 'Program Studi', 'Angkatan', 'Jenis Kelamin', 'Tanggal Lahir', 'No HP', 'Email', 'Status', 'Tanggal Masuk'],
            $baris,
            [0 => 16, 1 => 30, 2 => 30, 3 => 10, 4 => 14, 5 => 14, 6 => 18, 7 => 30, 8 => 12, 9 => 14],
            [3 => '0'],
        );
    }

    public function create(): View
    {
        return view('master.mahasiswa.form', [
            'mahasiswa' => new Mahasiswa,
            'daftarProdi' => $this->daftarProdi(),
            'daftarBlok' => BlokAkademik::with('tahunAkademik')->orderByDesc('tahun_akademik_id')->orderBy('urutan')->get(),
            'riwayatStatus' => collect(),
            'cutiAkademik' => collect(),
            'rekapPresensi' => ['ambang' => PengaturanSistem::kehadiranMinimal(), 'baris' => []],
            'labelStatusKehadiran' => fn (string $status) => RekapPresensiService::LABEL_STATUS[$status] ?? $status,
        ]);
    }

    public function store(MahasiswaRequest $request, AnggotaPerpustakaanService $anggota): RedirectResponse
    {
        $mahasiswa = Mahasiswa::create($request->validated());
        $anggota->pastikanUntukMahasiswa($mahasiswa);

        return redirect()
            ->route('mahasiswa.index')
            ->with('sukses', 'Data mahasiswa berhasil ditambahkan.');
    }

    public function show(Mahasiswa $mahasiswa): RedirectResponse
    {
        return redirect()->route('mahasiswa.edit', $mahasiswa);
    }

    public function edit(Mahasiswa $mahasiswa, RekapPresensiService $rekapPresensi): View
    {
        return view('master.mahasiswa.form', [
            'mahasiswa' => $mahasiswa,
            'daftarProdi' => $this->daftarProdi(),
            'daftarBlok' => BlokAkademik::with('tahunAkademik')->orderByDesc('tahun_akademik_id')->orderBy('urutan')->get(),
            'riwayatStatus' => $mahasiswa->exists ? $mahasiswa->riwayatStatus()->with('pengguna')->get() : collect(),
            'cutiAkademik' => $mahasiswa->exists ? $mahasiswa->cutiAkademik()->with('tahunAkademik')->get() : collect(),
            'rekapPresensi' => $mahasiswa->exists ? $rekapPresensi->rekapMahasiswa($mahasiswa) : ['ambang' => $rekapPresensi->ambang(), 'baris' => []],
            'labelStatusKehadiran' => fn (string $status) => $rekapPresensi->labelStatus($status),
        ]);
    }

    public function update(MahasiswaRequest $request, Mahasiswa $mahasiswa, AnggotaPerpustakaanService $anggota): RedirectResponse
    {
        $mahasiswa->update($request->validated());
        $anggota->pastikanUntukMahasiswa($mahasiswa->fresh());

        return redirect()
            ->route('mahasiswa.index')
            ->with('sukses', 'Data mahasiswa berhasil diperbarui.');
    }

    public function destroy(Mahasiswa $mahasiswa): RedirectResponse
    {
        $mahasiswa->delete();

        return redirect()
            ->route('mahasiswa.index')
            ->with('sukses', 'Data mahasiswa berhasil dihapus.');
    }

    /**
     * @return Collection<int, Prodi>
     */
    private function daftarProdi(): Collection
    {
        return Prodi::aktif()->with('fakultas')->orderBy('nama')->get();
    }
}
