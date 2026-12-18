<?php

namespace App\Http\Controllers;

use App\Models\AkreditasiBorang;
use App\Models\AkreditasiButir;
use App\Models\AkreditasiProdi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AkreditasiPersiapanController extends Controller
{
    public function borangStore(Request $request): RedirectResponse
    {
        $this->authorize('create', AkreditasiProdi::class);

        $data = $this->dataBorang($request);

        if ($request->hasFile('file')) {
            $data['file'] = $request->file('file')->store('spmi/akreditasi', 'unggahan');
        }

        AkreditasiBorang::create($data);

        return back()->with('sukses', 'Dokumen borang/LED disimpan.');
    }

    public function borangUpdate(Request $request, AkreditasiBorang $borang): RedirectResponse
    {
        $this->authorize('create', AkreditasiProdi::class);

        $data = $this->dataBorang($request);

        if ($request->hasFile('file')) {
            if ($borang->file && Storage::disk('unggahan')->exists($borang->file)) {
                Storage::disk('unggahan')->delete($borang->file);
            }
            $data['file'] = $request->file('file')->store('spmi/akreditasi', 'unggahan');
        }

        $borang->update($data);

        return back()->with('sukses', 'Dokumen borang/LED diperbarui.');
    }

    public function borangDestroy(AkreditasiBorang $borang): RedirectResponse
    {
        $this->authorize('create', AkreditasiProdi::class);

        if ($borang->file && Storage::disk('unggahan')->exists($borang->file)) {
            Storage::disk('unggahan')->delete($borang->file);
        }

        $borang->delete();

        return back()->with('sukses', 'Dokumen borang/LED dihapus.');
    }

    public function butirStore(Request $request): RedirectResponse
    {
        $this->authorize('create', AkreditasiProdi::class);

        $data = $this->dataButir($request);

        if ($request->hasFile('lampiran')) {
            $data['lampiran'] = $request->file('lampiran')->store('spmi/akreditasi', 'unggahan');
        }

        AkreditasiButir::create($data);

        return back()->with('sukses', 'Butir penilaian pemenuhan disimpan.');
    }

    public function butirUpdate(Request $request, AkreditasiButir $butir): RedirectResponse
    {
        $this->authorize('create', AkreditasiProdi::class);

        $data = $this->dataButir($request);

        if ($request->hasFile('lampiran')) {
            if ($butir->lampiran && Storage::disk('unggahan')->exists($butir->lampiran)) {
                Storage::disk('unggahan')->delete($butir->lampiran);
            }
            $data['lampiran'] = $request->file('lampiran')->store('spmi/akreditasi', 'unggahan');
        }

        $butir->update($data);

        return back()->with('sukses', 'Butir penilaian pemenuhan diperbarui.');
    }

    public function butirDestroy(AkreditasiButir $butir): RedirectResponse
    {
        $this->authorize('create', AkreditasiProdi::class);

        if ($butir->lampiran && Storage::disk('unggahan')->exists($butir->lampiran)) {
            Storage::disk('unggahan')->delete($butir->lampiran);
        }

        $butir->delete();

        return back()->with('sukses', 'Butir penilaian pemenuhan dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function dataBorang(Request $request): array
    {
        return $request->validate([
            'prodi_id' => ['nullable', 'integer', 'exists:prodi,id'],
            'nama' => ['required', 'string', 'max:150'],
            'jenis' => ['required', Rule::in(array_keys(AkreditasiBorang::opsiJenis()))],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx', 'max:8192'],
            'keterangan' => ['nullable', 'string', 'max:3000'],
            'dasar_hukum' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'nama' => 'nama dokumen',
            'jenis' => 'jenis dokumen',
            'file' => 'berkas dokumen',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function dataButir(Request $request): array
    {
        return $request->validate([
            'prodi_id' => ['nullable', 'integer', 'exists:prodi,id'],
            'nomor' => ['nullable', 'string', 'max:30'],
            'butir' => ['required', 'string', 'max:3000'],
            'status' => ['required', Rule::in(array_keys(AkreditasiButir::STATUS))],
            'lampiran' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png', 'max:8192'],
            'catatan' => ['nullable', 'string', 'max:3000'],
        ], [], [
            'butir' => 'butir penilaian',
            'status' => 'status pemenuhan',
        ]);
    }
}
