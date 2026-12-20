<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Services\PdfService;
use App\Services\PenilaianService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class KhsController extends Controller
{
    public function index(Request $request, PenilaianService $penilaian): View
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_if($mahasiswa === null, 403, 'Akun Anda belum terhubung ke data mahasiswa.');

        return view('siakad.khs.index', $this->data($mahasiswa, $penilaian));
    }

    public function cetak(Request $request, PenilaianService $penilaian, PdfService $pdf): Response
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_if($mahasiswa === null, 403, 'Akun Anda belum terhubung ke data mahasiswa.');

        return $pdf->render('siakad.khs.cetak', $this->data($mahasiswa, $penilaian), 'khs-'.$mahasiswa->nim.'.pdf', false);
    }

    public function pdf(Request $request, PenilaianService $penilaian, PdfService $pdf): Response
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_if($mahasiswa === null, 403, 'Akun Anda belum terhubung ke data mahasiswa.');

        return $pdf->render('siakad.khs.cetak', $this->data($mahasiswa, $penilaian), 'khs-'.$mahasiswa->nim.'.pdf', true);
    }

    public function untukMahasiswa(Mahasiswa $mahasiswa, PenilaianService $penilaian): View
    {
        $this->authorize('viewAkademik', $mahasiswa);

        return view('siakad.khs.index', $this->data($mahasiswa, $penilaian));
    }

    public function cetakMahasiswa(Mahasiswa $mahasiswa, PenilaianService $penilaian, PdfService $pdf): Response
    {
        $this->authorize('viewAkademik', $mahasiswa);

        return $pdf->render('siakad.khs.cetak', $this->data($mahasiswa, $penilaian), 'khs-'.$mahasiswa->nim.'.pdf', false);
    }

    public function pdfMahasiswa(Mahasiswa $mahasiswa, PenilaianService $penilaian, PdfService $pdf): Response
    {
        $this->authorize('viewAkademik', $mahasiswa);

        return $pdf->render('siakad.khs.cetak', $this->data($mahasiswa, $penilaian), 'khs-'.$mahasiswa->nim.'.pdf', true);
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
