<?php

namespace App\Http\Controllers;

use App\Http\Requests\AsetRequest;
use App\Models\Aset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AsetController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Aset::class);

        $aset = Aset::query()
            ->cari($request->query('q'), ['kode_aset', 'nama', 'lokasi'])
            ->when($request->filled('kategori'), fn ($query) => $query->where('kategori', $request->query('kategori')))
            ->when($request->filled('kondisi'), fn ($query) => $query->where('kondisi', $request->query('kondisi')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->orderBy('kode_aset')
            ->paginate(15)
            ->withQueryString();

        return view('inventaris.aset.index', [
            'aset' => $aset,
            'kategori' => Aset::query()->distinct()->orderBy('kategori')->pluck('kategori'),
            'filter' => [
                'q' => $request->query('q'),
                'kategori' => $request->query('kategori'),
                'kondisi' => $request->query('kondisi'),
                'status' => $request->query('status'),
            ],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Aset::class);

        return view('inventaris.aset.form', ['aset' => new Aset]);
    }

    public function store(AsetRequest $request): RedirectResponse
    {
        Aset::create($request->validated());

        return redirect()->route('inventaris.aset.index')->with('sukses', 'Aset berhasil ditambahkan.');
    }

    public function show(Aset $aset): View
    {
        $this->authorize('view', Aset::class);

        $aset->load(['mutasi.user']);

        return view('inventaris.aset.show', compact('aset'));
    }

    public function edit(Aset $aset): View
    {
        $this->authorize('update', Aset::class);

        return view('inventaris.aset.form', compact('aset'));
    }

    public function update(AsetRequest $request, Aset $aset): RedirectResponse
    {
        $aset->update($request->validated());

        return redirect()->route('inventaris.aset.show', $aset)->with('sukses', 'Data aset berhasil diperbarui.');
    }

    public function destroy(Aset $aset): RedirectResponse
    {
        $this->authorize('delete', Aset::class);

        $aset->delete();

        return redirect()->route('inventaris.aset.index')->with('sukses', 'Aset berhasil dihapus.');
    }
}
