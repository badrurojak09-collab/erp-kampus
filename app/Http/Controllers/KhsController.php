<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Services\PenilaianService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KhsController extends Controller
{
    public function index(Request $request, PenilaianService $penilaian): View
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_if($mahasiswa === null, 403, 'Akun Anda belum terhubung ke data mahasiswa.');

        return view('siakad.khs.index', $this->data($mahasiswa, $penilaian));
    }

    public function cetak(Request $request, PenilaianService $penilaian): View
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_if($mahasiswa === null, 403, 'Akun Anda belum terhubung ke data mahasiswa.');

        return view('siakad.khs.cetak', $this->data($mahasiswa, $penilaian));
    }

    public function untukMahasiswa(Mahasiswa $mahasiswa, PenilaianService $penilaian): View
    {
        $this->authorize('viewAkademik', $mahasiswa);

        return view('siakad.khs.index', $this->data($mahasiswa, $penilaian));
    }

    public function cetakMahasiswa(Mahasiswa $mahasiswa, PenilaianService $penilaian): View
    {
        $this->authorize('viewAkademik', $mahasiswa);

        return view('siakad.khs.cetak', $this->data($mahasiswa, $penilaian));
    }

    /**
     * @return array<string, mixed>
     */
    private function data(Mahasiswa $mahasiswa, PenilaianService $penilaian): array
    {
        $mahasiswa->load('prodi.fakultas');

        return [
            'mahasiswa' => $mahasiswa,
            'rekap' => $penilaian->rekap($mahasiswa),
            'ipk' => $penilaian->ipk($mahasiswa),
            'sksLulus' => $penilaian->sksLulus($mahasiswa),
            'predikat' => $penilaian->predikat($penilaian->ipk($mahasiswa)),
        ];
    }
}
