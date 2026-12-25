<?php

namespace App\Http\Controllers;

use App\Models\AkreditasiBorang;
use App\Models\AkreditasiButir;
use App\Models\AkreditasiProdi;
use App\Services\UnggahanService;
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
            $unggahan = app(UnggahanService::class);
            if ($unggahan->gdriveAktif()) {
                $hasil = $unggahan->simpan($request->file('file'), 'spmi/akreditasi', now()->year);
                $data['file'] = $hasil['driver'] === 'lokal' ? $hasil['path'] : null;
                $data['file_drive_id'] = $hasil['drive_id'];
                $data['file_drive_url'] = $hasil['url'];
            } else {
                $data['file'] = $request->file('file')->store('spmi/akreditasi', 'unggahan');
                $data['file_drive_id'] = null;
                $data['file_drive_url'] = null;
            }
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
            $unggahan = app(UnggahanService::class);
            if ($unggahan->gdriveAktif()) {
                $hasil = $unggahan->simpan($request->file('file'), 'spmi/akreditasi', now()->year);
                $data['file'] = $hasil['driver'] === 'lokal' ? $hasil['path'] : null;
                $data['file_drive_id'] = $hasil['drive_id'];
                $data['file_drive_url'] = $hasil['url'];
            } else {
                $data['file'] = $request->file('file')->store('spmi/akreditasi', 'unggahan');
                $data['file_drive_id'] = null;
                $data['file_drive_url'] = null;
            }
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
            $unggahan = app(UnggahanService::class);
            if ($unggahan->gdriveAktif()) {
                $hasil = $unggahan->simpan($request->file('lampiran'), 'spmi/akreditasi', now()->year);
                $data['lampiran'] = $hasil['driver'] === 'lokal' ? $hasil['path'] : null;
                $data['lampiran_drive_id'] = $hasil['drive_id'];
                $data['lampiran_drive_url'] = $hasil['url'];
            } else {
                $data['lampiran'] = $request->file('lampiran')->store('spmi/akreditasi', 'unggahan');
                $data['lampiran_drive_id'] = null;
                $data['lampiran_drive_url'] = null;
            }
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
            $unggahan = app(UnggahanService::class);
            if ($unggahan->gdriveAktif()) {
                $hasil = $unggahan->simpan($request->file('lampiran'), 'spmi/akreditasi', now()->year);
                $data['lampiran'] = $hasil['driver'] === 'lokal' ? $hasil['path'] : null;
                $data['lampiran_drive_id'] = $hasil['drive_id'];
                $data['lampiran_drive_url'] = $hasil['url'];
            } else {
                $data['lampiran'] = $request->file('lampiran')->store('spmi/akreditasi', 'unggahan');
                $data['lampiran_drive_id'] = null;
                $data['lampiran_drive_url'] = null;
            }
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
