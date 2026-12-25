<?php

namespace App\Http\Controllers;

use App\Http\Requests\LkdKegiatanRequest;
use App\Models\Dosen;
use App\Models\LkdKegiatan;
use App\Models\TahunAkademik;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\LaporanPengajarService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LkdKegiatanController extends Controller
{
    public function index(Request $request): View
    {
        $pengguna = $request->user();
        $this->pastikanBoleh($pengguna);

        $filter = [
            'tahun_akademik_id' => $request->filled('tahun_akademik_id') ? $request->integer('tahun_akademik_id') : null,
            'dosen_id' => $request->filled('dosen_id') ? $request->integer('dosen_id') : null,
            'jenis' => $request->filled('jenis') ? (string) $request->query('jenis') : '',
            'status' => $request->filled('status') ? (string) $request->query('status') : '',
            'cari' => trim((string) $request->query('cari', '')),
        ];

        $dosenIds = $this->lingkupDosen($pengguna)->pluck('id');

        $daftar = LkdKegiatan::query()
            ->with(['dosen.prodi', 'tahunAkademik', 'verifikator'])
            ->whereIn('dosen_id', $dosenIds)
            ->when($filter['tahun_akademik_id'] !== null, fn (Builder $query) => $query->where('tahun_akademik_id', $filter['tahun_akademik_id']))
            ->when($filter['dosen_id'] !== null, fn (Builder $query) => $query->where('dosen_id', $filter['dosen_id']))
            ->when($filter['jenis'] !== '', fn (Builder $query) => $query->where('jenis', $filter['jenis']))
            ->when($filter['status'] !== '', fn (Builder $query) => $query->where('status_verifikasi', $filter['status']))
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

        return view('bkd.lkd.index', [
            'daftar' => $daftar,
            'filter' => $filter,
            'tahunAkademik' => $this->daftarTahunAkademik(),
            'daftarDosen' => $this->lingkupDosen($pengguna)->get(),
            'daftarJenis' => LkdKegiatan::JENIS,
            'daftarStatus' => LkdKegiatan::STATUS,
            'bolehPilihDosen' => ! $this->hanyaDosen($pengguna),
            'adalahAsesor' => $pengguna->isAdminSdm(),
        ]);
    }

    public function create(Request $request): View
    {
        $pengguna = $request->user();
        $this->pastikanBoleh($pengguna);

        $hanyaDosen = $this->hanyaDosen($pengguna);
        $dosenSendiri = $hanyaDosen ? $pengguna->dosen : null;
        abort_if($hanyaDosen && $dosenSendiri === null, 403, 'Akun ini belum terhubung ke data dosen.');

        return view('bkd.lkd.form', [
            'kegiatan' => new LkdKegiatan,
            'mode' => 'tambah',
            'daftarDosen' => $this->lingkupDosen($pengguna)->get(),
            'tahunAkademik' => $this->daftarTahunAkademik(),
            'daftarJenis' => LkdKegiatan::JENIS,
            'hanyaDosen' => $hanyaDosen,
            'dosenTerpilih' => old('dosen_id', $dosenSendiri?->id ?? ''),
            'tahunTerpilih' => old('tahun_akademik_id', app(LaporanPengajarService::class)->tahunAkademikAktifId() ?? ''),
        ]);
    }

    public function store(LkdKegiatanRequest $request): RedirectResponse
    {
        $pengguna = $request->user();
        $this->pastikanBoleh($pengguna);

        $data = $request->validated();
        $dosen = $this->tentukanDosen($pengguna, $data['dosen_id'] ?? null);
        $data['dosen_id'] = $dosen->id;

        LkdKegiatan::create($data);

        return redirect()
            ->route('bkd.lkd.index', ['dosen_id' => $dosen->id])
            ->with('sukses', 'Kegiatan LKD berhasil ditambahkan.');
    }

    public function edit(Request $request, LkdKegiatan $kegiatan): View
    {
        $pengguna = $request->user();
        $this->pastikanBoleh($pengguna);
        $kegiatan->load(['dosen', 'tahunAkademik', 'verifikator']);
        Gate::authorize('update', $kegiatan);

        return view('bkd.lkd.form', [
            'kegiatan' => $kegiatan,
            'mode' => 'ubah',
            'daftarDosen' => $this->lingkupDosen($pengguna)->get(),
            'tahunAkademik' => $this->daftarTahunAkademik(),
            'daftarJenis' => LkdKegiatan::JENIS,
            'hanyaDosen' => $this->hanyaDosen($pengguna),
            'dosenTerpilih' => old('dosen_id', $kegiatan->dosen_id),
            'tahunTerpilih' => old('tahun_akademik_id', $kegiatan->tahun_akademik_id),
        ]);
    }

    public function update(LkdKegiatanRequest $request, LkdKegiatan $kegiatan): RedirectResponse
    {
        $pengguna = $request->user();
        $this->pastikanBoleh($pengguna);
        Gate::authorize('update', $kegiatan);

        $data = $request->validated();
        $dosen = $this->tentukanDosen($pengguna, $data['dosen_id'] ?? $kegiatan->dosen_id);
        $data['dosen_id'] = $dosen->id;

        $kegiatan->update($data);

        return redirect()
            ->route('bkd.lkd.index', ['dosen_id' => $dosen->id])
            ->with('sukses', 'Kegiatan LKD berhasil diperbarui.');
    }

    public function destroy(Request $request, LkdKegiatan $kegiatan): RedirectResponse
    {
        $pengguna = $request->user();
        $this->pastikanBoleh($pengguna);
        Gate::authorize('delete', $kegiatan);

        $dosenId = $kegiatan->dosen_id;
        $kegiatan->delete();

        return redirect()
            ->route('bkd.lkd.index', ['dosen_id' => $dosenId])
            ->with('sukses', 'Kegiatan LKD dihapus.');
    }

    public function verifikasiIndex(Request $request): View
    {
        $pengguna = $request->user();
        abort_unless($pengguna !== null && $pengguna->isAdminSdm(), 403);

        $filter = [
            'tahun_akademik_id' => $request->filled('tahun_akademik_id') ? $request->integer('tahun_akademik_id') : null,
            'dosen_id' => $request->filled('dosen_id') ? $request->integer('dosen_id') : null,
            'status' => $request->filled('status') ? (string) $request->query('status') : '',
        ];

        $daftar = LkdKegiatan::query()
            ->with(['dosen.prodi', 'tahunAkademik', 'verifikator'])
            ->when($filter['tahun_akademik_id'] !== null, fn (Builder $query) => $query->where('tahun_akademik_id', $filter['tahun_akademik_id']))
            ->when($filter['dosen_id'] !== null, fn (Builder $query) => $query->where('dosen_id', $filter['dosen_id']))
            ->when($filter['status'] !== '', fn (Builder $query) => $query->where('status_verifikasi', $filter['status']))
            ->orderByDesc('tahun_akademik_id')
            ->orderBy('dosen_id')
            ->orderBy('jenis')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('bkd.lkd.verifikasi', [
            'daftar' => $daftar,
            'filter' => $filter,
            'tahunAkademik' => $this->daftarTahunAkademik(),
            'daftarDosen' => Dosen::query()->orderBy('nama')->get(),
            'daftarStatus' => LkdKegiatan::STATUS,
        ]);
    }

    public function verifikasi(Request $request, LkdKegiatan $kegiatan, AuditLogService $audit): RedirectResponse
    {
        abort_unless($request->user()?->isAdminSdm(), 403);
        $this->authorizeVerifikasi($request, $kegiatan, $audit);

        return back()->with('sukses', 'Verifikasi LKD disimpan.');
    }

    public function verifikasiMassal(Request $request, AuditLogService $audit): RedirectResponse
    {
        abort_unless($request->user()?->isAdminSdm(), 403);

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:lkd_kegiatan,id'],
            'status' => ['required', Rule::in(['memenuhi', 'tidak_memenuhi'])],
            'catatan_asesor' => ['nullable', 'string', 'max:2000'],
            'tanggal_verifikasi' => ['nullable', 'date'],
        ]);

        $daftar = LkdKegiatan::query()->whereIn('id', $data['ids'])->get();

        foreach ($daftar as $kegiatan) {
            $this->terapkanVerifikasi($request->user(), $kegiatan, $data, $audit);
        }

        return redirect()
            ->route('bkd.lkd.verifikasi.index', $request->only(['tahun_akademik_id', 'dosen_id', 'status']))
            ->with('sukses', 'Verifikasi massal disimpan untuk '.$daftar->count().' kegiatan LKD.');
    }

    public function bukaVerifikasi(Request $request, LkdKegiatan $kegiatan, AuditLogService $audit): RedirectResponse
    {
        abort_unless($request->user()?->isAdminSdm() || $request->user()?->isAdminAkademik(), 403);

        $lama = [
            'status_verifikasi' => $kegiatan->status_verifikasi,
            'catatan_asesor' => $kegiatan->catatan_asesor,
            'diverifikasi_oleh' => $kegiatan->diverifikasi_oleh,
            'diverifikasi_pada' => $kegiatan->diverifikasi_pada?->format('Y-m-d H:i:s'),
        ];

        $kegiatan->forceFill([
            'status_verifikasi' => 'belum',
            'catatan_asesor' => null,
            'diverifikasi_oleh' => null,
            'diverifikasi_pada' => null,
        ])->save();

        $audit->catat('lkd.buka_verifikasi', LkdKegiatan::class, $kegiatan->id, $lama, [
            'status_verifikasi' => 'belum',
            'catatan_asesor' => null,
            'diverifikasi_oleh' => null,
            'diverifikasi_pada' => null,
        ]);

        return back()->with('sukses', 'Verifikasi LKD dibuka kembali. Dosen dapat mengubah kegiatan ini lagi.');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function authorizeVerifikasi(Request $request, LkdKegiatan $kegiatan, AuditLogService $audit): void
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['memenuhi', 'tidak_memenuhi'])],
            'catatan_asesor' => ['nullable', 'string', 'max:2000'],
            'tanggal_verifikasi' => ['nullable', 'date'],
        ]);

        $this->terapkanVerifikasi($request->user(), $kegiatan, $data, $audit);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function terapkanVerifikasi(User $verifikator, LkdKegiatan $kegiatan, array $data, AuditLogService $audit): void
    {
        $lama = [
            'status_verifikasi' => $kegiatan->status_verifikasi,
            'catatan_asesor' => $kegiatan->catatan_asesor,
            'diverifikasi_oleh' => $kegiatan->diverifikasi_oleh,
            'diverifikasi_pada' => $kegiatan->diverifikasi_pada?->format('Y-m-d H:i:s'),
        ];

        $tanggal = ! empty($data['tanggal_verifikasi'])
            ? Carbon::parse($data['tanggal_verifikasi'])
            : now();

        $kegiatan->forceFill([
            'status_verifikasi' => $data['status'],
            'catatan_asesor' => $data['catatan_asesor'] ?? null,
            'diverifikasi_oleh' => $verifikator->id,
            'diverifikasi_pada' => $tanggal,
        ])->save();

        $audit->catat('lkd.diverifikasi', LkdKegiatan::class, $kegiatan->id, $lama, [
            'status_verifikasi' => $kegiatan->status_verifikasi,
            'catatan_asesor' => $kegiatan->catatan_asesor,
            'diverifikasi_oleh' => $kegiatan->diverifikasi_oleh,
            'diverifikasi_pada' => $kegiatan->diverifikasi_pada?->format('Y-m-d H:i:s'),
        ]);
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

    private function daftarTahunAkademik()
    {
        return TahunAkademik::query()
            ->orderByDesc('tahun')
            ->orderByDesc('semester')
            ->orderByDesc('id')
            ->get();
    }
}
