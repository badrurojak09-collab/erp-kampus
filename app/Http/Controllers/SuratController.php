<?php

namespace App\Http\Controllers;

use App\Http\Requests\SuratRequest;
use App\Models\Surat;
use App\Services\GoogleDriveService;
use App\Services\PdfService;
use App\Services\PenilaianService;
use App\Services\PenomoranSuratService;
use App\Services\QrCodeService;
use App\Services\SuratService;
use App\Services\UnggahanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class SuratController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Surat::class);

        $surat = Surat::query()
            ->cari($request->query('q'), ['nomor_surat', 'perihal', 'pengirim', 'tujuan'])
            ->when($request->filled('jenis'), fn ($query) => $query->where('jenis', $request->query('jenis')))
            ->when($request->filled('sifat'), fn ($query) => $query->where('sifat', $request->query('sifat')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('surat.index', [
            'surat' => $surat,
            'pengajuanMenunggu' => Surat::with('mahasiswa')
                ->where('sumber', 'mahasiswa')
                ->where('pengajuan_status', 'menunggu')
                ->orderByDesc('id')
                ->get(),
            'filter' => [
                'q' => $request->query('q'),
                'jenis' => $request->query('jenis'),
                'sifat' => $request->query('sifat'),
                'status' => $request->query('status'),
            ],
        ]);
    }

    public function pengajuan(Request $request): View
    {
        $this->authorize('viewAny', Surat::class);

        $pengajuan = Surat::with(['mahasiswa.prodi', 'diverifikasiOleh'])
            ->where('sumber', 'mahasiswa')
            ->when($request->filled('status'), fn ($query) => $query->where('pengajuan_status', $request->query('status')))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('surat.pengajuan', [
            'pengajuan' => $pengajuan,
            'statusTerpilih' => $request->query('status'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Surat::class);

        return view('surat.form', ['surat' => new Surat]);
    }

    public function store(SuratRequest $request, PenomoranSuratService $penomoran, SuratService $service, GoogleDriveService $drive): RedirectResponse
    {
        $data = $request->validated();

        $hasilUpload = null;
        $fileBaru = null;
        if ($request->hasFile('file_scan')) {
            $unggahan = app(UnggahanService::class);
            if ($unggahan->gdriveAktif()) {
                $hasilUpload = $unggahan->simpan($request->file('file_scan'), 'surat', now()->year);
                $data['file_scan'] = $hasilUpload['driver'] === 'lokal' ? $hasilUpload['path'] : null;
            } else {
                $data['file_scan'] = $request->file('file_scan')->store('surat', 'unggahan');
                $fileBaru = $data['file_scan'];
            }
        } else {
            unset($data['file_scan']);
        }

        if ($data['jenis'] === 'keluar') {
            unset($data['nomor_surat']);
            $surat = $penomoran->buatSuratKeluar($data, $request->user());
        } else {
            $data['kode_surat'] = null;
            $data['nomor_urut'] = null;
            $data['tahun'] = Carbon::parse($data['tanggal'])->year;
            $data['user_id'] = $request->user()->id;
            $data['sumber'] = 'admin';
            $surat = Surat::create($data);
        }

        if ($hasilUpload !== null) {
            $surat->forceFill([
                'file_scan_penyimpanan' => $hasilUpload['driver'],
                'file_scan_drive_id' => $hasilUpload['drive_id'],
                'file_scan_drive_url' => $hasilUpload['url'],
                'penyimpanan' => $hasilUpload['driver'],
            ])->save();
        } elseif ($fileBaru !== null) {
            $drive->unggahBerkasSurat(
                $surat,
                'file_scan',
                $fileBaru,
                $request->file('file_scan')->getClientOriginalName(),
                $request->file('file_scan')->getMimeType() ?: 'application/octet-stream',
            );
        }

        $service->catatAudit($surat, 'buat', $request->user(), 'Surat dibuat.');
        if ($surat->jenis === 'keluar') {
            $service->catatAudit($surat, 'terbit', $request->user(), 'Surat keluar diterbitkan dengan nomor resmi.', [
                'nomor_surat' => $surat->nomor_surat,
            ]);
        }

        return redirect()->route('surat.show', $surat)
            ->with('sukses', 'Surat disimpan dengan nomor '.$surat->nomor_surat.'.');
    }

    public function show(Surat $surat): View
    {
        $this->authorize('view', Surat::class);

        $surat->load(['user', 'mahasiswa.prodi', 'diverifikasiOleh', 'revisi.user', 'auditLog.user']);

        return view('surat.show', compact('surat'));
    }

    public function edit(Surat $surat): View
    {
        $this->authorize('update', Surat::class);

        return view('surat.form', compact('surat'));
    }

    public function update(Request $request, Surat $surat, SuratService $service, GoogleDriveService $drive): RedirectResponse
    {
        $this->authorize('update', Surat::class);

        $validated = $request->validate([
            'jenis' => ['required', 'in:masuk,keluar'],
            'kode_surat' => ['nullable', 'required_if:jenis,keluar', 'in:'.implode(',', array_keys(Surat::KODE_SURAT))],
            'nomor_surat' => ['nullable', 'required_if:jenis,masuk', 'string', 'max:100'],
            'tanggal' => ['required', 'date'],
            'pengirim' => ['nullable', 'string', 'max:150'],
            'tujuan' => ['nullable', 'string', 'max:150'],
            'perihal' => ['required', 'string', 'max:200'],
            'sifat' => ['required', 'in:'.implode(',', array_keys(Surat::SIFAT))],
            'lampiran' => ['nullable', 'string', 'max:150'],
            'file_scan' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
            'status' => ['required', 'in:'.implode(',', array_keys(Surat::STATUS))],
            'catatan_revisi' => ['nullable', 'string', 'max:1000'],
        ]);

        unset($validated['catatan_revisi']);
        $catatan = $request->input('catatan_revisi');
        $fileLama = $surat->file_scan;
        $fileBaru = null;
        $hasilUpload = null;

        if ($request->hasFile('file_scan')) {
            $unggahan = app(UnggahanService::class);
            if ($unggahan->gdriveAktif()) {
                $hasilUpload = $unggahan->simpan($request->file('file_scan'), 'surat', now()->year);
                $fileBaru = $hasilUpload['driver'] === 'lokal' ? $hasilUpload['path'] : null;
                $validated['file_scan'] = $fileBaru;
            } else {
                $fileBaru = $request->file('file_scan')->store('surat', 'unggahan');
                $validated['file_scan'] = $fileBaru;
            }
        } else {
            unset($validated['file_scan']);
        }

        if ($surat->sudahTerbit()) {
            unset($validated['nomor_surat'], $validated['kode_surat'], $validated['tahun'], $validated['jenis']);
        } elseif ($surat->jenis === 'keluar') {
            unset($validated['nomor_surat'], $validated['kode_surat']);
        } else {
            $validated['tahun'] = Carbon::parse($validated['tanggal'])->year;
        }

        $surat = $service->perbarui($surat, $validated, $request->user(), true, $catatan);

        if ($hasilUpload !== null) {
            if ($fileLama) {
                Storage::disk('unggahan')->delete($fileLama);
            }

            $surat->forceFill([
                'file_scan_penyimpanan' => $hasilUpload['driver'],
                'file_scan_drive_id' => $hasilUpload['drive_id'],
                'file_scan_drive_url' => $hasilUpload['url'],
                'penyimpanan' => $hasilUpload['driver'],
            ])->save();
        } elseif ($fileBaru !== null) {
            if ($fileLama) {
                Storage::disk('unggahan')->delete($fileLama);
            }

            $drive->unggahBerkasSurat(
                $surat,
                'file_scan',
                $fileBaru,
                $request->file('file_scan')->getClientOriginalName(),
                $request->file('file_scan')->getMimeType() ?: 'application/octet-stream',
            );
        }

        $pesan = $surat->versi > 1 ? 'Perubahan disimpan sebagai revisi versi '.$surat->versi.'.' : 'Data surat berhasil diperbarui.';

        return redirect()->route('surat.show', $surat)->with('sukses', $pesan);
    }

    public function setujui(Request $request, Surat $surat, SuratService $service, PenomoranSuratService $penomoran): RedirectResponse
    {
        $this->authorize('update', Surat::class);

        $data = $request->validate([
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $surat = $service->setujui($surat, $request->user(), $data['catatan'] ?? null, $penomoran);

        return redirect()->route('surat.show', $surat)
            ->with('sukses', 'Pengajuan disetujui dan surat diterbitkan dengan nomor '.$surat->nomor_surat.'.');
    }

    public function tolak(Request $request, Surat $surat, SuratService $service): RedirectResponse
    {
        $this->authorize('update', Surat::class);

        $data = $request->validate([
            'catatan' => ['required', 'string', 'max:1000'],
        ], [
            'catatan.required' => 'Catatan penolakan wajib diisi.',
        ]);

        $service->tolak($surat, $request->user(), $data['catatan']);

        return redirect()->route('surat.show', $surat)->with('sukses', 'Pengajuan surat ditolak.');
    }

    public function destroy(Surat $surat, SuratService $service): RedirectResponse
    {
        $this->authorize('delete', Surat::class);

        $service->catatAudit($surat, 'hapus', request()->user(), 'Surat dihapus.');

        if ($surat->file_scan) {
            Storage::disk('unggahan')->delete($surat->file_scan);
        }
        if ($surat->dokumen_pendukung) {
            Storage::disk('unggahan')->delete($surat->dokumen_pendukung);
        }

        $surat->delete();

        return redirect()->route('surat.index')->with('sukses', 'Surat berhasil dihapus.');
    }

    public function cetak(Surat $surat, PenilaianService $penilaian, QrCodeService $qr, SuratService $service, PdfService $pdf): Response|RedirectResponse
    {
        $this->authorize('view', Surat::class);

        if (! $surat->sudahTerbit()) {
            return redirect()->route('surat.show', $surat)->with('gagal', 'Surat belum terbit dan belum dapat dicetak.');
        }

        return $pdf->render(
            'surat.cetak',
            $service->dataCetak($surat, $penilaian, $qr),
            'surat-'.str_replace('/', '-', (string) $surat->nomor_surat).'.pdf',
            false,
        );
    }

    public function pdf(Surat $surat, PenilaianService $penilaian, QrCodeService $qr, SuratService $service, PdfService $pdf): Response|RedirectResponse
    {
        $this->authorize('view', Surat::class);

        if (! $surat->sudahTerbit()) {
            return redirect()->route('surat.show', $surat)->with('gagal', 'Surat belum terbit dan belum dapat diunduh.');
        }

        return $pdf->render(
            'surat.cetak',
            $service->dataCetak($surat, $penilaian, $qr),
            'surat-'.str_replace('/', '-', (string) $surat->nomor_surat).'.pdf',
            true,
        );
    }

    public function sinkronDrive(GoogleDriveService $drive): RedirectResponse
    {
        $this->authorize('viewAny', Surat::class);

        $hasil = $drive->unggahDokumenLama();

        return back()->with($hasil['berhasil'] > 0 || $hasil['gagal'] === 0 ? 'sukses' : 'gagal', $hasil['pesan']);
    }
}
