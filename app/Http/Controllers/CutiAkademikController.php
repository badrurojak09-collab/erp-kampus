<?php

namespace App\Http\Controllers;

use App\Http\Requests\CutiAkademikRequest;
use App\Models\CutiAkademik;
use App\Models\Mahasiswa;
use App\Models\TahunAkademik;
use App\Services\CutiAkademikService;
use App\Services\UnggahanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CutiAkademikController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', CutiAkademik::class);

        $pengguna = $request->user();

        $daftarCuti = CutiAkademik::query()
            ->with(['mahasiswa.prodi', 'tahunAkademik', 'pengaju', 'pemroses'])
            ->when($pengguna->isMahasiswa(), fn ($query) => $query->where('mahasiswa_id', $pengguna->mahasiswa_id ?? 0))
            ->when($pengguna->isOperatorProdi(), fn ($query) => $query->whereHas(
                'mahasiswa',
                fn ($sub) => $sub->where('prodi_id', $pengguna->prodi_id),
            ))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('siakad.cuti-akademik.index', [
            'daftarCuti' => $daftarCuti,
            'statusTerpilih' => $request->query('status'),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', CutiAkademik::class);

        $pengguna = $request->user();

        return view('siakad.cuti-akademik.form', [
            'mahasiswa' => Mahasiswa::with('prodi')->orderBy('nama')->get(),
            'daftarTahunAkademik' => TahunAkademik::orderByDesc('tahun')->orderByDesc('semester')->get(),
            'tahunAktifId' => TahunAkademik::aktif()->value('id'),
            'hanyaDiri' => $pengguna->isMahasiswa(),
            'mahasiswaSendiri' => $pengguna->mahasiswa,
        ]);
    }

    public function store(CutiAkademikRequest $request, CutiAkademikService $service): RedirectResponse
    {
        $this->authorize('create', CutiAkademik::class);

        $pengguna = $request->user();

        if ($pengguna->isMahasiswa()) {
            $mahasiswa = $pengguna->mahasiswa;
            abort_if($mahasiswa === null, 403, 'Akun Anda belum terhubung ke data mahasiswa.');
        } else {
            $mahasiswa = Mahasiswa::find($request->integer('mahasiswa_id'));
            abort_if($mahasiswa === null, 422, 'Mahasiswa belum dipilih.');
        }

        $data = $request->validated();
        if ($request->hasFile('lampiran')) {
            $unggahan = app(UnggahanService::class);
            if ($unggahan->gdriveAktif()) {
                $hasil = $unggahan->simpan($request->file('lampiran'), 'cuti-akademik', now()->year);
                $data['lampiran'] = $hasil['driver'] === 'lokal' ? $hasil['path'] : null;
                $data['lampiran_drive_id'] = $hasil['drive_id'];
                $data['lampiran_drive_url'] = $hasil['url'];
            } else {
                $data['lampiran'] = $request->file('lampiran')->store('cuti-akademik', 'unggahan');
                $data['lampiran_drive_id'] = null;
                $data['lampiran_drive_url'] = null;
            }
        } else {
            $data['lampiran'] = null;
            $data['lampiran_drive_id'] = null;
            $data['lampiran_drive_url'] = null;
        }

        $service->ajukan($mahasiswa, $data, $pengguna);

        return redirect()
            ->route('cuti-akademik.index')
            ->with('sukses', 'Pengajuan cuti akademik dikirim dan menunggu verifikasi admin akademik.');
    }

    public function show(CutiAkademik $cutiAkademik): View
    {
        $this->authorize('view', $cutiAkademik);

        $cutiAkademik->load(['mahasiswa.prodi', 'tahunAkademik', 'pengaju', 'pemroses']);

        $riwayat = $cutiAkademik->mahasiswa?->riwayatStatus()->with('pengguna')->get() ?? collect();

        return view('siakad.cuti-akademik.show', [
            'cuti' => $cutiAkademik,
            'riwayat' => $riwayat,
        ]);
    }

    public function setujui(Request $request, CutiAkademik $cutiAkademik, CutiAkademikService $service): RedirectResponse
    {
        $this->authorize('setujui', $cutiAkademik);

        $service->setujui($cutiAkademik, $request->user());

        return back()->with('sukses', 'Cuti akademik disetujui. Status mahasiswa berubah menjadi cuti.');
    }

    public function tolak(Request $request, CutiAkademik $cutiAkademik, CutiAkademikService $service): RedirectResponse
    {
        $this->authorize('tolak', $cutiAkademik);

        $data = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'min:5', 'max:1000'],
        ], [], ['alasan_penolakan' => 'alasan penolakan']);

        $service->tolak($cutiAkademik, $request->user(), $data['alasan_penolakan']);

        return back()->with('sukses', 'Pengajuan cuti akademik ditolak dengan alasan yang dicatat.');
    }

    public function aktifKembali(Request $request, CutiAkademik $cutiAkademik, CutiAkademikService $service): RedirectResponse
    {
        $this->authorize('aktifKembali', $cutiAkademik);

        $service->aktifKembali($cutiAkademik, $request->user());

        return back()->with('sukses', 'Mahasiswa aktif kembali dan riwayat status tercatat.');
    }

    public function batalkan(Request $request, CutiAkademik $cutiAkademik, CutiAkademikService $service): RedirectResponse
    {
        $this->authorize('batalkan', $cutiAkademik);

        $data = $request->validate([
            'alasan_pembatalan' => ['nullable', 'string', 'max:1000'],
        ], [], ['alasan_pembatalan' => 'alasan pembatalan']);

        $service->batalkan($cutiAkademik, $request->user(), $data['alasan_pembatalan'] ?? null);

        return back()->with('sukses', 'Cuti akademik dibatalkan.');
    }
}
