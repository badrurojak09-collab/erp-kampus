<?php

namespace App\Http\Controllers;

use App\Models\CmsArtikel;
use App\Models\CmsPengaturan;
use App\Models\PengaturanSistem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class BeritaPublikController extends Controller
{
    public function index(Request $request): View
    {
        $tipe = (string) $request->query('tipe', '');
        $cari = trim((string) $request->query('q', ''));

        if (! Schema::hasTable('cms_artikel')) {
            return view('berita.index', [
                'sistem' => PengaturanSistem::aktif(),
                'cms' => CmsPengaturan::aktif(),
                'artikel' => collect(),
                'tipeAktif' => $tipe,
                'cari' => $cari,
            ]);
        }

        $query = CmsArtikel::query()->terbit();

        if (in_array($tipe, ['berita', 'agenda'], true)) {
            $query->where('tipe', $tipe);
        } else {
            $tipe = '';
        }

        if ($cari !== '') {
            $query->where(function ($sub) use ($cari): void {
                $sub->where('judul', 'like', '%'.$cari.'%')
                    ->orWhere('ringkasan', 'like', '%'.$cari.'%')
                    ->orWhere('isi', 'like', '%'.$cari.'%');
            });
        }

        $artikel = $query
            ->orderByDesc('is_unggulan')
            ->orderByDesc('tanggal_publikasi')
            ->orderByDesc('id')
            ->paginate(9)
            ->withQueryString();

        return view('berita.index', [
            'sistem' => PengaturanSistem::aktif(),
            'cms' => CmsPengaturan::aktif(),
            'artikel' => $artikel,
            'tipeAktif' => $tipe,
            'cari' => $cari,
        ]);
    }

    public function show(string $slug): View
    {
        abort_unless(Schema::hasTable('cms_artikel'), 404);

        $artikel = CmsArtikel::query()
            ->terbit()
            ->with('penulis')
            ->where('slug', $slug)
            ->firstOrFail();

        $terkait = CmsArtikel::query()
            ->terbit()
            ->where('tipe', $artikel->tipe)
            ->whereKeyNot($artikel->id)
            ->orderByDesc('tanggal_publikasi')
            ->orderByDesc('id')
            ->limit(3)
            ->get();

        return view('berita.show', [
            'sistem' => PengaturanSistem::aktif(),
            'cms' => CmsPengaturan::aktif(),
            'artikel' => $artikel,
            'terkait' => $terkait,
        ]);
    }
}
