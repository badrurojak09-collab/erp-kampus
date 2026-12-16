<?php

namespace App\Http\Controllers;

use App\Models\Surat;
use Illuminate\View\View;

class SuratVerifikasiController extends Controller
{
    public function show(string $token): View
    {
        $surat = Surat::withTrashed()
            ->with(['mahasiswa', 'diverifikasiOleh'])
            ->where('token_verifikasi', $token)
            ->firstOrFail();

        return view('surat.verifikasi', [
            'surat' => $surat,
            'valid' => $surat->statusVerifikasi() === 'valid',
        ]);
    }
}
