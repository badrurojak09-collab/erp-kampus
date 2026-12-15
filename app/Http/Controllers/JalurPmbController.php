<?php

namespace App\Http\Controllers;

use App\Http\Requests\JalurPmbRequest;
use App\Models\JalurPmb;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JalurPmbController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', JalurPmb::class);

        $jalur = JalurPmb::query()
            ->withCount('pendaftaran')
            ->cari($request->query('q'), ['kode', 'nama'])
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return view('pmb.jalur.index', [
            'jalur' => $jalur,
            'q' => $request->query('q'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', JalurPmb::class);

        return view('pmb.jalur.form', ['jalur' => new JalurPmb]);
    }

    public function store(JalurPmbRequest $request): RedirectResponse
    {
        $this->authorize('create', JalurPmb::class);

        JalurPmb::create($request->validated());

        return redirect()->route('pmb.jalur.index')->with('sukses', 'Jalur masuk ditambahkan.');
    }

    public function edit(JalurPmb $jalur): View
    {
        $this->authorize('update', $jalur);

        return view('pmb.jalur.form', ['jalur' => $jalur]);
    }

    public function update(JalurPmbRequest $request, JalurPmb $jalur): RedirectResponse
    {
        $this->authorize('update', $jalur);

        $jalur->update($request->validated());

        return redirect()->route('pmb.jalur.index')->with('sukses', 'Jalur masuk diperbarui.');
    }

    public function destroy(JalurPmb $jalur): RedirectResponse
    {
        $this->authorize('delete', $jalur);

        if ($jalur->pendaftaran()->exists()) {
            return back()->withErrors(['jalur' => 'Jalur yang sudah punya pendaftar tidak bisa dihapus. Nonaktifkan saja.']);
        }

        $jalur->delete();

        return redirect()->route('pmb.jalur.index')->with('sukses', 'Jalur masuk dihapus.');
    }
}
