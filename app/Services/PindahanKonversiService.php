<?php

namespace App\Services;

use App\Models\MahasiswaPindahan;
use App\Models\MataKuliah;
use App\Models\PindahanKonversi;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PindahanKonversiService
{
    /**
     * @var array<int, string>
     */
    private const KOLOM_ISI = [
        'mata_kuliah_asal',
        'kode_mk_asal',
        'sks_asal',
        'nilai_asal',
        'nilai_angka_asal',
        'mata_kuliah_id',
        'sks_diakui',
        'nilai_huruf',
        'nilai_angka',
        'keterangan',
    ];

    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function tambah(MahasiswaPindahan $pindahan, array $data, User $aktor): PindahanKonversi
    {
        return DB::transaction(function () use ($pindahan, $data): PindahanKonversi {
            /** @var MahasiswaPindahan $pindahan */
            $pindahan = MahasiswaPindahan::query()->lockForUpdate()->findOrFail($pindahan->id);
            $this->pastikanBisaDikelola($pindahan);

            $isi = $this->siapkanData($pindahan, $data);

            $konversi = PindahanKonversi::create(array_merge($isi, [
                'mahasiswa_pindahan_id' => $pindahan->id,
                'status' => 'draft',
            ]));

            $this->audit->catat(
                'pindahan.konversi_dibuat',
                PindahanKonversi::class,
                $konversi->id,
                null,
                $this->ringkas($konversi),
            );

            return $konversi->fresh(['mataKuliah', 'pemutus']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function ubah(PindahanKonversi $konversi, array $data, User $aktor): PindahanKonversi
    {
        return DB::transaction(function () use ($konversi, $data): PindahanKonversi {
            /** @var PindahanKonversi $konversi */
            $konversi = PindahanKonversi::query()->lockForUpdate()->findOrFail($konversi->id);
            $pindahan = MahasiswaPindahan::query()->lockForUpdate()->findOrFail($konversi->mahasiswa_pindahan_id);
            $this->pastikanBisaDikelola($pindahan);

            $lama = $this->ringkas($konversi);
            $konversi->update(array_merge($this->siapkanData($pindahan, $data), [
                'status' => 'draft',
                'catatan_penolakan' => null,
                'diputuskan_oleh' => null,
                'diputuskan_at' => null,
            ]));

            $this->audit->catat(
                'pindahan.konversi_diubah',
                PindahanKonversi::class,
                $konversi->id,
                $lama,
                $this->ringkas($konversi->fresh()),
            );

            return $konversi->fresh(['mataKuliah', 'pemutus']);
        });
    }

    public function hapus(PindahanKonversi $konversi, User $aktor): void
    {
        DB::transaction(function () use ($konversi): void {
            /** @var PindahanKonversi $konversi */
            $konversi = PindahanKonversi::query()->lockForUpdate()->findOrFail($konversi->id);
            $pindahan = MahasiswaPindahan::query()->lockForUpdate()->findOrFail($konversi->mahasiswa_pindahan_id);
            $this->pastikanBisaDikelola($pindahan);

            $lama = $this->ringkas($konversi);
            $id = $konversi->id;
            $konversi->delete();

            $this->audit->catat('pindahan.konversi_dihapus', PindahanKonversi::class, $id, $lama, null);
        });
    }

    public function setujui(PindahanKonversi $konversi, User $aktor): PindahanKonversi
    {
        return DB::transaction(function () use ($konversi, $aktor): PindahanKonversi {
            /** @var PindahanKonversi $konversi */
            $konversi = PindahanKonversi::query()->lockForUpdate()->findOrFail($konversi->id);
            $pindahan = MahasiswaPindahan::query()->lockForUpdate()->findOrFail($konversi->mahasiswa_pindahan_id);
            $this->pastikanBisaDikelola($pindahan);

            if ($konversi->status === 'disetujui') {
                throw ValidationException::withMessages([
                    'status' => 'Baris konversi ini sudah disetujui.',
                ]);
            }

            $mataKuliah = $konversi->mata_kuliah_id !== null
                ? MataKuliah::query()->find($konversi->mata_kuliah_id)
                : null;

            if ($mataKuliah === null || (int) $mataKuliah->prodi_id !== (int) $pindahan->prodi_id) {
                throw ValidationException::withMessages([
                    'konversi' => 'Mata kuliah tujuan belum dipetakan atau tidak berasal dari prodi tujuan.',
                ]);
            }

            $lama = $this->ringkas($konversi);

            $konversi->update([
                'status' => 'disetujui',
                'catatan_penolakan' => null,
                'diputuskan_oleh' => $aktor->id,
                'diputuskan_at' => now(),
            ]);

            $this->audit->catat(
                'pindahan.konversi_setuju',
                PindahanKonversi::class,
                $konversi->id,
                $lama,
                $this->ringkas($konversi->fresh()),
            );

            return $konversi->fresh(['mataKuliah', 'pemutus']);
        });
    }

    public function tolak(PindahanKonversi $konversi, User $aktor, string $catatan): PindahanKonversi
    {
        return DB::transaction(function () use ($konversi, $aktor, $catatan): PindahanKonversi {
            /** @var PindahanKonversi $konversi */
            $konversi = PindahanKonversi::query()->lockForUpdate()->findOrFail($konversi->id);
            $pindahan = MahasiswaPindahan::query()->lockForUpdate()->findOrFail($konversi->mahasiswa_pindahan_id);
            $this->pastikanBisaDikelola($pindahan);

            $catatan = trim($catatan);

            if ($catatan === '') {
                throw ValidationException::withMessages([
                    'catatan_penolakan' => 'Catatan penolakan wajib diisi.',
                ]);
            }

            if ($konversi->status === 'ditolak') {
                throw ValidationException::withMessages([
                    'status' => 'Baris konversi ini sudah ditolak.',
                ]);
            }

            $lama = $this->ringkas($konversi);

            $konversi->update([
                'status' => 'ditolak',
                'catatan_penolakan' => $catatan,
                'diputuskan_oleh' => $aktor->id,
                'diputuskan_at' => now(),
            ]);

            $this->audit->catat(
                'pindahan.konversi_tolak',
                PindahanKonversi::class,
                $konversi->id,
                $lama,
                $this->ringkas($konversi->fresh()),
            );

            return $konversi->fresh(['mataKuliah', 'pemutus']);
        });
    }

    public function totalSksDisetujui(MahasiswaPindahan $pindahan): int
    {
        return (int) PindahanKonversi::query()
            ->where('mahasiswa_pindahan_id', $pindahan->id)
            ->where('status', 'disetujui')
            ->sum('sks_diakui');
    }

    private function pastikanBisaDikelola(MahasiswaPindahan $pindahan): void
    {
        if (! $pindahan->bisaDikelolaKonversi()) {
            throw ValidationException::withMessages([
                'status' => 'Konversi mata kuliah terkunci karena pengajuan sudah disetujui atau ditolak.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function siapkanData(MahasiswaPindahan $pindahan, array $data): array
    {
        $isi = Arr::only($data, self::KOLOM_ISI);
        $sksAsal = (int) ($isi['sks_asal'] ?? 0);
        $mataKuliah = null;

        if (! empty($isi['mata_kuliah_id'])) {
            $mataKuliah = MataKuliah::query()->find($isi['mata_kuliah_id']);

            if ($mataKuliah === null || (int) $mataKuliah->prodi_id !== (int) $pindahan->prodi_id) {
                throw ValidationException::withMessages([
                    'mata_kuliah_id' => 'Mata kuliah tujuan harus berasal dari program studi tujuan pengajuan.',
                ]);
            }
        } else {
            $isi['mata_kuliah_id'] = null;
        }

        if (! array_key_exists('sks_diakui', $isi) || $isi['sks_diakui'] === null || $isi['sks_diakui'] === '') {
            $isi['sks_diakui'] = $mataKuliah !== null ? min((int) $mataKuliah->sks, $sksAsal) : 0;
        }

        $isi['sks_diakui'] = (int) $isi['sks_diakui'];

        if ($isi['sks_diakui'] < 0 || $isi['sks_diakui'] > $sksAsal) {
            throw ValidationException::withMessages([
                'sks_diakui' => 'SKS diakui harus berada di antara 0 dan SKS asal.',
            ]);
        }

        return $isi;
    }

    /**
     * @return array<string, mixed>
     */
    private function ringkas(PindahanKonversi $konversi): array
    {
        return [
            'mahasiswa_pindahan_id' => $konversi->mahasiswa_pindahan_id,
            'mata_kuliah_asal' => $konversi->mata_kuliah_asal,
            'kode_mk_asal' => $konversi->kode_mk_asal,
            'sks_asal' => $konversi->sks_asal,
            'mata_kuliah_id' => $konversi->mata_kuliah_id,
            'sks_diakui' => $konversi->sks_diakui,
            'nilai_huruf' => $konversi->nilai_huruf,
            'nilai_angka' => $konversi->nilai_angka,
            'status' => $konversi->status,
            'catatan_penolakan' => $konversi->catatan_penolakan,
        ];
    }
}
