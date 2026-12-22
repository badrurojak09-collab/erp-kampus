<?php

namespace App\Services;

use App\Models\AnggotaPerpustakaan;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use Illuminate\Support\Facades\DB;

class AnggotaPerpustakaanService
{
    /**
     * Pastikan mahasiswa aktif memiliki keanggotaan perpustakaan.
     * Keanggotaan yang sudah ada tidak diubah atau dihapus.
     */
    public function pastikanUntukMahasiswa(Mahasiswa $mahasiswa): ?AnggotaPerpustakaan
    {
        if ($mahasiswa->status !== 'aktif') {
            return null;
        }

        $anggota = AnggotaPerpustakaan::query()
            ->where('tipe', 'mahasiswa')
            ->where('mahasiswa_id', $mahasiswa->id)
            ->first();

        if ($anggota !== null) {
            return $anggota;
        }

        return DB::transaction(function () use ($mahasiswa) {
            $anggota = AnggotaPerpustakaan::query()
                ->where('tipe', 'mahasiswa')
                ->where('mahasiswa_id', $mahasiswa->id)
                ->lockForUpdate()
                ->first();

            if ($anggota !== null) {
                return $anggota;
            }

            return AnggotaPerpustakaan::create([
                'nomor_anggota' => $this->nomorBerikutnya(),
                'tipe' => 'mahasiswa',
                'mahasiswa_id' => $mahasiswa->id,
                'aktif' => true,
                'status' => 'aktif',
                'tanggal_daftar' => today()->toDateString(),
                'masa_berlaku' => today()->addYears(4)->toDateString(),
            ]);
        });
    }

    /**
     * Pastikan dosen aktif memiliki keanggotaan perpustakaan.
     * Keanggotaan yang sudah ada tidak diubah atau dihapus.
     */
    public function pastikanUntukDosen(Dosen $dosen): ?AnggotaPerpustakaan
    {
        if ($dosen->status !== 'aktif') {
            return null;
        }

        $anggota = AnggotaPerpustakaan::query()
            ->where('tipe', 'dosen')
            ->where('dosen_id', $dosen->id)
            ->first();

        if ($anggota !== null) {
            return $anggota;
        }

        return DB::transaction(function () use ($dosen) {
            $anggota = AnggotaPerpustakaan::query()
                ->where('tipe', 'dosen')
                ->where('dosen_id', $dosen->id)
                ->lockForUpdate()
                ->first();

            if ($anggota !== null) {
                return $anggota;
            }

            return AnggotaPerpustakaan::create([
                'nomor_anggota' => $this->nomorBerikutnya(),
                'tipe' => 'dosen',
                'dosen_id' => $dosen->id,
                'aktif' => true,
                'status' => 'aktif',
                'tanggal_daftar' => today()->toDateString(),
                'masa_berlaku' => today()->addYears(5)->toDateString(),
            ]);
        });
    }

    /**
     * Buat keanggotaan untuk semua mahasiswa aktif lama yang belum menjadi anggota.
     *
     * @return array{total:int, berhasil:int, dilewati:int}
     */
    public function sinkronMahasiswaAktif(): array
    {
        $daftar = Mahasiswa::query()
            ->aktif()
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('anggota_perpustakaan')
                    ->whereColumn('anggota_perpustakaan.mahasiswa_id', 'mahasiswa.id')
                    ->where('anggota_perpustakaan.tipe', 'mahasiswa');
            })
            ->orderBy('id')
            ->get();

        $berhasil = 0;

        foreach ($daftar as $mahasiswa) {
            if ($this->pastikanUntukMahasiswa($mahasiswa) !== null) {
                $berhasil++;
            }
        }

        $total = Mahasiswa::aktif()->count();

        return [
            'total' => $total,
            'berhasil' => $berhasil,
            'dilewati' => $total - $berhasil,
        ];
    }

    /**
     * Buat keanggotaan untuk semua dosen aktif lama yang belum menjadi anggota.
     *
     * @return array{total:int, berhasil:int, dilewati:int}
     */
    public function sinkronDosenAktif(): array
    {
        $daftar = Dosen::query()
            ->aktif()
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('anggota_perpustakaan')
                    ->whereColumn('anggota_perpustakaan.dosen_id', 'dosen.id')
                    ->where('anggota_perpustakaan.tipe', 'dosen');
            })
            ->orderBy('id')
            ->get();

        $berhasil = 0;

        foreach ($daftar as $dosen) {
            if ($this->pastikanUntukDosen($dosen) !== null) {
                $berhasil++;
            }
        }

        $total = Dosen::aktif()->count();

        return [
            'total' => $total,
            'berhasil' => $berhasil,
            'dilewati' => $total - $berhasil,
        ];
    }

    public function nomorBerikutnya(): string
    {
        $urut = (int) AnggotaPerpustakaan::query()->max('id') + 1;

        do {
            $nomor = 'AGT-'.str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
            $urut++;
        } while (AnggotaPerpustakaan::where('nomor_anggota', $nomor)->exists());

        return $nomor;
    }
}
