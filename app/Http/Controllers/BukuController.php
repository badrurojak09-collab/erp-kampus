<?php

namespace App\Http\Controllers;

use App\Http\Requests\BukuRequest;
use App\Models\Buku;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BukuController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Buku::class);

        $buku = Buku::query()
            ->cari($request->query('q'), ['judul', 'pengarang', 'isbn'])
            ->when($request->filled('kategori'), fn ($query) => $query->where('kategori', $request->query('kategori')))
            ->orderBy('judul')
            ->paginate(12)
            ->withQueryString();

        return view('perpustakaan.buku.index', [
            'buku' => $buku,
            'kategori' => Buku::query()->whereNotNull('kategori')->distinct()->orderBy('kategori')->pluck('kategori'),
            'filter' => [
                'q' => $request->query('q'),
                'kategori' => $request->query('kategori'),
            ],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Buku::class);

        return view('perpustakaan.buku.form', ['buku' => new Buku]);
    }

    public function store(BukuRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['salinan_tersedia'] = $data['jumlah_salinan'];

        Buku::create($data);

        return redirect()->route('perpustakaan.buku.index')->with('sukses', 'Buku berhasil ditambahkan.');
    }

    public function edit(Buku $buku): View
    {
        $this->authorize('update', Buku::class);

        return view('perpustakaan.buku.form', compact('buku'));
    }

    public function update(BukuRequest $request, Buku $buku): RedirectResponse
    {
        $data = $request->validated();
        $dipinjam = $buku->peminjaman()->where('status', 'dipinjam')->count();
        $tersedia = $data['jumlah_salinan'] - $dipinjam;

        if ($tersedia < 0) {
            throw ValidationException::withMessages([
                'jumlah_salinan' => 'Jumlah salinan tidak boleh kurang dari '.$dipinjam.' buku yang sedang dipinjam.',
            ]);
        }

        $data['salinan_tersedia'] = $tersedia;
        $buku->update($data);

        return redirect()->route('perpustakaan.buku.index')->with('sukses', 'Data buku berhasil diperbarui.');
    }

    public function destroy(Buku $buku): RedirectResponse
    {
        $this->authorize('delete', Buku::class);

        if ($buku->peminjaman()->where('status', 'dipinjam')->exists()) {
            return redirect()->route('perpustakaan.buku.index')
                ->with('gagal', 'Buku masih dipinjam dan tidak dapat dihapus.');
        }

        $buku->delete();

        return redirect()->route('perpustakaan.buku.index')->with('sukses', 'Buku berhasil dihapus.');
    }
}
