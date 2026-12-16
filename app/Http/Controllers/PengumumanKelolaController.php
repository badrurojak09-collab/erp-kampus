<?php

namespace App\Http\Controllers;

use App\Http\Requests\PengumumanRequest;
use App\Models\Fakultas;
use App\Models\Kelas;
use App\Models\Pengumuman;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class PengumumanKelolaController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('create', Pengumuman::class);

        $pengumuman = Pengumuman::query()
            ->with(['prodi', 'fakultasTujuan', 'prodiTujuan', 'kelasTujuan.mataKuliah'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->when($request->filled('target'), fn ($query) => $query->where('target', $request->query('target')))
            ->when($request->filled('q'), fn ($query) => $query->where('judul', 'like', '%'.$request->query('q').'%'))
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('pengumuman.kelola.index', [
            'pengumuman' => $pengumuman,
            'filter' => [
                'q' => $request->query('q'),
                'status' => $request->query('status'),
                'target' => $request->query('target'),
            ],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Pengumuman::class);

        return view('pengumuman.kelola.form', $this->dataForm(new Pengumuman));
    }

    public function store(PengumumanRequest $request): RedirectResponse
    {
        $data = $this->bersihkanTarget($request->validated());
        $data['user_id'] = $request->user()->id;

        $pengumuman = Pengumuman::create(Arr::only($data, (new Pengumuman)->getFillable()));
        $this->simpanTarget($pengumuman, $data);

        return redirect()->route('pengumuman.kelola.index')->with('sukses', 'Pengumuman berhasil disimpan.');
    }

    public function edit(Pengumuman $pengumuman): View
    {
        $this->authorize('update', Pengumuman::class);

        return view('pengumuman.kelola.form', $this->dataForm($pengumuman));
    }

    public function update(PengumumanRequest $request, Pengumuman $pengumuman): RedirectResponse
    {
        $data = $this->bersihkanTarget($request->validated());

        $pengumuman->update(Arr::only($data, $pengumuman->getFillable()));
        $this->simpanTarget($pengumuman, $data);

        return redirect()->route('pengumuman.kelola.index')->with('sukses', 'Pengumuman berhasil diperbarui.');
    }

    public function destroy(Pengumuman $pengumuman): RedirectResponse
    {
        $this->authorize('delete', Pengumuman::class);

        $pengumuman->delete();

        return redirect()->route('pengumuman.kelola.index')->with('sukses', 'Pengumuman berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function dataForm(Pengumuman $pengumuman): array
    {
        $pengumuman->loadMissing(['fakultasTujuan', 'prodiTujuan', 'kelasTujuan']);

        $prodiIds = $pengumuman->prodiTujuan->pluck('id')->all();
        if ($prodiIds === [] && $pengumuman->target === 'prodi' && $pengumuman->target_prodi_id) {
            $prodiIds = [$pengumuman->target_prodi_id];
        }

        return [
            'pengumuman' => $pengumuman,
            'fakultas' => Fakultas::orderBy('nama')->get(),
            'prodi' => Prodi::orderBy('nama')->get(),
            'kelas' => Kelas::with(['mataKuliah', 'tahunAkademik'])->orderByDesc('id')->get(),
            'daftarPeran' => User::LABEL_PERAN,
            'terpilih' => [
                'semua' => (bool) old('semua', $pengumuman->exists && $pengumuman->target === 'semua'),
                'fakultas_ids' => array_map('intval', (array) old('fakultas_ids', $pengumuman->fakultasTujuan->pluck('id')->all())),
                'prodi_ids' => array_map('intval', (array) old('prodi_ids', $prodiIds)),
                'kelas_ids' => array_map('intval', (array) old('kelas_ids', $pengumuman->kelasTujuan->pluck('id')->all())),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function bersihkanTarget(array $data): array
    {
        if ($data['target'] !== 'peran') {
            $data['target_peran'] = null;
        }

        if ($data['target'] === 'semua') {
            $data['fakultas_ids'] = [];
            $data['prodi_ids'] = [];
            $data['kelas_ids'] = [];
        }

        $data['target_prodi_id'] = ($data['target'] !== 'semua' && ! empty($data['prodi_ids']))
            ? (int) $data['prodi_ids'][0]
            : null;

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function simpanTarget(Pengumuman $pengumuman, array $data): void
    {
        $pengumuman->targets()->delete();

        if ($data['target'] === 'semua') {
            return;
        }

        $peta = [
            'fakultas' => 'fakultas_ids',
            'prodi' => 'prodi_ids',
            'kelas' => 'kelas_ids',
        ];

        foreach ($peta as $jenis => $kunci) {
            foreach (array_unique(array_map('intval', (array) ($data[$kunci] ?? []))) as $id) {
                $pengumuman->targets()->create([
                    'jenis' => $jenis,
                    'target_id' => $id,
                ]);
            }
        }
    }
}
