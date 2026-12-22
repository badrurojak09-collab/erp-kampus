<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnggotaPerpustakaanRequest;
use App\Models\AnggotaPerpustakaan;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Pegawai;
use App\Models\PengaturanSistem;
use App\Services\AnggotaPerpustakaanService;
use App\Services\PdfService;
use App\Services\PerpustakaanService;
use App\Services\QrCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class AnggotaPerpustakaanController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', AnggotaPerpustakaan::class);

        $kata = trim((string) $request->query('q', ''));

        $anggota = AnggotaPerpustakaan::query()
            ->with(['mahasiswa.prodi', 'dosen.prodi', 'pegawai.unitKerja'])
            ->withCount(['peminjaman as pinjaman_aktif' => fn ($query) => $query->where('status', 'dipinjam')])
            ->when($request->filled('tipe'), fn ($query) => $query->where('tipe', $request->query('tipe')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->when($kata !== '', function ($query) use ($kata): void {
                $query->where(function ($q) use ($kata): void {
                    $q->where('nomor_anggota', 'like', '%'.$kata.'%')
                        ->orWhereHas('mahasiswa', fn ($m) => $m->where('nama', 'like', '%'.$kata.'%')->orWhere('nim', 'like', '%'.$kata.'%'))
                        ->orWhereHas('dosen', fn ($d) => $d->where('nama', 'like', '%'.$kata.'%')->orWhere('nidn', 'like', '%'.$kata.'%'))
                        ->orWhereHas('pegawai', fn ($p) => $p->where('nama', 'like', '%'.$kata.'%')->orWhere('nip', 'like', '%'.$kata.'%'));
                });
            })
            ->orderBy('nomor_anggota')
            ->paginate(15)
            ->withQueryString();

        return view('perpustakaan.anggota.index', [
            'anggota' => $anggota,
            'tipeTerpilih' => $request->query('tipe'),
            'statusTerpilih' => $request->query('status'),
            'kataKunci' => $kata,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', AnggotaPerpustakaan::class);

        return view('perpustakaan.anggota.form', [
            'anggota' => new AnggotaPerpustakaan([
                'tanggal_daftar' => today(),
                'masa_berlaku' => today()->addYears(4),
                'status' => 'aktif',
                'aktif' => true,
            ]),
            'mahasiswa' => Mahasiswa::with('prodi')->orderBy('nama')->get(),
            'dosen' => Dosen::with('prodi')->orderBy('nama')->get(),
            'pegawai' => Pegawai::orderBy('nama')->get(),
        ]);
    }

    public function store(AnggotaPerpustakaanRequest $request, AnggotaPerpustakaanService $service): RedirectResponse
    {
        $data = $request->validated();
        $data['nomor_anggota'] = $service->nomorBerikutnya();
        $status = $data['status'] ?? ($request->boolean('aktif', true) ? 'aktif' : 'nonaktif');
        $data['status'] = $status;
        $data['aktif'] = $status === 'aktif';

        if (empty($data['masa_berlaku'])) {
            $tahun = $data['tipe'] === 'mahasiswa' ? 4 : 5;
            $data['masa_berlaku'] = now()->parse($data['tanggal_daftar'])->addYears($tahun)->toDateString();
        }

        AnggotaPerpustakaan::create($data);

        return redirect()->route('perpustakaan.anggota.index')->with('sukses', 'Anggota perpustakaan berhasil ditambahkan.');
    }

    public function edit(AnggotaPerpustakaan $anggota): View
    {
        $this->authorize('update', AnggotaPerpustakaan::class);

        $anggota->load(['mahasiswa.prodi', 'dosen.prodi', 'pegawai.unitKerja']);

        return view('perpustakaan.anggota.form', [
            'anggota' => $anggota,
            'mahasiswa' => collect(),
            'dosen' => collect(),
            'pegawai' => collect(),
        ]);
    }

    public function update(AnggotaPerpustakaanRequest $request, AnggotaPerpustakaan $anggota): RedirectResponse
    {
        $data = $request->validated();
        $data['aktif'] = ($data['status'] ?? 'nonaktif') === 'aktif';

        $anggota->update($data);

        return redirect()->route('perpustakaan.anggota.index')->with('sukses', 'Data anggota perpustakaan berhasil diperbarui.');
    }

    public function sinkron(Request $request, AnggotaPerpustakaanService $service): RedirectResponse
    {
        $this->authorize('create', AnggotaPerpustakaan::class);

        $mode = (string) $request->input('mode', 'mahasiswa');

        if ($mode === 'dosen') {
            $hasil = $service->sinkronDosenAktif();

            return redirect()->route('perpustakaan.anggota.index')
                ->with('sukses', 'Sinkron anggota dosen selesai: '.$hasil['berhasil'].' dosen aktif ditambahkan dari '.$hasil['total'].' dosen aktif.');
        }

        if ($mode === 'semua') {
            $mhs = $service->sinkronMahasiswaAktif();
            $dsn = $service->sinkronDosenAktif();

            return redirect()->route('perpustakaan.anggota.index')
                ->with('sukses', 'Sinkron anggota selesai: '.$mhs['berhasil'].' mahasiswa dan '.$dsn['berhasil'].' dosen aktif ditambahkan.');
        }

        $hasil = $service->sinkronMahasiswaAktif();

        return redirect()->route('perpustakaan.anggota.index')
            ->with('sukses', 'Sinkron anggota selesai: '.$hasil['berhasil'].' mahasiswa aktif ditambahkan dari '.$hasil['total'].' mahasiswa aktif.');
    }

    public function destroy(AnggotaPerpustakaan $anggota): RedirectResponse
    {
        $this->authorize('delete', AnggotaPerpustakaan::class);

        if ($anggota->peminjaman()->where('status', 'dipinjam')->exists()) {
            return redirect()->route('perpustakaan.anggota.index')
                ->with('gagal', 'Anggota masih memiliki pinjaman aktif dan tidak dapat dihapus.');
        }

        $anggota->delete();

        return redirect()->route('perpustakaan.anggota.index')->with('sukses', 'Anggota perpustakaan berhasil dihapus.');
    }

    public function bukaBlokir(Request $request, AnggotaPerpustakaan $anggota, PerpustakaanService $service): RedirectResponse
    {
        $this->authorize('update', AnggotaPerpustakaan::class);

        $service->bukaBlokir($anggota, $request->user(), $request->input('catatan'));

        return back()->with('sukses', 'Blokir anggota '.$anggota->nomor_anggota.' berhasil dibuka.');
    }

    public function cekBlokir(PerpustakaanService $service): RedirectResponse
    {
        $this->authorize('update', AnggotaPerpustakaan::class);

        $diblokir = 0;
        foreach (AnggotaPerpustakaan::query()->aktif()->get() as $anggota) {
            if ($service->evaluasiBlokirAnggota($anggota)) {
                $diblokir++;
            }
        }

        return back()->with('sukses', 'Evaluasi blokir selesai. '.$diblokir.' anggota diblokir otomatis.');
    }

    /**
     * Cetak kartu anggota PDF (inline untuk cetak browser maupun unduh).
     */
    public function kartu(
        Request $request,
        AnggotaPerpustakaan $anggota,
        PdfService $pdf,
        QrCodeService $qr,
    ): Response {
        $this->authorize('kartu', $anggota);

        return $this->renderKartuPdf($anggota, $pdf, $qr, $request->boolean('unduh'));
    }

    /**
     * Cetak kartu anggota milik pengguna login sendiri.
     */
    public function kartuSaya(Request $request, PdfService $pdf, QrCodeService $qr): Response
    {
        $anggota = AnggotaPerpustakaan::untukPengguna($request->user());
        abort_if($anggota === null, 404, 'Akun Anda belum terdaftar sebagai anggota perpustakaan.');

        $this->authorize('kartu', $anggota);

        return $this->renderKartuPdf($anggota, $pdf, $qr, $request->boolean('unduh'));
    }

    private function renderKartuPdf(
        AnggotaPerpustakaan $anggota,
        PdfService $pdf,
        QrCodeService $qr,
        bool $unduh = false,
    ): Response {
        $anggota->load(['mahasiswa.prodi', 'dosen.prodi', 'pegawai.unitKerja']);
        $sistem = PengaturanSistem::aktif();
        $perpus = $sistem->perpustakaanConfig();
        $namaBerkas = 'kartu-anggota-'.preg_replace('/[^A-Za-z0-9_-]/', '-', $anggota->nomor_anggota).'.pdf';

        return $pdf->render('perpustakaan.anggota.kartu', [
            'anggota' => $anggota,
            'sistem' => $sistem,
            'perpustakaan' => $perpus,
            'qrDataUri' => $qr->dataUri($anggota->nomor_anggota, 180),
        ], $namaBerkas, $unduh);
    }
}
