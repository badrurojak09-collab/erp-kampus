<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\Surat;
use App\Services\GoogleDriveService;
use App\Services\PdfService;
use App\Services\PenilaianService;
use App\Services\QrCodeService;
use App\Services\SuratService;
use App\Services\UnggahanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class SuratMahasiswaController extends Controller
{
    public function index(Request $request): View
    {
        $mahasiswa = $this->mahasiswa($request);

        $daftar = Surat::query()
            ->where('sumber', 'mahasiswa')
            ->where('mahasiswa_id', $mahasiswa->id)
            ->orderByDesc('id')
            ->paginate(10);

        return view('surat.mahasiswa.index', [
            'mahasiswa' => $mahasiswa,
            'daftar' => $daftar,
        ]);
    }

    public function create(Request $request): View
    {
        return view('surat.mahasiswa.form', [
            'mahasiswa' => $this->mahasiswa($request),
            'jenis' => Surat::JENIS_SURAT_MAHASISWA,
        ]);
    }

    public function store(Request $request, SuratService $service, GoogleDriveService $drive): RedirectResponse
    {
        $mahasiswa = $this->mahasiswa($request);

        $data = $request->validate([
            'jenis_surat' => ['required', 'in:'.implode(',', array_keys(Surat::JENIS_SURAT_MAHASISWA))],
            'perihal' => ['required', 'string', 'max:200'],
            'tujuan' => ['required', 'string', 'max:150'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'dokumen_pendukung' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
        ]);

        if ($data['jenis_surat'] === 'lulus' && $mahasiswa->status !== 'lulus') {
            return back()->withInput()->withErrors([
                'jenis_surat' => 'Surat keterangan lulus hanya untuk mahasiswa berstatus lulus.',
            ]);
        }

        $surat = $service->ajukanMahasiswa(
            $mahasiswa,
            $request->user(),
            $data,
            $request->file('dokumen_pendukung'),
            $drive,
            app(UnggahanService::class),
        );

        return redirect()->route('surat-saya.show', $surat)
            ->with('sukses', 'Permohonan surat dikirim dan menunggu verifikasi.');
    }

    public function show(Request $request, Surat $surat): View
    {
        $this->pastikanMilik($request, $surat);
        $surat->load(['mahasiswa.prodi', 'diverifikasiOleh', 'revisi.user', 'auditLog.user']);

        return view('surat.mahasiswa.show', compact('surat'));
    }

    public function batal(Request $request, Surat $surat, SuratService $service): RedirectResponse
    {
        $this->pastikanMilik($request, $surat);

        $service->batalkan($surat, $request->user());

        return redirect()->route('surat-saya.show', $surat)->with('sukses', 'Pengajuan surat dibatalkan.');
    }

    public function cetak(Request $request, Surat $surat, PenilaianService $penilaian, QrCodeService $qr, SuratService $service, PdfService $pdf): Response
    {
        $this->pastikanMilik($request, $surat);
        abort_unless($surat->sudahTerbit() && $surat->pengajuan_status === 'disetujui', 403, 'Surat belum disetujui.');

        return $pdf->render(
            'surat.cetak',
            $service->dataCetak($surat, $penilaian, $qr),
            'surat-'.str_replace('/', '-', (string) $surat->nomor_surat).'.pdf',
            false,
        );
    }

    public function pdf(Request $request, Surat $surat, PenilaianService $penilaian, QrCodeService $qr, SuratService $service, PdfService $pdf): Response
    {
        $this->pastikanMilik($request, $surat);
        abort_unless($surat->sudahTerbit() && $surat->pengajuan_status === 'disetujui', 403, 'Surat belum disetujui.');

        return $pdf->render(
            'surat.cetak',
            $service->dataCetak($surat, $penilaian, $qr),
            'surat-'.str_replace('/', '-', (string) $surat->nomor_surat).'.pdf',
            true,
        );
    }

    private function mahasiswa(Request $request): Mahasiswa
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_if($mahasiswa === null, 403, 'Akun Anda belum terhubung ke data mahasiswa.');

        return $mahasiswa;
    }

    private function pastikanMilik(Request $request, Surat $surat): void
    {
        $mahasiswa = $this->mahasiswa($request);
        abort_unless(
            $surat->sumber === 'mahasiswa' && (int) $surat->mahasiswa_id === (int) $mahasiswa->id,
            403,
            'Surat ini bukan milik Anda.',
        );
    }
}
