<?php

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\CmsArtikelRequest;
use App\Models\CmsArtikel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CmsArtikelController extends Controller
{
    public function index(Request $request): View
    {
        $tipe = (string) $request->query('tipe', '');
        $status = (string) $request->query('status', '');
        $cari = trim((string) $request->query('q', ''));

        $query = CmsArtikel::query();

        if (array_key_exists($tipe, CmsArtikel::TIPE)) {
            $query->where('tipe', $tipe);
        }

        if (array_key_exists($status, CmsArtikel::STATUS)) {
            $query->where('status', $status);
        }

        if ($cari !== '') {
            $query->where('judul', 'like', '%'.$cari.'%');
        }

        $artikel = $query
            ->orderByDesc('tanggal_publikasi')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('cms.artikel.index', [
            'artikel' => $artikel,
            'tipePilihan' => CmsArtikel::TIPE,
            'statusPilihan' => CmsArtikel::STATUS,
            'filterTipe' => $tipe,
            'filterStatus' => $status,
            'cari' => $cari,
        ]);
    }

    public function create(): View
    {
        return view('cms.artikel.form', [
            'artikel' => new CmsArtikel([
                'tipe' => 'berita',
                'status' => 'draft',
                'tanggal_publikasi' => now(),
            ]),
            'tipePilihan' => CmsArtikel::TIPE,
            'statusPilihan' => CmsArtikel::STATUS,
            'modeEdit' => false,
        ]);
    }

    public function store(CmsArtikelRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['gambar', 'hapus_gambar']);
        $data['slug'] = CmsArtikel::buatSlugUnik($data['judul']);
        $data['is_unggulan'] = $request->boolean('is_unggulan');
        $data['user_id'] = $request->user()?->id;

        if ($request->hasFile('gambar')) {
            $data['gambar'] = $request->file('gambar')->store('cms/artikel', 'unggahan');
        }

        CmsArtikel::create($data);

        return redirect()
            ->route('cms.artikel.index')
            ->with('sukses', 'Berita/agenda berhasil ditambahkan.');
    }

    public function edit(CmsArtikel $artikel): View
    {
        return view('cms.artikel.form', [
            'artikel' => $artikel,
            'tipePilihan' => CmsArtikel::TIPE,
            'statusPilihan' => CmsArtikel::STATUS,
            'modeEdit' => true,
        ]);
    }

    public function update(CmsArtikelRequest $request, CmsArtikel $artikel): RedirectResponse
    {
        $data = $request->safe()->except(['gambar', 'hapus_gambar']);
        $data['is_unggulan'] = $request->boolean('is_unggulan');

        if ($artikel->judul !== $data['judul']) {
            $data['slug'] = CmsArtikel::buatSlugUnik($data['judul'], $artikel->id);
        }

        if ($request->boolean('hapus_gambar') && $artikel->gambar) {
            Storage::disk('unggahan')->delete($artikel->gambar);
            $data['gambar'] = null;
        }

        if ($request->hasFile('gambar')) {
            if ($artikel->gambar) {
                Storage::disk('unggahan')->delete($artikel->gambar);
            }
            $data['gambar'] = $request->file('gambar')->store('cms/artikel', 'unggahan');
        }

        $artikel->update($data);

        return redirect()
            ->route('cms.artikel.index')
            ->with('sukses', 'Berita/agenda berhasil diperbarui.');
    }

    public function destroy(CmsArtikel $artikel): RedirectResponse
    {
        if ($artikel->gambar) {
            Storage::disk('unggahan')->delete($artikel->gambar);
        }

        $artikel->delete();

        return redirect()
            ->route('cms.artikel.index')
            ->with('sukses', 'Berita/agenda berhasil dihapus.');
    }
}
