<?php

namespace App\Http\Controllers;

use App\Http\Requests\MahasiswaRequest;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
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

    public function create(): View
    {
        return view('master.mahasiswa.form', [
            'mahasiswa' => new Mahasiswa,
            'daftarProdi' => $this->daftarProdi(),
        ]);
    }

    public function store(MahasiswaRequest $request): RedirectResponse
    {
        Mahasiswa::create($request->validated());

        return redirect()
            ->route('mahasiswa.index')
            ->with('sukses', 'Data mahasiswa berhasil ditambahkan.');
    }

    public function show(Mahasiswa $mahasiswa): RedirectResponse
    {
        return redirect()->route('mahasiswa.edit', $mahasiswa);
    }

    public function edit(Mahasiswa $mahasiswa): View
    {
        return view('master.mahasiswa.form', [
            'mahasiswa' => $mahasiswa,
            'daftarProdi' => $this->daftarProdi(),
        ]);
    }

    public function update(MahasiswaRequest $request, Mahasiswa $mahasiswa): RedirectResponse
    {
        $mahasiswa->update($request->validated());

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
        return Prodi::with('fakultas')->orderBy('nama')->get();
    }
}
