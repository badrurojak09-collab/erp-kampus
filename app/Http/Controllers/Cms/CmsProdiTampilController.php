<?php

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\CmsProdiTampilRequest;
use App\Models\CmsProdiTampil;
use App\Models\Fakultas;
use App\Models\Prodi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CmsProdiTampilController extends Controller
{
    public function index(): View
    {
        $adaFakultas = Fakultas::ada();
        $relasi = ['akreditasiTerbaru'];

        if ($adaFakultas) {
            $relasi[] = 'fakultas';
        }

        $prodi = Prodi::query()->with($relasi)->orderBy('nama')->get();
        $pengaturan = CmsProdiTampil::query()->get()->keyBy('prodi_id');

        return view('cms.prodi.index', [
            'prodi' => $prodi,
            'pengaturan' => $pengaturan,
            'adaFakultas' => $adaFakultas,
        ]);
    }

    public function update(CmsProdiTampilRequest $request, Prodi $prodi): RedirectResponse
    {
        $meta = CmsProdiTampil::firstOrNew(['prodi_id' => $prodi->id]);

        $data = [
            'is_tampil' => $request->boolean('is_tampil'),
            'is_unggulan' => $request->boolean('is_unggulan'),
            'deskripsi_singkat' => $request->validated('deskripsi_singkat'),
            'urutan' => (int) ($request->validated('urutan') ?? 0),
        ];

        if ($request->boolean('hapus_gambar') && $meta->gambar) {
            Storage::disk('unggahan')->delete($meta->gambar);
            $data['gambar'] = null;
        }

        if ($request->hasFile('gambar')) {
            if ($meta->gambar) {
                Storage::disk('unggahan')->delete($meta->gambar);
            }
            $data['gambar'] = $request->file('gambar')->store('cms/prodi', 'unggahan');
        }

        $meta->fill($data);
        $meta->save();

        return redirect()
            ->route('cms.prodi.index')
            ->with('sukses', 'Pengaturan tampilan program studi '.$prodi->nama.' disimpan.');
    }
}
