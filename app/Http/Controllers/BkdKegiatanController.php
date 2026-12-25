<?php

namespace App\Http\Controllers;

use App\Http\Requests\BkdKegiatanRequest;
use App\Models\BkdKegiatan;
use App\Models\Dosen;
use App\Models\TahunAkademik;
use App\Models\User;
use App\Services\LaporanPengajarService;
use App\Services\UnggahanService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class BkdKegiatanController extends Controller
{
    public function index(Request $request): View
    {
        $pengguna = $request->user();
        $this->pastikanBoleh($pengguna);

        $filter = [
            'tahun_akademik_id' => $request->filled('tahun_akademik_id') ? $request->integer('tahun_akademik_id') : null,
            'dosen_id' => $request->filled('dosen_id') ? $request->integer('dosen_id') : null,
            'jenis' => $request->filled('jenis') ? (string) $request->query('jenis') : '',
            'cari' => trim((string) $request->query('cari', '')),
        ];

        $dosenIds = $this->lingkupDosen($pengguna)->pluck('id');

        $daftar = BkdKegiatan::query()
            ->with(['dosen.prodi', 'tahunAkademik'])
            ->whereIn('dosen_id', $dosenIds)
            ->when($filter['tahun_akademik_id'] !== null, fn (Builder $query) => $query->where('tahun_akademik_id', $filter['tahun_akademik_id']))
            ->when($filter['dosen_id'] !== null, fn (Builder $query) => $query->where('dosen_id', $filter['dosen_id']))
            ->when($filter['jenis'] !== '', fn (Builder $query) => $query->where('jenis', $filter['jenis']))
            ->when($filter['cari'] !== '', fn (Builder $query) => $query->where(function (Builder $sub) use ($filter): void {
                $kata = '%'.$filter['cari'].'%';
                $sub->where('judul', 'like', $kata)
                    ->orWhere('peran', 'like', $kata)
                    ->orWhere('keterangan', 'like', $kata);
            }))
            ->orderByDesc('tahun_akademik_id')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('bkd.kegiatan.index', [
            'daftar' => $daftar,
            'filter' => $filter,
            'tahunAkademik' => TahunAkademik::query()->orderByDesc('tahun')->orderByDesc('semester')->orderByDesc('id')->get(),
            'daftarDosen' => $this->lingkupDosen($pengguna)->get(),
            'daftarJenis' => BkdKegiatan::JENIS,
            'bolehPilihDosen' => ! $this->hanyaDosen($pengguna),
        ]);
    }

    public function create(Request $request): View
    {
        $pengguna = $request->user();
        $this->pastikanBoleh($pengguna);

        $hanyaDosen = $this->hanyaDosen($pengguna);
        $dosenSendiri = $hanyaDosen ? $pengguna->dosen : null;
        abort_if($hanyaDosen && $dosenSendiri === null, 403, 'Akun ini belum terhubung ke data dosen.');

        return view('bkd.kegiatan.form', [
            'kegiatan' => new BkdKegiatan,
            'mode' => 'tambah',
            'daftarDosen' => $this->lingkupDosen($pengguna)->get(),
            'tahunAkademik' => $this->daftarTahunAkademik(),
            'daftarJenis' => BkdKegiatan::JENIS,
            'hanyaDosen' => $hanyaDosen,
            'dosenTerpilih' => old('dosen_id', $dosenSendiri?->id ?? ''),
            'tahunTerpilih' => old('tahun_akademik_id', app(LaporanPengajarService::class)->tahunAkademikAktifId() ?? ''),
        ]);
    }

    public function store(BkdKegiatanRequest $request): RedirectResponse
    {
        $pengguna = $request->user();
        $this->pastikanBoleh($pengguna);

        $data = $request->validated();
        $dosen = $this->tentukanDosen($pengguna, $data['dosen_id'] ?? null);
        $data['dosen_id'] = $dosen->id;

        if ($request->hasFile('file_bukti')) {
            $unggahan = app(UnggahanService::class);
            if ($unggahan->gdriveAktif()) {
                $hasil = $unggahan->simpan($request->file('file_bukti'), 'bkd', now()->year);
                $data['file_bukti'] = $hasil['driver'] === 'lokal' ? $hasil['path'] : null;
                $data['file_bukti_drive_id'] = $hasil['drive_id'];
                $data['file_bukti_penyimpanan'] = $hasil['driver'];
            } else {
                $data['file_bukti'] = $request->file('file_bukti')->store('bkd', 'unggahan');
                $data['file_bukti_drive_id'] = null;
                $data['file_bukti_penyimpanan'] = 'lokal';
            }
        }

        BkdKegiatan::create($data);

        return redirect()
            ->route('bkd-kegiatan.index', ['dosen_id' => $dosen->id])
            ->with('sukses', 'Kegiatan BKD berhasil ditambahkan.');
    }

    public function edit(Request $request, BkdKegiatan $kegiatan): View
    {
        $pengguna = $request->user();
        $this->pastikanBoleh($pengguna);
        $this->pastikanDosenDalamLingkup($pengguna, (int) $kegiatan->dosen_id);

        $kegiatan->load(['dosen', 'tahunAkademik']);

        return view('bkd.kegiatan.form', [
            'kegiatan' => $kegiatan,
            'mode' => 'ubah',
            'daftarDosen' => $this->lingkupDosen($pengguna)->get(),
            'tahunAkademik' => $this->daftarTahunAkademik(),
            'daftarJenis' => BkdKegiatan::JENIS,
            'hanyaDosen' => $this->hanyaDosen($pengguna),
            'dosenTerpilih' => old('dosen_id', $kegiatan->dosen_id),
            'tahunTerpilih' => old('tahun_akademik_id', $kegiatan->tahun_akademik_id),
        ]);
    }

    public function update(BkdKegiatanRequest $request, BkdKegiatan $kegiatan): RedirectResponse
    {
        $pengguna = $request->user();
        $this->pastikanBoleh($pengguna);
        $this->pastikanDosenDalamLingkup($pengguna, (int) $kegiatan->dosen_id);

        $data = $request->validated();
        $dosen = $this->tentukanDosen($pengguna, $data['dosen_id'] ?? $kegiatan->dosen_id);
        $data['dosen_id'] = $dosen->id;

        if ($request->hasFile('file_bukti')) {
            if ($kegiatan->file_bukti) {
                Storage::disk('unggahan')->delete($kegiatan->file_bukti);
            }
            $unggahan = app(UnggahanService::class);
            if ($unggahan->gdriveAktif()) {
                $hasil = $unggahan->simpan($request->file('file_bukti'), 'bkd', now()->year);
                $data['file_bukti'] = $hasil['driver'] === 'lokal' ? $hasil['path'] : null;
                $data['file_bukti_drive_id'] = $hasil['drive_id'];
                $data['file_bukti_penyimpanan'] = $hasil['driver'];
            } else {
                $data['file_bukti'] = $request->file('file_bukti')->store('bkd', 'unggahan');
                $data['file_bukti_drive_id'] = null;
                $data['file_bukti_penyimpanan'] = 'lokal';
            }
        } else {
            unset($data['file_bukti']);
        }

        $kegiatan->update($data);

        return redirect()
            ->route('bkd-kegiatan.index', ['dosen_id' => $dosen->id])
            ->with('sukses', 'Kegiatan BKD berhasil diperbarui.');
    }

    public function destroy(Request $request, BkdKegiatan $kegiatan): RedirectResponse
    {
        $pengguna = $request->user();
        $this->pastikanBoleh($pengguna);
        $this->pastikanDosenDalamLingkup($pengguna, (int) $kegiatan->dosen_id);

        $dosenId = $kegiatan->dosen_id;
        $kegiatan->delete();

        return redirect()
            ->route('bkd-kegiatan.index', ['dosen_id' => $dosenId])
            ->with('sukses', 'Kegiatan BKD dihapus.');
    }

    private function pastikanBoleh(?User $pengguna): void
    {
        abort_unless(
            $pengguna !== null
            && ($pengguna->isAdminAkademik()
                || $pengguna->isAdminSdm()
                || $pengguna->isOperatorProdi()
                || $pengguna->isDosen()),
            403,
        );
    }

    private function hanyaDosen(User $pengguna): bool
    {
        return $pengguna->isDosen()
            && ! $pengguna->isAdminAkademik()
            && ! $pengguna->isAdminSdm()
            && ! $pengguna->isOperatorProdi();
    }

    private function operatorProdi(User $pengguna): bool
    {
        return $pengguna->isOperatorProdi()
            && ! $pengguna->isAdminAkademik()
            && ! $pengguna->isAdminSdm();
    }

    private function lingkupDosen(User $pengguna): Builder
    {
        $query = Dosen::query()->orderBy('nama');

        if ($this->hanyaDosen($pengguna)) {
            $query->where('id', $pengguna->dosen?->id ?? 0);
        } elseif ($this->operatorProdi($pengguna)) {
            $query->where('prodi_id', $pengguna->prodi_id ?? 0);
        }

        return $query;
    }

    private function tentukanDosen(User $pengguna, mixed $dosenId): Dosen
    {
        if ($this->hanyaDosen($pengguna)) {
            $dosen = $pengguna->dosen;
            abort_if($dosen === null, 403, 'Akun ini belum terhubung ke data dosen.');

            return $dosen;
        }

        $dosen = $this->lingkupDosen($pengguna)->find((int) $dosenId);
        abort_if($dosen === null, 403, 'Anda tidak dapat mengelola kegiatan dosen ini.');

        return $dosen;
    }

    private function pastikanDosenDalamLingkup(User $pengguna, int $dosenId): void
    {
        abort_if($this->lingkupDosen($pengguna)->where('id', $dosenId)->doesntExist(), 403, 'Anda tidak dapat mengelola kegiatan dosen ini.');
    }

    private function daftarTahunAkademik()
    {
        return TahunAkademik::query()
            ->orderByDesc('tahun')
            ->orderByDesc('semester')
            ->orderByDesc('id')
            ->get();
    }
}
