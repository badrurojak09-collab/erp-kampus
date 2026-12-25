<?php

namespace App\Http\Controllers;

use App\Http\Requests\DosenRequest;
use App\Models\Dosen;
use App\Models\Prodi;
use App\Services\AkunDosenService;
use App\Services\AnggotaPerpustakaanService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DosenController extends Controller
{
    public function index(Request $request): View
    {
        $daftarDosen = Dosen::query()
            ->cari($request->query('q'), ['nidn', 'nama'])
            ->when($request->filled('prodi'), fn ($query) => $query->where('prodi_id', $request->integer('prodi')))
            ->with(['prodi', 'user'])
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('master.dosen.index', [
            'daftarDosen' => $daftarDosen,
            'daftarProdi' => $this->daftarProdi(),
            'kataKunci' => $request->query('q'),
            'prodiTerpilih' => $request->query('prodi'),
            'jumlahTanpaAkun' => Dosen::aktif()->whereNull('user_id')->count(),
        ]);
    }

    public function create(): View
    {
        return view('master.dosen.form', [
            'dosen' => new Dosen,
            'daftarProdi' => $this->daftarProdi(),
        ]);
    }

    public function store(DosenRequest $request): RedirectResponse
    {
        $dosen = Dosen::create($request->validated());

        if ($dosen->status === 'aktif') {
            app(AkunDosenService::class)->pastikanAkun($dosen);
            app(AnggotaPerpustakaanService::class)->pastikanUntukDosen($dosen);
        }

        return redirect()
            ->route('dosen.index')
            ->with('sukses', 'Data dosen berhasil ditambahkan.');
    }

    public function show(Dosen $dosen): RedirectResponse
    {
        return redirect()->route('dosen.edit', $dosen);
    }

    public function edit(Dosen $dosen): View
    {
        return view('master.dosen.form', [
            'dosen' => $dosen,
            'daftarProdi' => $this->daftarProdi(),
        ]);
    }

    public function update(DosenRequest $request, Dosen $dosen): RedirectResponse
    {
        $dosen->update($request->validated());

        if ($dosen->status === 'aktif') {
            $dosenSegar = $dosen->fresh();
            app(AkunDosenService::class)->pastikanAkun($dosenSegar);
            app(AnggotaPerpustakaanService::class)->pastikanUntukDosen($dosenSegar);
        }

        return redirect()
            ->route('dosen.index')
            ->with('sukses', 'Data dosen berhasil diperbarui.');
    }

    public function destroy(Dosen $dosen): RedirectResponse
    {
        $dosen->delete();

        return redirect()
            ->route('dosen.index')
            ->with('sukses', 'Data dosen berhasil dihapus.');
    }

    public function sinkronkanAkun(AkunDosenService $service): RedirectResponse
    {
        abort_unless(request()->user()?->isAdminSdm() ?? false, 403);

        $hasil = $service->sinkronkanSemua();

        return back()->with(
            'sukses',
            'Sinkronisasi akun dosen selesai: '.$hasil['dibuat'].' akun dibuat, '
                .$hasil['sudah_ada'].' sudah punya akun, '.$hasil['dilewati'].' dilewati (nonaktif/terhapus).',
        );
    }

    /**
     * @return Collection<int, Prodi>
     */
    private function daftarProdi(): Collection
    {
        return Prodi::aktif()->with('fakultas')->orderBy('nama')->get();
    }
}
