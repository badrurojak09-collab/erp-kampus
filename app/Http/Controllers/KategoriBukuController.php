<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use App\Models\KategoriBuku;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KategoriBukuController extends Controller
{
    public function index(): View
    {
        $this->authorize('create', Buku::class);

        $kategori = KategoriBuku::query()
            ->withCount('buku')
            ->orderByRaw('CASE WHEN kode IS NULL OR kode = \'\' THEN 1 ELSE 0 END')
            ->orderBy('kode')
            ->orderBy('nama')
            ->paginate(20);

        return view('perpustakaan.kategori.index', [
            'kategori' => $kategori,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Buku::class);

        $data = $request->validate([
            'kode' => ['nullable', 'string', 'max:30', Rule::unique('kategori_buku', 'kode')],
            'nama' => ['required', 'string', 'max:120'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
        ]);

        $data['kode'] = isset($data['kode']) && trim($data['kode']) !== '' ? trim($data['kode']) : null;

        KategoriBuku::create($data);

        return redirect()->route('perpustakaan.kategori.index')->with('sukses', 'Kategori buku berhasil ditambahkan.');
    }

    public function update(Request $request, KategoriBuku $kategori): RedirectResponse
    {
        $this->authorize('update', Buku::class);

        $data = $request->validate([
            'kode' => ['nullable', 'string', 'max:30', Rule::unique('kategori_buku', 'kode')->ignore($kategori->id)],
            'nama' => ['required', 'string', 'max:120'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
        ]);

        $data['kode'] = isset($data['kode']) && trim($data['kode']) !== '' ? trim($data['kode']) : null;

        $kategori->update($data);

        return redirect()->route('perpustakaan.kategori.index')->with('sukses', 'Kategori buku berhasil diperbarui.');
    }

    public function destroy(KategoriBuku $kategori): RedirectResponse
    {
        $this->authorize('delete', Buku::class);

        if ($kategori->buku()->exists()) {
            return redirect()->route('perpustakaan.kategori.index')
                ->with('gagal', 'Kategori masih dipakai oleh koleksi buku dan tidak dapat dihapus.');
        }

        $kategori->delete();

        return redirect()->route('perpustakaan.kategori.index')->with('sukses', 'Kategori buku berhasil dihapus.');
    }
}
