<?php

namespace App\Http\Controllers;

use App\Http\Requests\CutiRequest;
use App\Http\Requests\TolakCutiRequest;
use App\Models\Cuti;
use App\Models\JenisCuti;
use App\Models\Pegawai;
use App\Models\PengaturanSistem;
use App\Models\SaldoCuti;
use App\Services\CutiService;
use App\Services\UnggahanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class CutiController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Cuti::class);

        $pengguna = $request->user();

        $cuti = Cuti::query()
            ->with(['pegawai.prodi', 'jenisCuti', 'penyetuju', 'perekomendasi'])
            ->when($pengguna->isDosen(), fn ($query) => $query->where(fn ($sub) => $sub
                ->where('pegawai_id', $pengguna->pegawai_id ?? 0)
                ->orWhereHas('pegawai', fn ($pegawai) => $pegawai->where('atasan_id', $pengguna->pegawai_id ?? 0))))
            ->when($pengguna->isOperatorProdi(), fn ($query) => $query->whereHas(
                'pegawai',
                fn ($sub) => $sub->where('prodi_id', $pengguna->prodi_id),
            ))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
            ->orderByDesc('tanggal_mulai')
            ->paginate(15)
            ->withQueryString();

        $saldo = null;

        if ($pengguna->isDosen() && $pengguna->pegawai !== null) {
            $saldo = SaldoCuti::firstOrCreate(
                ['pegawai_id' => $pengguna->pegawai_id, 'tahun' => now()->year],
                ['saldo_awal' => 12, 'terpakai' => 0],
            );
        }

        return view('sdm.cuti.index', compact('cuti', 'saldo'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Cuti::class);

        $pengguna = $request->user();

        $pegawai = $pengguna->isDosen()
            ? Pegawai::query()->whereKey($pengguna->pegawai_id ?? 0)->get()
            : Pegawai::orderBy('nama')->get();

        return view('sdm.cuti.form', [
            'jenisCuti' => JenisCuti::orderBy('nama')->get(),
            'pegawai' => $pegawai,
            'dosen' => $pengguna->isDosen(),
            'maksCutiMelahirkan' => (int) (PengaturanSistem::aktif()->cuti_melahirkan_maks_hari ?? 180),
        ]);
    }

    public function store(CutiRequest $request, CutiService $service): RedirectResponse
    {
        $pengguna = $request->user();
        $pegawaiId = $pengguna->isDosen()
            ? $pengguna->pegawai_id
            : $request->integer('pegawai_id');

        $pegawai = Pegawai::find($pegawaiId);
        abort_if($pegawai === null, 422, 'Pegawai belum dipilih atau akun belum terhubung ke pegawai.');

        $mulai = Carbon::parse($request->validated('tanggal_mulai'));
        $selesai = Carbon::parse($request->validated('tanggal_selesai'));
        $berkas = $request->file('dokumen') ?? $request->file('surat_dokter');
        $dokumen = null;
        $dokumenDriveId = null;
        $dokumenDriveUrl = null;
        if ($berkas !== null) {
            $unggahan = app(UnggahanService::class);
            if ($unggahan->gdriveAktif()) {
                $hasil = $unggahan->simpan($berkas, 'cuti', now()->year);
                $dokumen = $hasil['driver'] === 'lokal' ? $hasil['path'] : null;
                $dokumenDriveId = $hasil['drive_id'];
                $dokumenDriveUrl = $hasil['url'];
            } else {
                $dokumen = $berkas->store('cuti', 'unggahan');
            }
        }

        Cuti::create([
            'pegawai_id' => $pegawai->id,
            'jenis_cuti_id' => $request->validated('jenis_cuti_id'),
            'tahun' => $mulai->year,
            'tanggal_mulai' => $mulai->toDateString(),
            'tanggal_selesai' => $selesai->toDateString(),
            'jumlah_hari' => $service->hitungHari($mulai, $selesai),
            'alasan' => $request->validated('alasan'),
            'dokumen' => $dokumen,
            'dokumen_drive_id' => $dokumenDriveId,
            'dokumen_drive_url' => $dokumenDriveUrl,
            'status' => 'diajukan',
        ]);

        return redirect()->route('sdm.cuti.index')->with('sukses', 'Pengajuan cuti dikirim dan menunggu rekomendasi atasan langsung/kaprodi.');
    }

    public function show(Cuti $cuti): View
    {
        $this->authorize('view', $cuti);

        $cuti->load(['pegawai.prodi', 'pegawai.jabatan', 'pegawai.atasan', 'jenisCuti', 'penyetuju', 'perekomendasi']);

        $saldo = SaldoCuti::where('pegawai_id', $cuti->pegawai_id)->where('tahun', $cuti->tahun)->first();

        return view('sdm.cuti.show', compact('cuti', 'saldo'));
    }

    public function rekomendasi(Request $request, Cuti $cuti, CutiService $service): RedirectResponse
    {
        $this->authorize('rekomendasi', $cuti);

        $data = $request->validate([
            'catatan_rekomendasi' => ['nullable', 'string', 'max:1000'],
        ], [], ['catatan_rekomendasi' => 'catatan rekomendasi']);

        $service->rekomendasi($cuti, $request->user(), $data['catatan_rekomendasi'] ?? null);

        return back()->with('sukses', 'Rekomendasi cuti dikirim ke admin SDM.');
    }

    public function setujui(Request $request, Cuti $cuti, CutiService $service): RedirectResponse
    {
        $this->authorize('setujui', $cuti);

        $service->setujui($cuti, $request->user());

        return back()->with('sukses', 'Cuti disetujui. Saldo cuti otomatis terpotong.');
    }

    public function tolak(TolakCutiRequest $request, Cuti $cuti, CutiService $service): RedirectResponse
    {
        $this->authorize('tolak', $cuti);

        $service->tolak($cuti, $request->user(), $request->validated('alasan_penolakan'));

        return back()->with('sukses', 'Pengajuan cuti ditolak.');
    }
}
