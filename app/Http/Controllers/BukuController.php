<?php

namespace App\Http\Controllers;

use App\Http\Requests\BukuRequest;
use App\Models\Buku;
use App\Models\EksemplarBuku;
use App\Models\KategoriBuku;
use App\Services\BukuImporEksporService;
use App\Services\ExcelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BukuController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Buku::class);
        $this->authorize('create', Buku::class);

        $buku = Buku::query()
            ->with('kategoriBuku')
            ->withCount('eksemplar')
            ->cari($request->query('q'), ['judul', 'pengarang', 'isbn'])
            ->when($request->filled('kategori'), function ($query) use ($request): void {
                $kat = (string) $request->query('kategori');
                if (ctype_digit($kat)) {
                    $query->where('kategori_buku_id', (int) $kat);
                } else {
                    $query->where('kategori', $kat);
                }
            })
            ->when($request->query('ketersediaan') === 'tersedia', fn ($query) => $query->tersedia())
            ->when($request->query('ketersediaan') === 'habis', fn ($query) => $query->habis())
            ->orderBy('judul')
            ->paginate(12)
            ->withQueryString();

        return view('perpustakaan.buku.index', [
            'buku' => $buku,
            'daftarKategori' => KategoriBuku::query()->orderBy('kode')->orderBy('nama')->get(),
            'kategoriTeks' => Buku::query()->whereNotNull('kategori')->whereNull('kategori_buku_id')->distinct()->orderBy('kategori')->pluck('kategori'),
            'filter' => [
                'q' => $request->query('q'),
                'kategori' => $request->query('kategori'),
                'ketersediaan' => $request->query('ketersediaan'),
            ],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Buku::class);

        return view('perpustakaan.buku.form', [
            'buku' => new Buku(['bahasa' => 'Indonesia', 'jumlah_salinan' => 1]),
            'daftarKategori' => KategoriBuku::query()->orderBy('kode')->orderBy('nama')->get(),
        ]);
    }

    public function store(BukuRequest $request): RedirectResponse
    {
        $data = $this->siapkanData($request);
        $data['salinan_tersedia'] = $data['jumlah_salinan'];

        if ($request->hasFile('cover')) {
            $data['cover'] = $request->file('cover')->store('perpustakaan', 'unggahan');
        }

        $buku = Buku::create($data);
        EksemplarBuku::buatOtomatis($buku, (int) $data['jumlah_salinan']);

        return redirect()->route('perpustakaan.buku.index')->with('sukses', 'Buku berhasil ditambahkan.');
    }

    public function show(Buku $buku): View
    {
        $this->authorize('update', Buku::class);

        $buku->load(['kategoriBuku', 'eksemplar' => fn ($query) => $query->orderBy('kode_inventaris')]);

        return view('perpustakaan.buku.show', [
            'buku' => $buku,
            'kodeBerikutnya' => EksemplarBuku::kodeBerikutnya($buku),
        ]);
    }

    public function edit(Buku $buku): View
    {
        $this->authorize('update', Buku::class);

        return view('perpustakaan.buku.form', [
            'buku' => $buku,
            'daftarKategori' => KategoriBuku::query()->orderBy('kode')->orderBy('nama')->get(),
        ]);
    }

    public function update(BukuRequest $request, Buku $buku): RedirectResponse
    {
        $data = $this->siapkanData($request);
        $dipinjam = $buku->peminjaman()->where('status', 'dipinjam')->count();
        $tersedia = $data['jumlah_salinan'] - $dipinjam;

        if ($tersedia < 0) {
            throw ValidationException::withMessages([
                'jumlah_salinan' => 'Jumlah salinan tidak boleh kurang dari '.$dipinjam.' buku yang sedang dipinjam.',
            ]);
        }

        if ($request->boolean('hapus_cover') && $buku->cover) {
            Storage::disk('unggahan')->delete($buku->cover);
            $data['cover'] = null;
        }

        if ($request->hasFile('cover')) {
            if ($buku->cover) {
                Storage::disk('unggahan')->delete($buku->cover);
            }
            $data['cover'] = $request->file('cover')->store('perpustakaan', 'unggahan');
        }

        $data['salinan_tersedia'] = $tersedia;
        $buku->update($data);

        $jumlahEksemplarAktif = $buku->eksemplar()->where('status', '!=', 'dihentikan')->count();
        if ($jumlahEksemplarAktif > 0 && (int) $data['jumlah_salinan'] > $jumlahEksemplarAktif) {
            EksemplarBuku::buatOtomatis($buku, (int) $data['jumlah_salinan'] - $jumlahEksemplarAktif);
        }

        return redirect()->route('perpustakaan.buku.index')->with('sukses', 'Data buku berhasil diperbarui.');
    }

    public function destroy(Buku $buku): RedirectResponse
    {
        $this->authorize('delete', Buku::class);

        if ($buku->peminjaman()->where('status', 'dipinjam')->exists()) {
            return redirect()->route('perpustakaan.buku.index')
                ->with('gagal', 'Buku masih dipinjam dan tidak dapat dihapus.');
        }

        if ($buku->eksemplar()->where('status', 'dipinjam')->exists()) {
            return redirect()->route('perpustakaan.buku.index')
                ->with('gagal', 'Ada eksemplar buku yang sedang dipinjam dan tidak dapat dihapus.');
        }

        if ($buku->cover) {
            Storage::disk('unggahan')->delete($buku->cover);
        }

        $buku->delete();

        return redirect()->route('perpustakaan.buku.index')->with('sukses', 'Buku berhasil dihapus.');
    }

    public function eksporXlsx(Request $request, BukuImporEksporService $imporEkspor, ExcelService $excel): BinaryFileResponse
    {
        $this->authorize('create', Buku::class);

        return $imporEkspor->eksporXlsx($excel, $request->query('q'), $request->query('kategori'));
    }

    public function eksporCsv(Request $request, BukuImporEksporService $imporEkspor): BinaryFileResponse
    {
        $this->authorize('create', Buku::class);

        return $imporEkspor->eksporCsv($request->query('q'), $request->query('kategori'));
    }

    public function templatXlsx(BukuImporEksporService $imporEkspor, ExcelService $excel): BinaryFileResponse
    {
        $this->authorize('create', Buku::class);

        return $imporEkspor->templatXlsx($excel);
    }

    public function templatCsv(BukuImporEksporService $imporEkspor): BinaryFileResponse
    {
        $this->authorize('create', Buku::class);

        return $imporEkspor->templatCsv();
    }

    public function imporForm(): View
    {
        $this->authorize('create', Buku::class);

        return view('perpustakaan.buku.impor');
    }

    public function imporProses(Request $request, BukuImporEksporService $imporEkspor): RedirectResponse
    {
        $this->authorize('create', Buku::class);

        $request->validate([
            'berkas' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120'],
        ], [
            'berkas.mimes' => 'Berkas impor harus berformat XLSX atau CSV.',
            'berkas.max' => 'Ukuran berkas impor maksimal 5 MB.',
        ]);

        try {
            $hasil = $imporEkspor->impor($request->file('berkas'));
        } catch (RuntimeException $e) {
            return back()->with('gagal', $e->getMessage());
        }

        $pesan = 'Impor selesai: '.$hasil['berhasil'].' buku baru ditambahkan, '
            .$hasil['diperbarui'].' diperbarui, '.$hasil['gagal'].' baris gagal.';

        return redirect()->route('perpustakaan.buku.impor')
            ->with($hasil['gagal'] > 0 && $hasil['berhasil'] === 0 && $hasil['diperbarui'] === 0 ? 'gagal' : 'sukses', $pesan)
            ->with('galat_impor', $hasil['galat']);
    }

    /**
     * @return array<string, mixed>
     */
    private function siapkanData(BukuRequest $request): array
    {
        $data = $request->safe()->except(['cover', 'hapus_cover']);

        if (! empty($data['kategori_buku_id'])) {
            $kat = KategoriBuku::find($data['kategori_buku_id']);
            if ($kat !== null) {
                $data['kategori'] = $kat->nama;
            }
        }

        if (empty($data['bahasa'])) {
            $data['bahasa'] = 'Indonesia';
        }

        return $data;
    }
}
