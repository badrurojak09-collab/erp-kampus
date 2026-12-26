<?php

namespace App\Http\Controllers;

use App\Http\Requests\ObeProfilLulusanRequest;
use App\Models\ObeProfilLulusan;
use App\Models\Prodi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ObeProfilLulusanController extends Controller
{
    public function index(Request $request): View
    {
        $daftar = ObeProfilLulusan::with('prodi')
            ->when($request->user()->isOperatorProdi(), fn ($q) => $q->where('prodi_id', $request->user()->prodi_id))
            ->orderBy('prodi_id')->orderBy('urutan')->paginate(15)->withQueryString();

        return view('obe.profil.index', ['daftar' => $daftar]);
    }

    public function create(): View
    {
        return view('obe.profil.form', ['item' => new ObeProfilLulusan, 'daftarProdi' => Prodi::aktif()->orderBy('nama')->get()]);
    }

    public function store(ObeProfilLulusanRequest $request): RedirectResponse
    {
        ObeProfilLulusan::create($request->validated());

        return redirect()->route('obe.profil.index')->with('sukses', 'Profil lulusan berhasil ditambahkan.');
    }

    public function edit(ObeProfilLulusan $profil): View
    {
        return view('obe.profil.form', ['item' => $profil, 'daftarProdi' => Prodi::aktif()->orderBy('nama')->get()]);
    }

    public function update(ObeProfilLulusanRequest $request, ObeProfilLulusan $profil): RedirectResponse
    {
        $profil->update($request->validated());

        return redirect()->route('obe.profil.index')->with('sukses', 'Profil lulusan berhasil diperbarui.');
    }

    public function destroy(ObeProfilLulusan $profil): RedirectResponse
    {
        $profil->delete();

        return redirect()->route('obe.profil.index')->with('sukses', 'Profil lulusan berhasil dihapus.');
    }
}
