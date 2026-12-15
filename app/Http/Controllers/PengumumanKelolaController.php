<?php

namespace App\Http\Controllers;

use App\Http\Requests\PengumumanRequest;
use App\Models\Pengumuman;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengumumanKelolaController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('create', Pengumuman::class);

        $pengumuman = Pengumuman::query()
            ->with('prodi')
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

        Pengumuman::create($data);

        return redirect()->route('pengumuman.kelola.index')->with('sukses', 'Pengumuman berhasil disimpan.');
    }

    public function edit(Pengumuman $pengumuman): View
    {
        $this->authorize('update', Pengumuman::class);

        return view('pengumuman.kelola.form', $this->dataForm($pengumuman));
    }

    public function update(PengumumanRequest $request, Pengumuman $pengumuman): RedirectResponse
    {
        $pengumuman->update($this->bersihkanTarget($request->validated()));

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
        return [
            'pengumuman' => $pengumuman,
            'prodi' => Prodi::orderBy('nama')->get(),
            'daftarPeran' => User::LABEL_PERAN,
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

        if ($data['target'] !== 'prodi') {
            $data['target_prodi_id'] = null;
        }

        return $data;
    }
}
