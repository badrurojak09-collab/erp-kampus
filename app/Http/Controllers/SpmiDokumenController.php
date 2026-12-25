<?php

namespace App\Http\Controllers;

use App\Models\Prodi;
use App\Models\SpmiDokumen;
use App\Models\UnitKerja;
use App\Services\GoogleDriveService;
use App\Services\UnggahanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;

class SpmiDokumenController extends Controller
{
    public function index(Request $request): View
    {
        $this->pastikanStafMutu();

        $dokumen = SpmiDokumen::with(['prodi', 'unitKerja'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $kata = $request->query('q');
                $query->where(fn ($sub) => $sub->where('judul', 'like', '%'.$kata.'%')
                    ->orWhere('kode', 'like', '%'.$kata.'%'));
            })
            ->when($request->filled('jenis'), fn ($query) => $query->where('jenis', $request->query('jenis')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->orderByDesc('tahun')
            ->orderByDesc('id')
            ->get();

        return view('spmi.dokumen.index', [
            'dokumen' => $dokumen,
            'filter' => [
                'q' => $request->query('q'),
                'jenis' => $request->query('jenis'),
                'status' => $request->query('status'),
            ],
            'bisaKelola' => (bool) $request->user()?->isAdminSpmi(),
        ]);
    }

    public function create(): View
    {
        $this->pastikanKelolaSpmi();

        return view('spmi.dokumen.form', [
            'dokumen' => new SpmiDokumen(['status' => 'draf', 'jenis' => 'kebijakan']),
            'prodi' => Prodi::orderBy('nama')->get(),
            'unitKerja' => UnitKerja::orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request, GoogleDriveService $drive): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $data = $this->dataValid($request, true);
        $berkas = $request->file('file');
        $unggahan = app(UnggahanService::class);
        if ($unggahan->gdriveAktif()) {
            $hasil = $unggahan->simpan($berkas, 'spmi', now()->year);
            $path = $hasil['driver'] === 'lokal' ? $hasil['path'] : null;
            $data['file'] = $path;
            $data['penyimpanan'] = $hasil['driver'];
            $data['drive_file_id'] = $hasil['drive_id'];
            $data['drive_url'] = $hasil['url'];
        } else {
            $path = $berkas->store('spmi', 'unggahan');
            $data['file'] = $path;
            $data['penyimpanan'] = 'lokal';
            $data['drive_file_id'] = null;
            $data['drive_url'] = null;
        }

        $dokumen = SpmiDokumen::create($data);

        if (! $unggahan->gdriveAktif()) {
            $drive->unggahBerkasSpmi($dokumen, $path, $berkas->getClientOriginalName(), $berkas->getMimeType() ?: 'application/pdf');
        }

        return redirect()->route('spmi.dokumen.index')->with('sukses', 'Dokumen mutu disimpan.');
    }

    public function edit(SpmiDokumen $dokumen): View
    {
        $this->pastikanKelolaSpmi();

        return view('spmi.dokumen.form', [
            'dokumen' => $dokumen,
            'prodi' => Prodi::orderBy('nama')->get(),
            'unitKerja' => UnitKerja::orderBy('nama')->get(),
        ]);
    }

    public function update(Request $request, SpmiDokumen $dokumen, GoogleDriveService $drive): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $data = $this->dataValid($request, $dokumen->file === null);

        if ($request->hasFile('file')) {
            $berkas = $request->file('file');
            $unggahan = app(UnggahanService::class);
            if ($unggahan->gdriveAktif()) {
                $hasil = $unggahan->simpan($berkas, 'spmi', now()->year);
                $path = $hasil['driver'] === 'lokal' ? $hasil['path'] : null;
                $data['file'] = $path;
                $data['penyimpanan'] = $hasil['driver'];
                $data['drive_file_id'] = $hasil['drive_id'];
                $data['drive_url'] = $hasil['url'];
            } else {
                $path = $berkas->store('spmi', 'unggahan');
                $data['file'] = $path;
                $data['penyimpanan'] = 'lokal';
                $data['drive_file_id'] = null;
                $data['drive_url'] = null;
            }

            $dokumen->update($data);
            if (! $unggahan->gdriveAktif()) {
                $drive->unggahBerkasSpmi($dokumen, $path, $berkas->getClientOriginalName(), $berkas->getMimeType() ?: 'application/pdf');
            }
        } else {
            $dokumen->update($data);
        }

        return redirect()->route('spmi.dokumen.index')->with('sukses', 'Dokumen mutu diperbarui.');
    }

    public function destroy(SpmiDokumen $dokumen): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        if ($dokumen->file && Storage::disk('unggahan')->exists($dokumen->file)) {
            Storage::disk('unggahan')->delete($dokumen->file);
        }

        $dokumen->delete();

        return redirect()->route('spmi.dokumen.index')->with('sukses', 'Dokumen mutu dihapus.');
    }

    public function unduh(SpmiDokumen $dokumen): BinaryFileResponse|SymfonyRedirectResponse
    {
        abort_unless(auth()->user()?->isStafMutu(), 403);

        if ($dokumen->file && Storage::disk('unggahan')->exists($dokumen->file)) {
            return response()->download(public_path('uploads/'.$dokumen->file), basename($dokumen->file));
        }

        if ($dokumen->drive_file_id) {
            return app(UnggahanService::class)->unduhDariDrive($dokumen->drive_file_id);
        }

        if ($dokumen->drive_url) {
            return redirect()->away($dokumen->drive_url);
        }

        return back()->with('gagal', 'Berkas dokumen tidak ditemukan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function dataValid(Request $request, bool $wajibFile): array
    {
        return $request->validate([
            'kode' => ['nullable', 'string', 'max:50'],
            'judul' => ['required', 'string', 'max:200'],
            'jenis' => ['required', Rule::in(array_keys(SpmiDokumen::opsiJenis()))],
            'versi' => ['nullable', 'string', 'max:20'],
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'tanggal_terbit' => ['nullable', 'date'],
            'status' => ['required', Rule::in(array_keys(SpmiDokumen::opsiStatus()))],
            'pemilik' => ['nullable', 'string', 'max:150'],
            'ringkasan' => ['nullable', 'string', 'max:3000'],
            'dasar_hukum' => ['nullable', 'string', 'max:2000'],
            'keterangan' => ['nullable', 'string', 'max:3000'],
            'prodi_id' => ['nullable', 'integer', 'exists:prodi,id'],
            'unit_kerja_id' => ['nullable', 'integer', 'exists:unit_kerja,id'],
            'file' => [$wajibFile ? 'required' : 'nullable', 'file', 'mimes:pdf,doc,docx', 'max:8192'],
        ], [], [
            'judul' => 'judul dokumen',
            'jenis' => 'jenis dokumen',
            'status' => 'status dokumen',
            'file' => 'berkas dokumen',
        ]);
    }
}
