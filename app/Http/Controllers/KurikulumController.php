<?php

namespace App\Http\Controllers;

use App\Http\Requests\KurikulumRequest;
use App\Models\Kurikulum;
use App\Models\Prodi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KurikulumController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Kurikulum::class);

        $daftarKurikulum = Kurikulum::query()
            ->with('prodi')
            ->withCount('mataKuliah')
            ->when($request->user()->isOperatorProdi(), fn ($query) => $query->where('prodi_id', $request->user()->prodi_id))
            ->when($request->filled('q'), fn ($query) => $query->where('nama', 'like', '%'.$request->query('q').'%'))
            ->orderByDesc('tahun_mulai')
            ->paginate(10)
            ->withQueryString();

        return view('siakad.kurikulum.index', [
            'daftarKurikulum' => $daftarKurikulum,
            'kataKunci' => $request->query('q'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Kurikulum::class);

        return view('siakad.kurikulum.form', [
            'kurikulum' => new Kurikulum,
            'daftarProdi' => Prodi::aktif()->orderBy('nama')->get(),
        ]);
    }

    public function store(KurikulumRequest $request): RedirectResponse
    {
        Kurikulum::create($request->validated());

        return redirect()
            ->route('kurikulum.index')
            ->with('sukses', 'Data kurikulum berhasil ditambahkan.');
    }

    public function edit(Kurikulum $kurikulum): View
    {
        $this->authorize('update', $kurikulum);

        return view('siakad.kurikulum.form', [
            'kurikulum' => $kurikulum,
            'daftarProdi' => Prodi::aktif()->orderBy('nama')->get(),
        ]);
    }

    public function update(KurikulumRequest $request, Kurikulum $kurikulum): RedirectResponse
    {
        $kurikulum->update($request->validated());

        return redirect()
            ->route('kurikulum.index')
            ->with('sukses', 'Data kurikulum berhasil diperbarui.');
    }

    public function destroy(Kurikulum $kurikulum): RedirectResponse
    {
        $this->authorize('delete', $kurikulum);

        if ($kurikulum->mataKuliah()->withTrashed()->exists()) {
            return back()->with('gagal', 'Kurikulum tidak dapat dihapus karena masih memiliki mata kuliah.');
        }

        $kurikulum->delete();

        return redirect()
            ->route('kurikulum.index')
            ->with('sukses', 'Data kurikulum berhasil dihapus.');
    }
}
