<?php

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\CmsPengaturanRequest;
use App\Models\CmsPengaturan;
use App\Models\PengaturanSistem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CmsPengaturanController extends Controller
{
    public function edit(): View
    {
        $cms = CmsPengaturan::aktif();
        $sistem = PengaturanSistem::aktif();

        return view('cms.pengaturan.edit', [
            'cms' => $cms,
            'sistem' => $sistem,
            'quickLinks' => $this->siapkanQuickLinksForm($cms),
        ]);
    }

    public function update(CmsPengaturanRequest $request): RedirectResponse
    {
        $cms = CmsPengaturan::aktif();
        $data = $request->safe()->except([
            'hero_gambar',
            'hapus_hero_gambar',
            'sambutan_foto',
            'hapus_sambutan_foto',
        ]);

        foreach ([
            'tampil_statistik',
            'tampil_prodi',
            'tampil_sambutan',
            'tampil_fasilitas',
            'tampil_berita',
            'tampil_pengumuman',
            'tampil_cta_pmb',
        ] as $kolom) {
            $data[$kolom] = $request->boolean($kolom);
        }

        if ($request->boolean('hapus_hero_gambar') && $cms->hero_gambar) {
            Storage::disk('unggahan')->delete($cms->hero_gambar);
            $data['hero_gambar'] = null;
        }

        if ($request->hasFile('hero_gambar')) {
            if ($cms->hero_gambar) {
                Storage::disk('unggahan')->delete($cms->hero_gambar);
            }
            $data['hero_gambar'] = $request->file('hero_gambar')->store('cms/hero', 'unggahan');
        }

        if ($request->boolean('hapus_sambutan_foto') && $cms->sambutan_foto) {
            Storage::disk('unggahan')->delete($cms->sambutan_foto);
            $data['sambutan_foto'] = null;
        }

        if ($request->hasFile('sambutan_foto')) {
            if ($cms->sambutan_foto) {
                Storage::disk('unggahan')->delete($cms->sambutan_foto);
            }
            $data['sambutan_foto'] = $request->file('sambutan_foto')->store('cms/pimpinan', 'unggahan');
        }

        $cms->update($data);

        return redirect()
            ->route('cms.pengaturan.edit')
            ->with('sukses', 'Pengaturan halaman depan berhasil disimpan.');
    }

    /**
     * @return array<int, array{label: string, url: string}>
     */
    private function siapkanQuickLinksForm(CmsPengaturan $cms): array
    {
        $lama = old('footer_quick_links');
        $sumber = is_array($lama) ? $lama : (array) ($cms->footer_quick_links ?? []);
        $hasil = [];

        foreach ($sumber as $item) {
            if (! is_array($item)) {
                continue;
            }
            $hasil[] = [
                'label' => (string) ($item['label'] ?? ''),
                'url' => (string) ($item['url'] ?? ''),
            ];
        }

        while (count($hasil) < 6) {
            $hasil[] = ['label' => '', 'url' => ''];
        }

        return array_slice($hasil, 0, 8);
    }
}
