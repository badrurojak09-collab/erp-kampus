<?php

namespace App\Http\Controllers;

use App\Http\Requests\SkripsiBimbinganRequest;
use App\Http\Requests\SkripsiJadwalRequest;
use App\Http\Requests\SkripsiJudulRequest;
use App\Http\Requests\SkripsiNilaiRequest;
use App\Http\Requests\SkripsiPersyaratanRequest;
use App\Http\Requests\SkripsiRequest;
use App\Http\Requests\SkripsiRevisiFinalRequest;
use App\Http\Requests\SkripsiTinjauanRequest;
use App\Models\CekKemiripan;
use App\Models\Dosen;
use App\Models\Skripsi;
use App\Models\SkripsiBimbingan;
use App\Models\SkripsiPersyaratan;
use App\Models\TahunAkademik;
use App\Services\PdfService;
use App\Services\QrCodeService;
use App\Services\SkripsiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class SkripsiController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Skripsi::class);

        $pengguna = $request->user();

        $daftar = Skripsi::query()
            ->with(['mahasiswa.prodi', 'tahunAkademik', 'pembimbing1', 'pembimbing2', 'penguji1'])
            ->when($pengguna->isMahasiswa(), fn ($query) => $query->where('mahasiswa_id', $pengguna->mahasiswa_id ?? 0))
            ->when($pengguna->isOperatorProdi(), fn ($query) => $query->whereHas(
                'mahasiswa',
                fn ($sub) => $sub->where('prodi_id', $pengguna->prodi_id ?? 0),
            ))
            ->when($pengguna->isDosen(), function ($query) use ($pengguna) {
                $dosenId = (int) ($pengguna->dosen_id ?? 0);
                $query->where(function ($sub) use ($dosenId) {
                    $sub->where('dosen_pembimbing1_id', $dosenId)
                        ->orWhere('dosen_pembimbing2_id', $dosenId)
                        ->orWhere('dosen_penguji1_id', $dosenId)
                        ->orWhere('dosen_penguji2_id', $dosenId)
                        ->orWhere('dosen_penguji3_id', $dosenId);
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->when($request->filled('tahun_akademik_id'), fn ($query) => $query->where('tahun_akademik_id', $request->integer('tahun_akademik_id')))
            ->when($request->filled('q'), fn ($query) => $query->where(function ($sub) use ($request) {
                $kata = '%'.$request->query('q').'%';
                $sub->where('judul', 'like', $kata)
                    ->orWhereHas('mahasiswa', fn ($mhs) => $mhs->where('nama', 'like', $kata)->orWhere('nim', 'like', $kata));
            }))
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('skripsi.index', [
            'daftar' => $daftar,
            'tahunAkademik' => TahunAkademik::orderByDesc('tahun')->orderByDesc('semester')->get(),
            'statusTerpilih' => $request->query('status'),
            'tahunTerpilih' => $request->query('tahun_akademik_id'),
            'kataKunci' => $request->query('q'),
        ]);
    }

    public function bimbingan(Request $request): View
    {
        $pengguna = $request->user();
        abort_unless($pengguna->isDosen(), 403);

        $dosenId = (int) ($pengguna->dosen_id ?? 0);

        $daftar = SkripsiBimbingan::query()
            ->where('dosen_id', $dosenId)
            ->with(['skripsi.mahasiswa.prodi'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 ELSE 1 END")
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $skripsiDibimbing = Skripsi::query()
            ->whereIn('status', ['disetujui_judul', 'bimbingan', 'siap_sidang', 'sidang', 'revisi'])
            ->where(function ($sub) use ($dosenId) {
                $sub->where('dosen_pembimbing1_id', $dosenId)
                    ->orWhere('dosen_pembimbing2_id', $dosenId)
                    ->orWhere('dosen_penguji1_id', $dosenId)
                    ->orWhere('dosen_penguji2_id', $dosenId)
                    ->orWhere('dosen_penguji3_id', $dosenId);
            })
            ->with(['mahasiswa.prodi'])
            ->orderByDesc('id')
            ->get();

        return view('skripsi.bimbingan', [
            'daftar' => $daftar,
            'skripsiDibimbing' => $skripsiDibimbing,
            'statusTerpilih' => $request->query('status'),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Skripsi::class);

        $mahasiswa = $request->user()->mahasiswa;
        abort_if($mahasiswa === null, 403, 'Akun Anda belum terhubung ke data mahasiswa.');

        $skripsiAktif = Skripsi::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->whereNotIn('status', ['ditolak', 'selesai'])
            ->latest('id')
            ->first();

        return view('skripsi.form', [
            'mahasiswa' => $mahasiswa->load('prodi'),
            'skripsiAktif' => $skripsiAktif,
            'tahunAkademik' => TahunAkademik::orderByDesc('tahun')->orderByDesc('semester')->get(),
            'tahunAktifId' => TahunAkademik::aktif()->value('id'),
        ]);
    }

    public function store(SkripsiRequest $request, SkripsiService $service): RedirectResponse
    {
        $this->authorize('create', Skripsi::class);

        $mahasiswa = $request->user()->mahasiswa;
        abort_if($mahasiswa === null, 403, 'Akun Anda belum terhubung ke data mahasiswa.');

        $skripsi = $service->ajukan($mahasiswa, $request->user(), $request->validated());

        return redirect()->route('skripsi.show', $skripsi)->with('sukses', 'Pengajuan judul skripsi dikirim dan menunggu verifikasi.');
    }

    public function show(Skripsi $skripsi): View
    {
        $this->authorize('view', $skripsi);

        $skripsi->load([
            'mahasiswa.prodi.fakultas', 'tahunAkademik',
            'pembimbing1', 'pembimbing2', 'penguji1', 'penguji2', 'penguji3',
            'bimbingan.dosen', 'persyaratan',
        ]);

        $pengguna = auth()->user();
        $bisaKelola = $pengguna->can('kelola', $skripsi);
        $bisaIsiBimbingan = $pengguna->isMahasiswa() && $pengguna->mahasiswa_id === $skripsi->mahasiswa_id;
        $bisaCekKemiripan = $pengguna->hasRole('super_admin')
            || $pengguna->isAdminAkademik()
            || ($pengguna->isDosen() && $pengguna->dosen_id !== null && $skripsi->melibatkanDosen((int) $pengguna->dosen_id));

        $cekSkripsi = CekKemiripan::query()
            ->where('jenis_dokumen', 'skripsi')
            ->where('dokumen_id', $skripsi->id)
            ->latest()
            ->first();

        return view('skripsi.show', [
            'skripsi' => $skripsi,
            'daftarDosen' => $bisaKelola ? Dosen::aktif()->orderBy('nama')->get() : collect(),
            'bisaKelola' => $bisaKelola,
            'bisaTinjau' => $pengguna->can('tinjauBimbingan', $skripsi),
            'bisaNilai' => $pengguna->can('inputNilai', $skripsi),
            'bisaIsiBimbingan' => $bisaIsiBimbingan,
            'bisaRevisiFinal' => $pengguna->can('ajukanRevisiFinal', $skripsi),
            'bisaCekKemiripan' => $bisaCekKemiripan,
            'cekSkripsi' => $cekSkripsi,
        ]);
    }

    public function setujuiJudul(SkripsiJudulRequest $request, Skripsi $skripsi, SkripsiService $service): RedirectResponse
    {
        $this->authorize('kelola', $skripsi);

        $service->setujuiJudul($skripsi, $request->user(), $request->validated());

        return back()->with('sukses', 'Judul disetujui dan pembimbing/penguji ditetapkan.');
    }

    public function tolakJudul(Request $request, Skripsi $skripsi, SkripsiService $service): RedirectResponse
    {
        $this->authorize('kelola', $skripsi);

        $data = $request->validate([
            'catatan' => ['required', 'string', 'min:3', 'max:2000'],
        ], [], ['catatan' => 'catatan penolakan']);

        $service->tolakJudul($skripsi, $data['catatan']);

        return back()->with('sukses', 'Pengajuan skripsi ditolak.');
    }

    public function tambahBimbingan(SkripsiBimbinganRequest $request, Skripsi $skripsi, SkripsiService $service): RedirectResponse
    {
        $this->authorize('isiBimbingan', $skripsi);

        $data = $request->validated();
        $data['file_konsultasi'] = $request->file('file_konsultasi');

        $service->tambahBimbingan($skripsi, $request->user(), $data);

        return back()->with('sukses', 'Catatan bimbingan dikirim dan menunggu tinjauan dosen.');
    }

    public function tinjauBimbingan(SkripsiTinjauanRequest $request, SkripsiBimbingan $bimbingan, SkripsiService $service): RedirectResponse
    {
        $skripsi = $bimbingan->skripsi;
        abort_if($skripsi === null, 404);
        $this->authorize('tinjauBimbingan', $skripsi);

        $service->tinjauBimbingan($bimbingan, $request->user(), $request->validated());

        return back()->with('sukses', 'Tinjauan bimbingan disimpan.');
    }

    public function jadwalSidang(SkripsiJadwalRequest $request, Skripsi $skripsi, SkripsiService $service): RedirectResponse
    {
        $this->authorize('kelola', $skripsi);

        $service->jadwalkanSidang($skripsi, $request->user(), $request->validated());

        return back()->with('sukses', 'Jadwal sidang ditetapkan.');
    }

    public function inputNilai(SkripsiNilaiRequest $request, Skripsi $skripsi, SkripsiService $service): RedirectResponse
    {
        $this->authorize('inputNilai', $skripsi);

        $service->inputNilai($skripsi, $request->user(), $request->validated());

        return back()->with('sukses', 'Nilai sidang disimpan.');
    }

    public function tambahPersyaratan(SkripsiPersyaratanRequest $request, Skripsi $skripsi, SkripsiService $service): RedirectResponse
    {
        $this->authorize('kelola', $skripsi);

        $service->tambahPersyaratan($skripsi, $request->validated('nama'), $request->file('file'), $request->user());

        return back()->with('sukses', 'Syarat skripsi ditambahkan.');
    }

    public function centangPersyaratan(Request $request, SkripsiPersyaratan $persyaratan, SkripsiService $service): RedirectResponse
    {
        $skripsi = $persyaratan->skripsi;
        abort_if($skripsi === null, 404);
        $this->authorize('kelola', $skripsi);

        $service->centangPersyaratan($persyaratan, $request->user(), $request->boolean('terpenuhi'));

        return back()->with('sukses', 'Checklist persyaratan diperbarui.');
    }

    public function unggahRevisiFinal(SkripsiRevisiFinalRequest $request, Skripsi $skripsi, SkripsiService $service): RedirectResponse
    {
        $this->authorize('ajukanRevisiFinal', $skripsi);

        $service->unggahRevisiFinal($skripsi, $request->file('file_revisi_final'));

        return back()->with('sukses', 'Revisi final diunggah. Skripsi dinyatakan selesai.');
    }

    public function beritaAcaraCetak(Skripsi $skripsi, QrCodeService $qr, SkripsiService $service, PdfService $pdf): Response|RedirectResponse
    {
        return $this->renderBeritaAcara($skripsi, $qr, $service, $pdf, false);
    }

    public function beritaAcaraPdf(Skripsi $skripsi, QrCodeService $qr, SkripsiService $service, PdfService $pdf): Response|RedirectResponse
    {
        return $this->renderBeritaAcara($skripsi, $qr, $service, $pdf, true);
    }

    public function verifikasi(string $token): View
    {
        $skripsi = Skripsi::with(['mahasiswa.prodi', 'pembimbing1', 'penguji1'])
            ->where('token_verifikasi', $token)
            ->firstOrFail();

        return view('skripsi.verifikasi', [
            'skripsi' => $skripsi,
            'valid' => in_array($skripsi->status, ['sidang', 'revisi', 'selesai'], true),
        ]);
    }

    private function renderBeritaAcara(Skripsi $skripsi, QrCodeService $qr, SkripsiService $service, PdfService $pdf, bool $unduh): Response|RedirectResponse
    {
        $this->authorize('view', $skripsi);

        if ($skripsi->token_verifikasi === null) {
            return redirect()->route('skripsi.show', $skripsi)->with('gagal', 'Berita acara belum tersedia karena sidang belum dijadwalkan.');
        }

        $nama = 'berita-acara-sidang-'.$skripsi->mahasiswa?->nim.'-'.$skripsi->id.'.pdf';

        return $pdf->render('skripsi.berita-acara', $service->dataBeritaAcara($skripsi, $qr), $nama, $unduh);
    }
}
