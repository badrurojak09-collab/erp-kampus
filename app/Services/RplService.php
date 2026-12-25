<?php

namespace App\Services;

use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\RplMataKuliah;
use App\Models\RplPengajuan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RplService
{
    public function __construct(
        private readonly PenilaianService $penilaian,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function ajukan(Mahasiswa $mahasiswa, array $data): RplPengajuan
    {
        $aktif = RplPengajuan::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->whereIn('status', ['diajukan', 'verifikasi', 'dinilai'])
            ->exists();

        if ($aktif) {
            throw ValidationException::withMessages(['rpl' => 'Masih ada pengajuan RPL yang sedang diproses.']);
        }

        $pengajuan = RplPengajuan::create([
            'mahasiswa_id' => $mahasiswa->id,
            'tanggal_pengajuan' => $data['tanggal_pengajuan'] ?? now()->toDateString(),
            'status' => 'diajukan',
            'catatan' => isset($data['catatan']) ? trim((string) $data['catatan']) : null,
            'token_verifikasi' => $this->tokenUnik(),
        ]);

        $mataKuliahProdi = MataKuliah::query()
            ->where('prodi_id', $mahasiswa->prodi_id)
            ->pluck('id')
            ->all();

        foreach ((array) ($data['items'] ?? []) as $item) {
            $mataKuliahId = (int) ($item['mata_kuliah_id'] ?? 0);

            if (! in_array($mataKuliahId, array_map('intval', $mataKuliahProdi), true)) {
                throw ValidationException::withMessages(['items' => 'Mata kuliah yang diajukan harus dari program studi mahasiswa.']);
            }

            $mataKuliah = MataKuliah::findOrFail($mataKuliahId);
            $file = $item['file_bukti'] ?? null;
            $path = null;
            if ($file instanceof UploadedFile) {
                $unggahan = app(UnggahanService::class);
                if ($unggahan->gdriveAktif()) {
                    $hasil = $unggahan->simpan($file, 'rpl', now()->year);
                    $path = $hasil['driver'] === 'lokal' ? $hasil['path'] : null;
                } else {
                    $path = $file->store('rpl', 'unggahan');
                }
            }

            $pengajuan->mataKuliah()->create([
                'mata_kuliah_id' => $mataKuliah->id,
                'sks' => (int) ($item['sks'] ?? $mataKuliah->sks),
                'dasar_usulan' => isset($item['dasar_usulan']) ? trim((string) $item['dasar_usulan']) : null,
                'file_bukti' => $path,
            ]);
        }

        return $pengajuan->load('mataKuliah');
    }

    public function tetapkanAsesor(RplPengajuan $pengajuan, int $asesorId): RplPengajuan
    {
        if (! in_array($pengajuan->status, ['diajukan', 'verifikasi'], true)) {
            throw ValidationException::withMessages(['rpl' => 'Asesor hanya dapat ditetapkan sebelum pengajuan dinilai.']);
        }

        $pengajuan->mataKuliah()->update(['asesor_id' => $asesorId]);
        $pengajuan->update(['status' => 'verifikasi']);

        return $pengajuan->fresh(['mataKuliah']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function nilaiItem(RplMataKuliah $item, array $data): RplMataKuliah
    {
        $pengajuan = $item->pengajuan;

        if ($pengajuan === null || ! in_array($pengajuan->status, ['verifikasi', 'dinilai'], true)) {
            throw ValidationException::withMessages(['rpl' => 'Pengajuan ini tidak dapat dinilai pada status '.($pengajuan?->label_status ?? '-').'.']);
        }

        $nilai = (float) $data['nilai_angka'];

        $item->update([
            'nilai_angka' => $nilai,
            'nilai_huruf' => $this->penilaian->hurufMutu($nilai)?->huruf,
            'rekomendasi' => $data['rekomendasi'],
            'catatan' => isset($data['catatan']) ? trim((string) $data['catatan']) : $item->catatan,
        ]);

        $semuaDinilai = $pengajuan->mataKuliah()->whereNull('rekomendasi')->doesntExist();

        if ($semuaDinilai && $pengajuan->status === 'verifikasi') {
            $pengajuan->update(['status' => 'dinilai']);
        }

        return $item->fresh();
    }

    public function setujui(RplPengajuan $pengajuan, User $admin): RplPengajuan
    {
        if (! in_array($pengajuan->status, ['verifikasi', 'dinilai'], true)) {
            throw ValidationException::withMessages(['rpl' => 'Hanya pengajuan berstatus dinilai yang dapat disetujui.']);
        }

        if ($pengajuan->mataKuliah()->whereNull('rekomendasi')->exists()) {
            throw ValidationException::withMessages(['rpl' => 'Semua mata kuliah harus dinilai asesor sebelum pengajuan disetujui.']);
        }

        if (! $pengajuan->mataKuliah()->where('rekomendasi', 'lulus')->exists()) {
            throw ValidationException::withMessages(['rpl' => 'Tidak ada mata kuliah yang direkomendasikan lulus.']);
        }

        $pengajuan->update([
            'status' => 'disetujui',
            'diproses_oleh_id' => $admin->id,
            'token_verifikasi' => $pengajuan->token_verifikasi ?? $this->tokenUnik(),
        ]);

        return $pengajuan->fresh(['mataKuliah']);
    }

    public function tolak(RplPengajuan $pengajuan, User $admin, string $catatan): RplPengajuan
    {
        if (in_array($pengajuan->status, ['disetujui', 'ditolak'], true)) {
            throw ValidationException::withMessages(['rpl' => 'Pengajuan ini sudah diputuskan.']);
        }

        $pengajuan->update([
            'status' => 'ditolak',
            'diproses_oleh_id' => $admin->id,
            'catatan' => trim($catatan),
        ]);

        return $pengajuan->fresh();
    }

    public function tokenUnik(): string
    {
        do {
            $token = Str::random(48);
        } while (RplPengajuan::where('token_verifikasi', $token)->exists());

        return $token;
    }

    /**
     * @param  array{prodi_id:int|null, status:string|null}  $filter
     * @return array<int, array<string, mixed>>
     */
    public function barisLaporan(array $filter): array
    {
        $daftar = RplPengajuan::query()
            ->with(['mahasiswa.prodi', 'diprosesOleh', 'mataKuliah.mataKuliah', 'mataKuliah.asesor'])
            ->when($filter['prodi_id'] !== null, fn ($query) => $query->whereHas(
                'mahasiswa',
                fn ($sub) => $sub->where('prodi_id', $filter['prodi_id']),
            ))
            ->when($filter['status'] !== null, fn ($query) => $query->where('status', $filter['status']))
            ->orderByDesc('id')
            ->get();

        $baris = [];

        foreach ($daftar as $pengajuan) {
            foreach ($pengajuan->mataKuliah as $item) {
                $baris[] = [
                    'nim' => $pengajuan->mahasiswa?->nim ?? '-',
                    'nama' => $pengajuan->mahasiswa?->nama ?? '-',
                    'prodi' => $pengajuan->mahasiswa?->prodi?->nama ?? '-',
                    'tanggal' => $pengajuan->tanggal_pengajuan?->format('d/m/Y') ?? '-',
                    'status' => $pengajuan->label_status,
                    'mata_kuliah' => $item->mataKuliah ? $item->mataKuliah->kode.' - '.$item->mataKuliah->nama : '-',
                    'sks' => $item->sks,
                    'nilai_angka' => $item->nilai_angka !== null ? (float) $item->nilai_angka : '-',
                    'nilai_huruf' => $item->nilai_huruf ?? '-',
                    'rekomendasi' => $item->label_rekomendasi,
                    'asesor' => $item->asesor?->nama ?? '-',
                    'dasar_usulan' => $item->dasar_usulan ?? '-',
                ];
            }
        }

        return $baris;
    }
}
