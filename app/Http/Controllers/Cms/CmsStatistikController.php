<?php

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\CmsStatistikRequest;
use App\Models\CmsStatistik;
use App\Services\LandingPageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CmsStatistikController extends Controller
{
    public function index(LandingPageService $landingPageService): View
    {
        $daftar = CmsStatistik::query()->orderBy('urutan')->orderBy('id')->get();
        $ringkasanDb = $landingPageService->ringkasanDb();

        return view('cms.statistik.index', [
            'daftar' => $daftar,
            'sumberPilihan' => CmsStatistik::SUMBER,
            'ringkasanDb' => $ringkasanDb,
        ]);
    }

    public function store(CmsStatistikRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['urutan'] = (int) ($data['urutan'] ?? 0);
        $data['is_aktif'] = $request->boolean('is_aktif', true);

        CmsStatistik::create($data);

        return redirect()
            ->route('cms.statistik.index')
            ->with('sukses', 'Statistik kampus berhasil ditambahkan.');
    }

    public function update(CmsStatistikRequest $request, CmsStatistik $statistik): RedirectResponse
    {
        $data = $request->validated();
        $data['urutan'] = (int) ($data['urutan'] ?? 0);
        $data['is_aktif'] = $request->boolean('is_aktif');

        $statistik->update($data);

        return redirect()
            ->route('cms.statistik.index')
            ->with('sukses', 'Statistik kampus berhasil diperbarui.');
    }

    public function destroy(CmsStatistik $statistik): RedirectResponse
    {
        $statistik->delete();

        return redirect()
            ->route('cms.statistik.index')
            ->with('sukses', 'Statistik kampus berhasil dihapus.');
    }
}
