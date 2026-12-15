<?php

namespace App\Http\Controllers;

use App\Http\Requests\JenisTagihanRequest;
use App\Models\JenisTagihan;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class JenisTagihanController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', JenisTagihan::class);

        $jenis = JenisTagihan::query()
            ->withCount('tarif')
            ->orderBy('kategori')
            ->orderBy('nama')
            ->paginate(15);

        return view('keuangan.jenis-tagihan.index', compact('jenis'));
    }

    public function create(): View
    {
        $this->authorize('create', JenisTagihan::class);

        return view('keuangan.jenis-tagihan.form', ['jenis' => new JenisTagihan]);
    }

    public function store(JenisTagihanRequest $request): RedirectResponse
    {
        $jenis = JenisTagihan::create($request->validated());

        return redirect()
            ->route('keuangan.jenis-tagihan.index')
            ->with('sukses', 'Jenis tagihan '.$jenis->nama.' berhasil ditambahkan.');
    }

    public function edit(JenisTagihan $jenisTagihan): View
    {
        $this->authorize('update', JenisTagihan::class);

        return view('keuangan.jenis-tagihan.form', ['jenis' => $jenisTagihan]);
    }

    public function update(JenisTagihanRequest $request, JenisTagihan $jenisTagihan): RedirectResponse
    {
        $jenisTagihan->update($request->validated());

        return redirect()
            ->route('keuangan.jenis-tagihan.index')
            ->with('sukses', 'Jenis tagihan '.$jenisTagihan->nama.' berhasil diperbarui.');
    }

    public function destroy(JenisTagihan $jenisTagihan): RedirectResponse
    {
        $this->authorize('delete', JenisTagihan::class);

        if ($jenisTagihan->tagihan()->exists()) {
            return redirect()
                ->route('keuangan.jenis-tagihan.index')
                ->with('gagal', 'Jenis tagihan sudah dipakai dan tidak dapat dihapus.');
        }

        $jenisTagihan->delete();

        return redirect()
            ->route('keuangan.jenis-tagihan.index')
            ->with('sukses', 'Jenis tagihan berhasil dihapus.');
    }
}
