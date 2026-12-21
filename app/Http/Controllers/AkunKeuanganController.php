<?php

namespace App\Http\Controllers;

use App\Http\Requests\AkunKeuanganRequest;
use App\Models\AkunKeuangan;
use App\Services\JurnalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AkunKeuanganController extends Controller
{
    public function index(JurnalService $jurnal): View
    {
        $this->authorize('viewAny', AkunKeuangan::class);
        $jurnal->pastikanAkunDasar();

        return view('keuangan.akun.index', [
            'akun' => AkunKeuangan::orderBy('kode')->get(),
            'tipe' => AkunKeuangan::TIPE,
        ]);
    }

    public function store(AkunKeuanganRequest $request): RedirectResponse
    {
        $this->authorize('create', AkunKeuangan::class);

        $data = $request->validated();
        $data['is_aktif'] = $request->boolean('is_aktif', true);

        AkunKeuangan::create($data);

        return redirect()->route('keuangan.akun.index')->with('sukses', 'Akun keuangan ditambahkan.');
    }

    public function update(AkunKeuanganRequest $request, AkunKeuangan $akun): RedirectResponse
    {
        $this->authorize('update', $akun);

        $data = $request->validated();
        $data['is_aktif'] = $request->boolean('is_aktif');
        $akun->update($data);

        return redirect()->route('keuangan.akun.index')->with('sukses', 'Akun keuangan diperbarui.');
    }
}
