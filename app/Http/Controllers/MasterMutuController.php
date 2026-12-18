<?php

namespace App\Http\Controllers;

use App\Models\MasterMutu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MasterMutuController extends Controller
{
    public function index(Request $request): View
    {
        $this->pastikanStafMutu();

        $jenis = (string) $request->query('jenis', '');
        $q = trim((string) $request->query('q', ''));

        $data = MasterMutu::query()
            ->when(isset(MasterMutu::JENIS[$jenis]) && $jenis !== '', fn ($query) => $query->where('jenis', $jenis))
            ->when($q !== '', fn ($query) => $query->where(fn ($sub) => $sub->where('nama', 'like', '%'.$q.'%')->orWhere('kode', 'like', '%'.$q.'%')))
            ->orderByRaw("case when jenis = 'kelompok_standar' then 1 when jenis = 'peringkat_akreditasi' then 2 when jenis = 'lembaga_akreditasi' then 3 when jenis = 'jenis_dokumen' then 4 when jenis = 'jawaban_ami' then 5 when jenis = 'kategori_temuan' then 6 when jenis = 'jenis_borang' then 7 else 99 end")
            ->orderBy('jenis')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->groupBy('jenis');

        return view('spmi.master.index', [
            'kelompok' => $data,
            'filter' => ['jenis' => $jenis, 'q' => $q],
            'jenisLabel' => MasterMutu::JENIS,
            'bisaKelola' => (bool) $request->user()?->isAdminSpmi(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->pastikanKelolaSpmi();

        $jenis = (string) $request->query('jenis', 'kelompok_standar');

        return view('spmi.master.form', [
            'master' => new MasterMutu([
                'jenis' => isset(MasterMutu::JENIS[$jenis]) ? $jenis : 'kelompok_standar',
                'urutan' => 0,
                'is_aktif' => true,
            ]),
            'jenisLabel' => MasterMutu::JENIS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        MasterMutu::create($this->dataValid($request));

        return redirect()->route('spmi.master.index')->with('sukses', 'Master data acuan disimpan.');
    }

    public function edit(MasterMutu $master): View
    {
        $this->pastikanKelolaSpmi();

        return view('spmi.master.form', [
            'master' => $master,
            'jenisLabel' => MasterMutu::JENIS,
        ]);
    }

    public function update(Request $request, MasterMutu $master): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $master->update($this->dataValid($request, $master));

        return redirect()->route('spmi.master.index', ['jenis' => $master->jenis])->with('sukses', 'Master data acuan diperbarui.');
    }

    public function destroy(MasterMutu $master): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $jenis = $master->jenis;
        $master->delete();

        return redirect()->route('spmi.master.index', ['jenis' => $jenis])->with('sukses', 'Master data acuan dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function dataValid(Request $request, ?MasterMutu $master = null): array
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(array_keys(MasterMutu::JENIS))],
            'kode' => ['required', 'string', 'max:60', Rule::unique('spmi_master_acuan', 'kode')->where(fn ($q) => $q->where('jenis', $request->input('jenis')))->ignore($master?->id)],
            'nama' => ['required', 'string', 'max:150'],
            'nilai' => ['nullable', 'numeric', 'min:-999999', 'max:999999'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_aktif' => ['nullable', 'boolean'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'dasar_hukum' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'jenis' => 'jenis master',
            'kode' => 'kode',
            'nama' => 'nama',
            'dasar_hukum' => 'dasar hukum',
        ]);

        $data['nilai'] = ($data['nilai'] ?? '') !== '' ? $data['nilai'] : null;
        $data['urutan'] = $data['urutan'] ?? 0;
        $data['is_aktif'] = $request->boolean('is_aktif');

        return $data;
    }
}
