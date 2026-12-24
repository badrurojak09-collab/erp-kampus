<?php

namespace App\Http\Controllers;

use App\Http\Requests\PindahanKonversiRequest;
use App\Models\MahasiswaPindahan;
use App\Models\MataKuliah;
use App\Models\PindahanKonversi;
use App\Services\PdfService;
use App\Services\PindahanKonversiService;
use App\Services\PindahanLaporanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PindahanKonversiController extends Controller
{
    public function index(Request $request, MahasiswaPindahan $pindahan): View
    {
        $this->authorize('viewAny', [PindahanKonversi::class, $pindahan]);

        $pindahan->load(['prodi', 'tahunAkademik', 'mahasiswa']);

        $daftarKonversi = $pindahan->konversi()
            ->with(['mataKuliah', 'pemutus'])
            ->orderBy('id')
            ->get();

        $daftarMataKuliah = MataKuliah::query()
            ->where('prodi_id', $pindahan->prodi_id)
            ->orderBy('kode')
            ->get();

        return view('siakad.pindahan.konversi', [
            'pindahan' => $pindahan,
            'daftarKonversi' => $daftarKonversi,
            'daftarMataKuliah' => $daftarMataKuliah,
            'totalSksDiakui' => (int) $daftarKonversi->where('status', 'disetujui')->sum('sks_diakui'),
            'bisaDikelola' => $pindahan->bisaDikelolaKonversi(),
        ]);
    }

    public function store(
        PindahanKonversiRequest $request,
        MahasiswaPindahan $pindahan,
        PindahanKonversiService $service,
    ): RedirectResponse {
        $this->authorize('create', [PindahanKonversi::class, $pindahan]);

        $service->tambah($pindahan, $request->validated(), $request->user());

        return redirect()
            ->route('pindahan.konversi.index', $pindahan)
            ->with('sukses', 'Baris konversi mata kuliah berhasil ditambahkan.');
    }

    public function update(
        PindahanKonversiRequest $request,
        MahasiswaPindahan $pindahan,
        PindahanKonversi $konversi,
        PindahanKonversiService $service,
    ): RedirectResponse {
        $this->pastikanMilik($pindahan, $konversi);
        $this->authorize('update', $konversi);

        $service->ubah($konversi, $request->validated(), $request->user());

        return redirect()
            ->route('pindahan.konversi.index', $pindahan)
            ->with('sukses', 'Baris konversi mata kuliah berhasil diperbarui.');
    }

    public function destroy(
        MahasiswaPindahan $pindahan,
        PindahanKonversi $konversi,
        PindahanKonversiService $service,
        Request $request,
    ): RedirectResponse {
        $this->pastikanMilik($pindahan, $konversi);
        $this->authorize('delete', $konversi);

        $service->hapus($konversi, $request->user());

        return redirect()
            ->route('pindahan.konversi.index', $pindahan)
            ->with('sukses', 'Baris konversi mata kuliah berhasil dihapus.');
    }

    public function setujui(
        Request $request,
        MahasiswaPindahan $pindahan,
        PindahanKonversi $konversi,
        PindahanKonversiService $service,
    ): RedirectResponse {
        $this->pastikanMilik($pindahan, $konversi);
        $this->authorize('setujui', $konversi);

        $service->setujui($konversi, $request->user());

        return redirect()
            ->route('pindahan.konversi.index', $pindahan)
            ->with('sukses', 'Baris konversi mata kuliah disetujui.');
    }

    public function tolak(
        Request $request,
        MahasiswaPindahan $pindahan,
        PindahanKonversi $konversi,
        PindahanKonversiService $service,
    ): RedirectResponse {
        $this->pastikanMilik($pindahan, $konversi);
        $this->authorize('tolak', $konversi);

        $validated = $request->validate([
            'catatan_penolakan' => ['required', 'string', 'max:1000'],
        ]);

        $service->tolak($konversi, $request->user(), $validated['catatan_penolakan']);

        return redirect()
            ->route('pindahan.konversi.index', $pindahan)
            ->with('sukses', 'Baris konversi mata kuliah ditolak.');
    }

    public function pdf(Request $request, MahasiswaPindahan $pindahan, PdfService $pdf): Response
    {
        $this->authorize('viewAny', [PindahanKonversi::class, $pindahan]);

        abort_unless(
            $pindahan->status === 'disetujui',
            403,
            'Lampiran konversi hanya tersedia untuk pengajuan yang sudah disetujui.',
        );

        $pindahan->load(['prodi.fakultas', 'tahunAkademik', 'mahasiswa']);
        $daftarKonversi = $pindahan->konversi()->with('mataKuliah')->orderBy('id')->get();

        return $pdf->render(
            'siakad.pindahan.konversi-pdf',
            [
                'pindahan' => $pindahan,
                'daftarKonversi' => $daftarKonversi,
                'totalSksDiakui' => (int) $daftarKonversi->where('status', 'disetujui')->sum('sks_diakui'),
            ],
            $this->namaBerkasLampiran($pindahan),
            $request->boolean('unduh'),
        );
    }

    public function eksporXlsx(
        MahasiswaPindahan $pindahan,
        PindahanLaporanService $laporan,
    ): BinaryFileResponse {
        $this->authorize('viewAny', [PindahanKonversi::class, $pindahan]);

        return $laporan->eksporKonversiXlsx($pindahan);
    }

    public function eksporCsv(
        MahasiswaPindahan $pindahan,
        PindahanLaporanService $laporan,
    ): BinaryFileResponse {
        $this->authorize('viewAny', [PindahanKonversi::class, $pindahan]);

        return $laporan->eksporKonversiCsv($pindahan);
    }

    private function pastikanMilik(MahasiswaPindahan $pindahan, PindahanKonversi $konversi): void
    {
        abort_unless(
            (int) $konversi->mahasiswa_pindahan_id === (int) $pindahan->id,
            404,
            'Baris konversi tidak termasuk pengajuan ini.',
        );
    }

    private function namaBerkasLampiran(MahasiswaPindahan $pindahan): string
    {
        $nim = preg_replace('/[^A-Za-z0-9_-]+/', '-', trim((string) $pindahan->nim_asal));
        $nim = trim((string) $nim, '-');
        $nim = $nim !== '' ? $nim : 'pengajuan-'.$pindahan->id;

        return 'lampiran-konversi-'.$nim.'-'.now()->format('Ymd').'.pdf';
    }
}
