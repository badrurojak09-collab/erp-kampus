<?php

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\CmsFasilitasRequest;
use App\Models\CmsFasilitas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CmsFasilitasController extends Controller
{
    public function index(): View
    {
        $fasilitas = CmsFasilitas::query()
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        return view('cms.fasilitas.index', [
            'fasilitas' => $fasilitas,
        ]);
    }

    public function create(): View
    {
        return view('cms.fasilitas.form', [
            'fasilitas' => new CmsFasilitas(['is_aktif' => true, 'urutan' => 0]),
            'modeEdit' => false,
        ]);
    }

    public function store(CmsFasilitasRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['gambar', 'hapus_gambar']);
        $data['urutan'] = (int) ($data['urutan'] ?? 0);
        $data['is_aktif'] = $request->boolean('is_aktif', true);

        if ($request->hasFile('gambar')) {
            $data['gambar'] = $request->file('gambar')->store('cms/fasilitas', 'unggahan');
        }

        CmsFasilitas::create($data);

        return redirect()
            ->route('cms.fasilitas.index')
            ->with('sukses', 'Fasilitas kampus berhasil ditambahkan.');
    }

    public function edit(CmsFasilitas $fasilitas): View
    {
        return view('cms.fasilitas.form', [
            'fasilitas' => $fasilitas,
            'modeEdit' => true,
        ]);
    }

    public function update(CmsFasilitasRequest $request, CmsFasilitas $fasilitas): RedirectResponse
    {
        $data = $request->safe()->except(['gambar', 'hapus_gambar']);
        $data['urutan'] = (int) ($data['urutan'] ?? 0);
        $data['is_aktif'] = $request->boolean('is_aktif');

        if ($request->boolean('hapus_gambar') && $fasilitas->gambar) {
            Storage::disk('unggahan')->delete($fasilitas->gambar);
            $data['gambar'] = null;
        }

        if ($request->hasFile('gambar')) {
            if ($fasilitas->gambar) {
                Storage::disk('unggahan')->delete($fasilitas->gambar);
            }
            $data['gambar'] = $request->file('gambar')->store('cms/fasilitas', 'unggahan');
        }

        $fasilitas->update($data);

        return redirect()
            ->route('cms.fasilitas.index')
            ->with('sukses', 'Fasilitas kampus berhasil diperbarui.');
    }

    public function destroy(CmsFasilitas $fasilitas): RedirectResponse
    {
        if ($fasilitas->gambar) {
            Storage::disk('unggahan')->delete($fasilitas->gambar);
        }

        $fasilitas->delete();

        return redirect()
            ->route('cms.fasilitas.index')
            ->with('sukses', 'Fasilitas kampus berhasil dihapus.');
    }
}
