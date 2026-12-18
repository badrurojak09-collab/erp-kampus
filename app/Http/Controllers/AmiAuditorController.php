<?php

namespace App\Http\Controllers;

use App\Models\AmiAuditor;
use App\Models\Pegawai;
use App\Models\UnitKerja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AmiAuditorController extends Controller
{
    public function index(Request $request): View
    {
        $this->pastikanStafMutu();

        $auditor = AmiAuditor::with(['pegawai', 'unitKerja'])
            ->when($request->filled('q'), fn ($query) => $query->where('nama', 'like', '%'.$request->query('q').'%'))
            ->orderByDesc('is_ketua')
            ->orderBy('nama')
            ->get();

        return view('ami.auditor.index', [
            'auditor' => $auditor,
            'filter' => ['q' => $request->query('q')],
            'bisaKelola' => (bool) $request->user()?->isAdminSpmi(),
        ]);
    }

    public function create(): View
    {
        $this->pastikanKelolaSpmi();

        return view('ami.auditor.form', $this->dataForm(new AmiAuditor));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        AmiAuditor::create($this->dataValid($request));

        return redirect()->route('ami.auditor.index')->with('sukses', 'Auditor disimpan.');
    }

    public function edit(AmiAuditor $auditor): View
    {
        $this->pastikanKelolaSpmi();

        return view('ami.auditor.form', $this->dataForm($auditor));
    }

    public function update(Request $request, AmiAuditor $auditor): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $auditor->update($this->dataValid($request));

        return redirect()->route('ami.auditor.index')->with('sukses', 'Auditor diperbarui.');
    }

    public function destroy(AmiAuditor $auditor): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        if ($auditor->tugas()->exists()) {
            return back()->with('gagal', 'Auditor sudah punya tugas audit sehingga tidak dapat dihapus.');
        }

        $auditor->delete();

        return redirect()->route('ami.auditor.index')->with('sukses', 'Auditor dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function dataForm(AmiAuditor $auditor): array
    {
        return [
            'auditor' => $auditor,
            'pegawai' => Pegawai::orderBy('nama')->get(),
            'unitKerja' => UnitKerja::orderBy('nama')->get(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function dataValid(Request $request): array
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'pegawai_id' => ['nullable', 'integer', 'exists:pegawai,id'],
            'unit_kerja_id' => ['nullable', 'integer', 'exists:unit_kerja,id'],
            'sertifikat' => ['nullable', 'string', 'max:150'],
        ]);

        $data['is_ketua'] = $request->boolean('is_ketua');

        return $data;
    }
}
