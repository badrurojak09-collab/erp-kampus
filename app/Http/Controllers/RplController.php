<?php

namespace App\Http\Controllers;

use App\Http\Requests\RplNilaiRequest;
use App\Http\Requests\RplPengajuanRequest;
use App\Models\Dosen;
use App\Models\MataKuliah;
use App\Models\Prodi;
use App\Models\RplMataKuliah;
use App\Models\RplPengajuan;
use App\Services\ExcelService;
use App\Services\PdfService;
use App\Services\QrCodeService;
use App\Services\RplService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class RplController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', RplPengajuan::class);

        $pengguna = $request->user();

        $daftar = RplPengajuan::query()
            ->with(['mahasiswa.prodi', 'mataKuliah.mataKuliah', 'mataKuliah.asesor'])
            ->withCount('mataKuliah')
            ->when($pengguna->isMahasiswa(), fn ($query) => $query->where('mahasiswa_id', $pengguna->mahasiswa_id ?? 0))
            ->when($pengguna->isDosen(), fn ($query) => $query->whereHas(
                'mataKuliah',
                fn ($sub) => $sub->where('asesor_id', $pengguna->dosen_id ?? 0),
            ))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('rpl.index', [
            'daftar' => $daftar,
            'statusTerpilih' => $request->query('status'),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', RplPengajuan::class);

        $mahasiswa = $request->user()->mahasiswa;
        abort_if($mahasiswa === null, 403, 'Akun Anda belum terhubung ke data mahasiswa.');

        return view('rpl.create', [
            'mahasiswa' => $mahasiswa->load('prodi'),
            'mataKuliah' => MataKuliah::where('prodi_id', $mahasiswa->prodi_id)->orderBy('kode')->get(),
        ]);
    }

    public function store(RplPengajuanRequest $request, RplService $service): RedirectResponse
    {
        $this->authorize('create', RplPengajuan::class);

        $mahasiswa = $request->user()->mahasiswa;
        abort_if($mahasiswa === null, 403, 'Akun Anda belum terhubung ke data mahasiswa.');

        $data = $request->validated();
        $berkas = $request->file('items', []);

        foreach ($data['items'] ?? [] as $indeks => &$item) {
            $item['file_bukti'] = $berkas[$indeks]['file_bukti'] ?? null;
        }
        unset($item);

        $pengajuan = $service->ajukan($mahasiswa, $data);

        return redirect()->route('rpl.show', $pengajuan)->with('sukses', 'Pengajuan RPL berhasil dikirim.');
    }

    public function show(RplPengajuan $pengajuan): View
    {
        $this->authorize('view', $pengajuan);

        $pengajuan->load([
            'mahasiswa.prodi.fakultas',
            'diprosesOleh',
            'mataKuliah.mataKuliah',
            'mataKuliah.asesor',
        ]);

        $pengguna = auth()->user();

        return view('rpl.show', [
            'pengajuan' => $pengajuan,
            'bisaKelola' => $pengguna->can('kelola', $pengajuan),
            'daftarDosen' => $pengguna->isAdminAkademik() ? Dosen::aktif()->orderBy('nama')->get() : collect(),
            'bisaNilai' => $pengguna->isAdminAkademik()
                || ($pengguna->isDosen() && $pengajuan->mataKuliah->contains(fn ($item) => (int) $item->asesor_id === (int) $pengguna->dosen_id)),
        ]);
    }

    public function tetapkanAsesor(Request $request, RplPengajuan $pengajuan, RplService $service): RedirectResponse
    {
        $this->authorize('kelola', $pengajuan);

        $data = $request->validate([
            'asesor_id' => ['required', 'integer', 'exists:dosen,id'],
        ], [], ['asesor_id' => 'asesor']);

        $service->tetapkanAsesor($pengajuan, (int) $data['asesor_id']);

        return back()->with('sukses', 'Asesor ditetapkan untuk seluruh mata kuliah.');
    }

    public function nilaiItem(RplNilaiRequest $request, RplMataKuliah $item, RplService $service): RedirectResponse
    {
        $this->authorize('nilai', $item);

        $service->nilaiItem($item, $request->validated());

        return back()->with('sukses', 'Penilaian asesor disimpan.');
    }

    public function setujui(RplPengajuan $pengajuan, RplService $service): RedirectResponse
    {
        $this->authorize('kelola', $pengajuan);

        $service->setujui($pengajuan, auth()->user());

        return back()->with('sukses', 'Pengajuan RPL disetujui dan nilai masuk ke transkrip mahasiswa.');
    }

    public function tolak(Request $request, RplPengajuan $pengajuan, RplService $service): RedirectResponse
    {
        $this->authorize('kelola', $pengajuan);

        $data = $request->validate([
            'catatan' => ['required', 'string', 'min:3', 'max:2000'],
        ], [], ['catatan' => 'alasan penolakan']);

        $service->tolak($pengajuan, $request->user(), $data['catatan']);

        return back()->with('sukses', 'Pengajuan RPL ditolak.');
    }

    public function beritaAcaraCetak(RplPengajuan $pengajuan, QrCodeService $qr, PdfService $pdf): Response|RedirectResponse
    {
        return $this->renderBeritaAcara($pengajuan, $qr, $pdf, false);
    }

    public function beritaAcaraPdf(RplPengajuan $pengajuan, QrCodeService $qr, PdfService $pdf): Response|RedirectResponse
    {
        return $this->renderBeritaAcara($pengajuan, $qr, $pdf, true);
    }

    public function verifikasi(string $token): View
    {
        $pengajuan = RplPengajuan::with(['mahasiswa.prodi', 'mataKuliah.mataKuliah', 'mataKuliah.asesor'])
            ->where('token_verifikasi', $token)
            ->firstOrFail();

        return view('rpl.verifikasi', [
            'pengajuan' => $pengajuan,
            'valid' => $pengajuan->status === 'disetujui',
        ]);
    }

    public function laporan(Request $request, RplService $service): View
    {
        $this->pastikanAdmin();

        $filter = $this->filterLaporan($request);

        return view('rpl.laporan', [
            'filter' => $filter,
            'prodi' => Prodi::orderBy('nama')->get(),
            'baris' => $service->barisLaporan($filter),
        ]);
    }

    public function laporanXlsx(Request $request, RplService $service, ExcelService $excel): BinaryFileResponse
    {
        $this->pastikanAdmin();

        $baris = collect($service->barisLaporan($this->filterLaporan($request)))->map(fn (array $item) => [
            $item['nim'], $item['nama'], $item['prodi'], $item['tanggal'], $item['status'],
            $item['mata_kuliah'], $item['sks'], $item['nilai_angka'], $item['nilai_huruf'],
            $item['rekomendasi'], $item['asesor'], $item['dasar_usulan'],
        ])->all();

        return $excel->ekspor(
            'laporan-rpl.xlsx',
            'Laporan RPL',
            ['NIM', 'Nama', 'Prodi', 'Tanggal Pengajuan', 'Status Pengajuan', 'Mata Kuliah', 'SKS', 'Nilai Angka', 'Nilai Huruf', 'Rekomendasi', 'Asesor', 'Dasar Usulan'],
            $baris,
            [0 => 14, 1 => 26, 2 => 26, 3 => 14, 4 => 14, 5 => 36, 6 => 6, 7 => 12, 8 => 10, 9 => 14, 10 => 24, 11 => 40],
            [7 => '#,##0.00'],
        );
    }

    private function renderBeritaAcara(RplPengajuan $pengajuan, QrCodeService $qr, PdfService $pdf, bool $unduh): Response|RedirectResponse
    {
        $this->authorize('view', $pengajuan);

        if ($pengajuan->token_verifikasi === null) {
            return redirect()->route('rpl.show', $pengajuan)->with('gagal', 'Berita acara belum tersedia.');
        }

        $pengajuan->load(['mahasiswa.prodi.fakultas', 'diprosesOleh', 'mataKuliah.mataKuliah', 'mataKuliah.asesor']);

        $url = route('rpl.verifikasi', $pengajuan->token_verifikasi);
        $nama = 'berita-acara-rpl-'.($pengajuan->mahasiswa?->nim ?? $pengajuan->id).'.pdf';

        return $pdf->render('rpl.berita-acara', [
            'pengajuan' => $pengajuan,
            'mahasiswa' => $pengajuan->mahasiswa,
            'verifikasiUrl' => $url,
            'qrDataUri' => $qr->dataUri($url),
        ], $nama, $unduh);
    }

    private function pastikanAdmin(): void
    {
        abort_unless(request()->user()?->isAdminAkademik(), 403);
    }

    /**
     * @return array{prodi_id:int|null, status:string|null}
     */
    private function filterLaporan(Request $request): array
    {
        return [
            'prodi_id' => $request->filled('prodi_id') ? $request->integer('prodi_id') : null,
            'status' => $request->filled('status') ? (string) $request->query('status') : null,
        ];
    }
}
