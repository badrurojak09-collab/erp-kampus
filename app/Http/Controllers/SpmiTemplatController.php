<?php

namespace App\Http\Controllers;

use App\Models\AmiPeriode;
use App\Models\Prodi;
use App\Models\SpmiTemplat;
use App\Services\TemplatMutuService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SpmiTemplatController extends Controller
{
    public function index(TemplatMutuService $service): View
    {
        $this->pastikanStafMutu();

        if (SpmiTemplat::count() === 0) {
            $service->pastikanBawaan();
        }

        return view('spmi.templat.index', [
            'templat' => SpmiTemplat::orderByDesc('is_bawaan')->orderBy('nama')->get(),
            'jenisLabel' => SpmiTemplat::JENIS,
            'periode' => AmiPeriode::orderByDesc('tahun')->orderByDesc('id')->get(),
            'prodi' => Prodi::orderBy('nama')->get(),
            'bisaKelola' => (bool) auth()->user()?->isAdminSpmi(),
        ]);
    }

    public function create(): View
    {
        $this->pastikanKelolaSpmi();

        return view('spmi.templat.form', [
            'templat' => new SpmiTemplat(['jenis' => 'standar', 'is_bawaan' => false]),
            'jenisLabel' => SpmiTemplat::JENIS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $data = $this->dataValid($request);
        $dataJson = trim((string) ($data['data_json'] ?? ''));
        unset($data['data_json']);

        $dataArray = [];

        if ($dataJson !== '') {
            $decoded = json_decode($dataJson, true);

            if (! is_array($decoded)) {
                return back()->withInput()->withErrors(['data_json' => 'Data templat harus berupa JSON yang valid (objek/array).']);
            }

            $dataArray = $decoded;
        }

        SpmiTemplat::create(array_merge($data, [
            'is_bawaan' => false,
            'data' => $dataArray,
        ]));

        return redirect()->route('spmi.templat.index')->with('sukses', 'Templat mutu disimpan.');
    }

    public function muat(Request $request, SpmiTemplat $templat, TemplatMutuService $service): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $data = $request->validate([
            'periode_id' => ['nullable', 'integer', 'exists:ami_periode,id'],
            'prodi_id' => ['nullable', 'integer', 'exists:prodi,id'],
        ]);

        $hasil = $service->muat($templat, $data['periode_id'] ?? null, $data['prodi_id'] ?? null);

        return back()->with('sukses', sprintf(
            'Templat "%s" dimuat: %d ditambah, %d dilewati.',
            $templat->nama,
            $hasil['ditambah'],
            $hasil['dilewati'],
        ));
    }

    public function destroy(SpmiTemplat $templat): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $templat->delete();

        return redirect()->route('spmi.templat.index')->with('sukses', 'Templat mutu dihapus.');
    }

    public function simpanStandar(Request $request, TemplatMutuService $service): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $data = $this->dataValid($request, false);
        unset($data['data_json']);
        $data['jenis'] = 'standar';

        $templat = $service->simpanDariStandar($data);

        return redirect()->route('spmi.templat.index')->with('sukses', 'Templat "'.$templat->nama.'" dibuat dari data standar saat ini.');
    }

    public function simpanChecklist(Request $request, TemplatMutuService $service): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $data = $this->dataValid($request, false);
        unset($data['data_json']);
        $data['jenis'] = 'checklist';

        $templat = $service->simpanDariChecklist($data);

        return redirect()->route('spmi.templat.index')->with('sukses', 'Templat "'.$templat->nama.'" dibuat dari data checklist saat ini.');
    }

    /**
     * @return array<string, mixed>
     */
    private function dataValid(Request $request, bool $wajibJenis = true): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'jenis' => [$wajibJenis ? 'required' : 'nullable', Rule::in(array_keys(SpmiTemplat::JENIS))],
            'versi' => ['nullable', 'string', 'max:20'],
            'tanggal_berlaku' => ['nullable', 'date'],
            'catatan_aturan' => ['nullable', 'string', 'max:3000'],
            'sumber' => ['nullable', 'string', 'max:150'],
            'data_json' => ['nullable', 'string', 'max:200000'],
        ], [], [
            'nama' => 'nama templat',
            'jenis' => 'jenis templat',
            'catatan_aturan' => 'catatan aturan',
        ]);
    }
}
