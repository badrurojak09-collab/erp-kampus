<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\Surat;
use App\Models\TahunAkademik;
use App\Services\PenilaianService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SuratTemplateController extends Controller
{
    public const JENIS = [
        'aktif_kuliah' => 'Surat Keterangan Aktif Kuliah',
        'lulus' => 'Surat Keterangan Lulus',
    ];

    public function form(): View
    {
        $this->authorize('create', Surat::class);

        return view('surat.template.form', [
            'mahasiswa' => Mahasiswa::with('prodi')->orderBy('nama')->get(),
            'jenis' => self::JENIS,
        ]);
    }

    public function cetak(Request $request, PenilaianService $penilaian): View|RedirectResponse
    {
        $this->authorize('create', Surat::class);

        $data = $request->validate([
            'mahasiswa_id' => ['required', 'exists:mahasiswa,id'],
            'jenis' => ['required', 'in:aktif_kuliah,lulus'],
            'nomor' => ['nullable', 'string', 'max:100'],
        ]);

        $mahasiswa = Mahasiswa::with('prodi.fakultas')->findOrFail($data['mahasiswa_id']);
        $jenis = $data['jenis'];

        if ($jenis === 'lulus' && $mahasiswa->status !== 'lulus') {
            return redirect()->route('surat.template.form')
                ->with('gagal', 'Surat keterangan lulus hanya untuk mahasiswa berstatus lulus.');
        }

        return view('surat.template.cetak', [
            'mahasiswa' => $mahasiswa,
            'jenis' => $jenis,
            'judulSurat' => self::JENIS[$jenis],
            'ipk' => $penilaian->ipk($mahasiswa),
            'sksLulus' => $penilaian->sksLulus($mahasiswa),
            'tahunAkademik' => TahunAkademik::aktif()->first(),
            'nomorSurat' => $data['nomor'] ?? null,
            'tanggalCetak' => now(),
        ]);
    }
}
