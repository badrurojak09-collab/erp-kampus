<?php

namespace Tests;

use App\Models\Beasiswa;
use App\Models\JenisTagihan;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\Tagihan;
use App\Models\TahunAkademik;
use App\Models\TarifTagihan;
use App\Models\User;

trait MembuatDataKeuangan
{
    protected int $urutTagihan = 0;

    protected function buatJenisTagihan(string $kode = 'SPP', array $data = []): JenisTagihan
    {
        return JenisTagihan::create(array_merge([
            'kode' => $kode,
            'nama' => 'Tagihan '.$kode,
            'kategori' => 'spp',
            'denda_persen' => 0,
            'denda_nominal' => 0,
        ], $data));
    }

    protected function buatTarif(JenisTagihan $jenis, float $nominal, ?Prodi $prodi = null, ?int $angkatan = null, ?Mahasiswa $mahasiswa = null): TarifTagihan
    {
        return TarifTagihan::create([
            'jenis_tagihan_id' => $jenis->id,
            'prodi_id' => $prodi?->id,
            'angkatan' => $angkatan,
            'mahasiswa_id' => $mahasiswa?->id,
            'nominal' => $nominal,
        ]);
    }

    protected function buatTagihan(
        Mahasiswa $mahasiswa,
        TahunAkademik $tahunAkademik,
        JenisTagihan $jenis,
        float $nominal,
        array $data = [],
    ): Tagihan {
        $this->urutTagihan++;

        return Tagihan::create(array_merge([
            'nomor' => 'INV/TEST/'.$jenis->kode.'/'.$this->urutTagihan,
            'mahasiswa_id' => $mahasiswa->id,
            'jenis_tagihan_id' => $jenis->id,
            'tahun_akademik_id' => $tahunAkademik->id,
            'nominal' => $nominal,
            'potongan' => 0,
            'jatuh_tempo' => now()->addDays(20)->toDateString(),
            'status' => 'belum_bayar',
        ], $data));
    }

    protected function buatBeasiswa(TahunAkademik $tahunAkademik, Mahasiswa $mahasiswa, array $data = []): Beasiswa
    {
        $beasiswa = Beasiswa::create(array_merge([
            'nama' => 'Beasiswa Uji',
            'jenis_potongan' => 'persen',
            'nilai' => 50,
            'tahun_akademik_id' => $tahunAkademik->id,
            'is_aktif' => true,
        ], $data));

        $beasiswa->mahasiswa()->sync([$mahasiswa->id]);

        return $beasiswa;
    }

    protected function adminKeuangan(): User
    {
        return $this->pengguna('admin_keuangan');
    }
}
