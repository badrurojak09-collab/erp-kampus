<?php

namespace App\Http\Controllers;

use App\Http\Requests\BatasNilaiRequest;
use App\Models\BatasNilai;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BatasNilaiController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->isAdminAkademik(), 403);

        return view('siakad.pengaturan-nilai.index', [
            'daftarBatas' => BatasNilai::orderByDesc('batas_bawah')->get(),
        ]);
    }

    public function update(BatasNilaiRequest $request): RedirectResponse
    {
        foreach ($request->validated('batas') as $huruf => $batasBawah) {
            BatasNilai::where('huruf', $huruf)->update(['batas_bawah' => $batasBawah]);
        }

        foreach ($request->validated('bobot') as $huruf => $bobot) {
            BatasNilai::where('huruf', $huruf)->update(['bobot_ipk' => $bobot]);
        }

        return redirect()
            ->route('pengaturan-nilai.index')
            ->with('sukses', 'Batas nilai dan bobot IP berhasil diperbarui.');
    }
}
