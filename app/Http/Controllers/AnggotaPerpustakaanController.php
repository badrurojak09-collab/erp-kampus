<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnggotaPerpustakaanRequest;
use App\Models\AnggotaPerpustakaan;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Pegawai;
use App\Services\AnggotaPerpustakaanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnggotaPerpustakaanController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', AnggotaPerpustakaan::class);

        $anggota = AnggotaPerpustakaan::query()
            ->with(['mahasiswa.prodi', 'dosen.prodi', 'pegawai'])
            ->withCount(['peminjaman as pinjaman_aktif' => fn ($query) => $query->where('status', 'dipinjam')])
            ->when($request->filled('tipe'), fn ($query) => $query->where('tipe', $request->query('tipe')))
            ->orderBy('nomor_anggota')
            ->paginate(15)
            ->withQueryString();

        return view('perpustakaan.anggota.index', [
            'anggota' => $anggota,
            'tipeTerpilih' => $request->query('tipe'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', AnggotaPerpustakaan::class);

        return view('perpustakaan.anggota.form', [
            'mahasiswa' => Mahasiswa::with('prodi')->orderBy('nama')->get(),
            'dosen' => Dosen::with('prodi')->orderBy('nama')->get(),
            'pegawai' => Pegawai::orderBy('nama')->get(),
        ]);
    }

    public function store(AnggotaPerpustakaanRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['nomor_anggota'] = $this->nomorBerikutnya();
        $data['aktif'] = $request->boolean('aktif', true);

        AnggotaPerpustakaan::create($data);

        return redirect()->route('perpustakaan.anggota.index')->with('sukses', 'Anggota perpustakaan berhasil ditambahkan.');
    }

    public function sinkron(AnggotaPerpustakaanService $service): RedirectResponse
    {
        $this->authorize('create', AnggotaPerpustakaan::class);

        $hasil = $service->sinkronMahasiswaAktif();

        return redirect()->route('perpustakaan.anggota.index')
            ->with('sukses', 'Sinkron anggota selesai: '.$hasil['berhasil'].' mahasiswa aktif ditambahkan dari '.$hasil['total'].' mahasiswa aktif.');
    }

    public function destroy(AnggotaPerpustakaan $anggota): RedirectResponse
    {
        $this->authorize('delete', AnggotaPerpustakaan::class);

        if ($anggota->peminjaman()->where('status', 'dipinjam')->exists()) {
            return redirect()->route('perpustakaan.anggota.index')
                ->with('gagal', 'Anggota masih memiliki pinjaman aktif dan tidak dapat dihapus.');
        }

        $anggota->delete();

        return redirect()->route('perpustakaan.anggota.index')->with('sukses', 'Anggota perpustakaan berhasil dihapus.');
    }

    private function nomorBerikutnya(): string
    {
        $urut = (int) AnggotaPerpustakaan::query()->max('id') + 1;

        do {
            $nomor = 'AGT-'.str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
            $urut++;
        } while (AnggotaPerpustakaan::where('nomor_anggota', $nomor)->exists());

        return $nomor;
    }
}
