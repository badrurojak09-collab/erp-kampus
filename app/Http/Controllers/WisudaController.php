<?php

namespace App\Http\Controllers;

use App\Http\Requests\WisudaPesertaRequest;
use App\Http\Requests\WisudaRequest;
use App\Models\Wisuda;
use App\Models\WisudaPeserta;
use App\Models\Yudisium;
use App\Services\WisudaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WisudaController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Wisuda::class);

        $pengguna = $request->user();

        $daftar = Wisuda::query()
            ->withCount([
                'peserta as peserta_aktif_count' => fn ($query) => $query->where('status', '!=', 'dibatalkan'),
            ])
            ->orderByDesc('tahun_wisuda')
            ->orderByDesc('tanggal_wisuda')
            ->orderByDesc('id')
            ->get();

        $pesertaSaya = collect();
        $lulusYudisium = false;

        if ($pengguna->isMahasiswa() && $pengguna->mahasiswa_id !== null) {
            $pesertaSaya = WisudaPeserta::query()
                ->where('mahasiswa_id', $pengguna->mahasiswa_id)
                ->get()
                ->keyBy('wisuda_id');

            $lulusYudisium = Yudisium::query()
                ->where('mahasiswa_id', $pengguna->mahasiswa_id)
                ->where('status', 'lulus_yudisium')
                ->exists();
        }

        return view('wisuda.index', [
            'daftar' => $daftar,
            'pesertaSaya' => $pesertaSaya,
            'lulusYudisium' => $lulusYudisium,
            'bisaKelola' => $pengguna->isAdminAkademik(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Wisuda::class);

        return view('wisuda.form', ['wisuda' => new Wisuda(['tahun_wisuda' => now()->year, 'kuota' => 100, 'biaya' => 0])]);
    }

    public function store(WisudaRequest $request): RedirectResponse
    {
        $this->authorize('create', Wisuda::class);

        Wisuda::create($request->validated());

        return redirect()->route('wisuda.index')->with('sukses', 'Periode wisuda ditambahkan.');
    }

    public function show(Wisuda $wisuda): View
    {
        $this->authorize('view', $wisuda);

        $wisuda->load(['peserta.mahasiswa.prodi']);

        return view('wisuda.show', [
            'wisuda' => $wisuda,
            'bisaKelola' => auth()->user()->isAdminAkademik(),
        ]);
    }

    public function edit(Wisuda $wisuda): View
    {
        $this->authorize('kelola', $wisuda);

        return view('wisuda.form', ['wisuda' => $wisuda]);
    }

    public function update(WisudaRequest $request, Wisuda $wisuda): RedirectResponse
    {
        $this->authorize('kelola', $wisuda);

        $wisuda->update($request->validated());

        return redirect()->route('wisuda.show', $wisuda)->with('sukses', 'Periode wisuda diperbarui.');
    }

    public function destroy(Wisuda $wisuda): RedirectResponse
    {
        $this->authorize('kelola', $wisuda);

        $wisuda->delete();

        return redirect()->route('wisuda.index')->with('sukses', 'Periode wisuda dihapus.');
    }

    public function daftar(WisudaPesertaRequest $request, Wisuda $wisuda, WisudaService $service): RedirectResponse
    {
        $this->authorize('daftar', $wisuda);

        $mahasiswa = $request->user()->mahasiswa;
        abort_if($mahasiswa === null, 403, 'Akun Anda belum terhubung ke data mahasiswa.');

        $service->daftar($wisuda, $mahasiswa, $request->validated());

        return redirect()->route('wisuda.index')->with('sukses', 'Pendaftaran wisuda berhasil.');
    }

    public function batalkanPeserta(Request $request, WisudaPeserta $peserta, WisudaService $service): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless(
            $pengguna->isMahasiswa() && $pengguna->mahasiswa_id === $peserta->mahasiswa_id,
            403,
        );

        $service->batalkan($peserta);

        return back()->with('sukses', 'Pendaftaran wisuda dibatalkan.');
    }

    public function perbaruiPeserta(WisudaPesertaRequest $request, WisudaPeserta $peserta, WisudaService $service): RedirectResponse
    {
        $this->authorize('kelola', $peserta->wisuda);

        $data = $request->validated();

        if (! isset($data['status']) || $data['status'] === null) {
            $data['status'] = $peserta->status;
        }

        $service->perbaruiPeserta($peserta, $data);

        return back()->with('sukses', 'Data peserta wisuda diperbarui.');
    }
}
