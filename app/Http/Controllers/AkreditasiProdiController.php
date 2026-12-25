<?php

namespace App\Http\Controllers;

use App\Http\Requests\AkreditasiProdiRequest;
use App\Models\AkreditasiInstitusi;
use App\Models\AkreditasiProdi;
use App\Models\Prodi;
use App\Models\SpmiDokumen;
use App\Models\SpmiStandar;
use App\Services\AkreditasiPersiapanService;
use App\Services\UnggahanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AkreditasiProdiController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', AkreditasiProdi::class);

        $daftar = AkreditasiProdi::with('prodi')
            ->orderByDesc('masa_berlaku_akhir')
            ->orderByDesc('id')
            ->get();

        $bisaKelola = (bool) (auth()->user()?->isAdminPmb() || auth()->user()?->isAdminSpmi());

        return view('pmb.akreditasi.index', [
            'daftar' => $daftar,
            'institusi' => AkreditasiInstitusi::aktif(),
            'perluPerhatian' => $daftar->filter(fn (AkreditasiProdi $a) => in_array($a->status_peringatan, ['segera', 'kritis', 'kedaluwarsa'], true)),
            'prodiTanpaAkreditasi' => Prodi::whereDoesntHave('akreditasiProdi')->orderBy('nama')->get(),
            'batasBulan' => (int) config('pmb.akreditasi_peringatan_bulan', 6),
            'bisaKelola' => $bisaKelola,
            'jumlahRiwayat' => $daftar->count(),
        ]);
    }

    public function daftarProdi(): View
    {
        $this->authorize('viewAny', AkreditasiProdi::class);

        $prodi = Prodi::with('akreditasiTerbaru')
            ->withCount('akreditasiProdi as jumlah_riwayat')
            ->orderBy('nama')
            ->get();

        return view('pmb.akreditasi.prodi-index', [
            'prodi' => $prodi,
            'institusi' => AkreditasiInstitusi::aktif(),
        ]);
    }

    public function show(Prodi $prodi, AkreditasiPersiapanService $persiapan): View
    {
        $this->authorize('viewAny', AkreditasiProdi::class);

        $riwayat = $prodi->akreditasiProdi()
            ->orderByDesc('masa_berlaku_akhir')
            ->orderByDesc('id')
            ->get();

        return view('pmb.akreditasi.prodi-show', [
            'prodi' => $prodi,
            'riwayat' => $riwayat,
            'persiapan' => $persiapan->ringkasan($prodi->id),
            'dokumenMutu' => SpmiDokumen::where('prodi_id', $prodi->id)->orderByDesc('tahun')->orderByDesc('id')->get(),
            'standar' => SpmiStandar::with('indikator')->orderBy('nomor_urut')->orderBy('kode')->get(),
            'bisaKelola' => (bool) (auth()->user()?->isAdminPmb() || auth()->user()?->isAdminSpmi()),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', AkreditasiProdi::class);

        return view('pmb.akreditasi.form', [
            'akreditasi' => new AkreditasiProdi(['status' => 'aktif']),
            'prodi' => Prodi::orderBy('nama')->get(),
        ]);
    }

    public function store(AkreditasiProdiRequest $request): RedirectResponse
    {
        $this->authorize('create', AkreditasiProdi::class);

        $data = $request->validated();
        $data['status'] = $data['status'] ?? 'aktif';

        if ($request->hasFile('file_sk')) {
            $unggahan = app(UnggahanService::class);
            if ($unggahan->gdriveAktif()) {
                $hasil = $unggahan->simpan($request->file('file_sk'), 'spmi/akreditasi', now()->year);
                $data['file_sk'] = $hasil['driver'] === 'lokal' ? $hasil['path'] : null;
                $data['file_sk_drive_id'] = $hasil['drive_id'];
                $data['file_sk_drive_url'] = $hasil['url'];
            } else {
                $data['file_sk'] = $request->file('file_sk')->store('spmi/akreditasi', 'unggahan');
                $data['file_sk_drive_id'] = null;
                $data['file_sk_drive_url'] = null;
            }
        }

        AkreditasiProdi::create($data);

        return redirect()->route('akreditasi.index')->with('sukses', 'Data akreditasi prodi ditambahkan.');
    }

    public function edit(AkreditasiProdi $akreditasi): View
    {
        $this->authorize('update', $akreditasi);

        return view('pmb.akreditasi.form', [
            'akreditasi' => $akreditasi,
            'prodi' => Prodi::orderBy('nama')->get(),
        ]);
    }

    public function update(AkreditasiProdiRequest $request, AkreditasiProdi $akreditasi): RedirectResponse
    {
        $this->authorize('update', $akreditasi);

        $data = $request->validated();
        $data['status'] = $data['status'] ?? ($akreditasi->status ?: 'aktif');

        if ($request->hasFile('file_sk')) {
            if ($akreditasi->file_sk && Storage::disk('unggahan')->exists($akreditasi->file_sk)) {
                Storage::disk('unggahan')->delete($akreditasi->file_sk);
            }
            $unggahan = app(UnggahanService::class);
            if ($unggahan->gdriveAktif()) {
                $hasil = $unggahan->simpan($request->file('file_sk'), 'spmi/akreditasi', now()->year);
                $data['file_sk'] = $hasil['driver'] === 'lokal' ? $hasil['path'] : null;
                $data['file_sk_drive_id'] = $hasil['drive_id'];
                $data['file_sk_drive_url'] = $hasil['url'];
            } else {
                $data['file_sk'] = $request->file('file_sk')->store('spmi/akreditasi', 'unggahan');
                $data['file_sk_drive_id'] = null;
                $data['file_sk_drive_url'] = null;
            }
        }

        $akreditasi->update($data);

        return redirect()->route('akreditasi.index')->with('sukses', 'Data akreditasi prodi diperbarui.');
    }

    public function destroy(AkreditasiProdi $akreditasi): RedirectResponse
    {
        $this->authorize('delete', $akreditasi);

        if ($akreditasi->file_sk && Storage::disk('unggahan')->exists($akreditasi->file_sk)) {
            Storage::disk('unggahan')->delete($akreditasi->file_sk);
        }

        $akreditasi->delete();

        return redirect()->route('akreditasi.index')->with('sukses', 'Data akreditasi prodi dihapus.');
    }
}
