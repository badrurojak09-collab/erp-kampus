<?php

namespace App\Http\Controllers;

use App\Http\Requests\SuratRequest;
use App\Models\Surat;
use App\Services\PenomoranSuratService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SuratController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Surat::class);

        $surat = Surat::query()
            ->cari($request->query('q'), ['nomor_surat', 'perihal', 'pengirim', 'tujuan'])
            ->when($request->filled('jenis'), fn ($query) => $query->where('jenis', $request->query('jenis')))
            ->when($request->filled('sifat'), fn ($query) => $query->where('sifat', $request->query('sifat')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('surat.index', [
            'surat' => $surat,
            'filter' => [
                'q' => $request->query('q'),
                'jenis' => $request->query('jenis'),
                'sifat' => $request->query('sifat'),
                'status' => $request->query('status'),
            ],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Surat::class);

        return view('surat.form', ['surat' => new Surat]);
    }

    public function store(SuratRequest $request, PenomoranSuratService $penomoran): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('file_scan')) {
            $data['file_scan'] = $request->file('file_scan')->store('surat', 'unggahan');
        } else {
            unset($data['file_scan']);
        }

        if ($data['jenis'] === 'keluar') {
            unset($data['nomor_surat']);
            $surat = $penomoran->buatSuratKeluar($data, $request->user());
        } else {
            $data['kode_surat'] = null;
            $data['nomor_urut'] = null;
            $data['tahun'] = Carbon::parse($data['tanggal'])->year;
            $data['user_id'] = $request->user()->id;
            $surat = Surat::create($data);
        }

        return redirect()->route('surat.show', $surat)
            ->with('sukses', 'Surat disimpan dengan nomor '.$surat->nomor_surat.'.');
    }

    public function show(Surat $surat): View
    {
        $this->authorize('view', Surat::class);

        $surat->load('user');

        return view('surat.show', compact('surat'));
    }

    public function edit(Surat $surat): View
    {
        $this->authorize('update', Surat::class);

        return view('surat.form', compact('surat'));
    }

    public function update(SuratRequest $request, Surat $surat): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('file_scan')) {
            if ($surat->file_scan) {
                Storage::disk('unggahan')->delete($surat->file_scan);
            }

            $data['file_scan'] = $request->file('file_scan')->store('surat', 'unggahan');
        } else {
            unset($data['file_scan']);
        }

        if ($surat->jenis === 'keluar') {
            unset($data['nomor_surat'], $data['kode_surat']);
        } else {
            $data['tahun'] = Carbon::parse($data['tanggal'])->year;
        }

        $surat->update($data);

        return redirect()->route('surat.show', $surat)->with('sukses', 'Data surat berhasil diperbarui.');
    }

    public function destroy(Surat $surat): RedirectResponse
    {
        $this->authorize('delete', Surat::class);

        if ($surat->file_scan) {
            Storage::disk('unggahan')->delete($surat->file_scan);
        }

        $surat->delete();

        return redirect()->route('surat.index')->with('sukses', 'Surat berhasil dihapus.');
    }
}
