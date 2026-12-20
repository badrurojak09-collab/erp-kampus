<?php

namespace Tests;

use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Kelas;
use App\Models\Krs;
use App\Models\KrsItem;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Nilai;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use App\Models\User;

trait MembuatDataSiakad
{
    protected int $urutMahasiswa = 0;

    protected int $urutMataKuliah = 0;

    protected function buatFakultas(string $kode = 'FT'): Fakultas
    {
        return Fakultas::firstOrCreate(['kode' => $kode], ['nama' => 'Fakultas '.$kode]);
    }

    protected function buatProdi(string $kode = 'TI', ?Fakultas $fakultas = null): Prodi
    {
        return Prodi::create([
            'fakultas_id' => ($fakultas ?? $this->buatFakultas())->id,
            'kode_prodi' => $kode,
            'nama' => 'Program Studi '.$kode,
            'jenjang' => 'S1',
        ]);
    }

    protected function buatDosen(Prodi $prodi, string $nidn = '0512038501'): Dosen
    {
        return Dosen::create([
            'nidn' => $nidn,
            'nama' => 'Dosen '.$nidn,
            'prodi_id' => $prodi->id,
            'jabatan_akademik' => 'Lektor',
            'pendidikan_terakhir' => 'S2',
            'status' => 'aktif',
        ]);
    }

    protected function buatMahasiswa(Prodi $prodi, array $data = []): Mahasiswa
    {
        $this->urutMahasiswa++;

        return Mahasiswa::create(array_merge([
            'nim' => '2023'.str_pad((string) $this->urutMahasiswa, 3, '0', STR_PAD_LEFT),
            'nama' => 'Mahasiswa '.$this->urutMahasiswa,
            'prodi_id' => $prodi->id,
            'angkatan' => 2023,
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2005-01-01',
            'status' => 'aktif',
        ], $data));
    }

    protected function buatTahunAkademik(bool $aktif = true): TahunAkademik
    {
        return TahunAkademik::create([
            'tahun' => $aktif ? '2026/2027' : '2025/2026',
            'semester' => $aktif ? 'ganjil' : 'genap',
            'is_aktif' => $aktif,
        ]);
    }

    protected function buatMataKuliah(Prodi $prodi, array $data = []): MataKuliah
    {
        $this->urutMataKuliah++;

        return MataKuliah::create(array_merge([
            'kode' => 'MK'.$this->urutMataKuliah,
            'nama' => 'Mata Kuliah '.$this->urutMataKuliah,
            'sks' => 3,
            'semester' => 1,
            'prodi_id' => $prodi->id,
            'jenis' => 'wajib',
        ], $data));
    }

    protected function buatKelas(MataKuliah $mataKuliah, TahunAkademik $tahunAkademik, Dosen $dosen, array $data = []): Kelas
    {
        return Kelas::create(array_merge([
            'mata_kuliah_id' => $mataKuliah->id,
            'tahun_akademik_id' => $tahunAkademik->id,
            'dosen_id' => $dosen->id,
            'kode_kelas' => 'A',
            'ruang' => 'Ruang A-101',
            'hari' => 'senin',
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'kapasitas' => 40,
        ], $data));
    }

    protected function akunUntukMahasiswa(Mahasiswa $mahasiswa): User
    {
        $user = $this->pengguna('mahasiswa');
        $mahasiswa->update(['user_id' => $user->id]);

        return $user;
    }

    protected function akunUntukDosen(Dosen $dosen): User
    {
        $user = $this->pengguna('dosen');
        $dosen->update(['user_id' => $user->id]);

        return $user;
    }

    protected function krsDisetujui(Mahasiswa $mahasiswa, TahunAkademik $tahunAkademik, array $kelas): Krs
    {
        $krs = Krs::create([
            'mahasiswa_id' => $mahasiswa->id,
            'tahun_akademik_id' => $tahunAkademik->id,
            'status' => 'disetujui',
            'disetujui_at' => now(),
        ]);

        foreach ($kelas as $item) {
            KrsItem::create([
                'krs_id' => $krs->id,
                'kelas_id' => $item->id,
                'sks' => $item->mataKuliah->sks,
            ]);
        }

        return $krs;
    }

    protected function isiNilaiSemuaKomponen(Kelas $kelas, Mahasiswa $mahasiswa, float $nilai): void
    {
        foreach ($kelas->komponenNilai as $komponen) {
            Nilai::updateOrCreate(
                ['komponen_nilai_id' => $komponen->id, 'mahasiswa_id' => $mahasiswa->id],
                ['nilai' => $nilai],
            );
        }

        // Nilai dianggap sah setelah kelas disahkan, seperti data lama setelah migrasi.
        $kelas->update(['status_nilai' => 'disahkan', 'nilai_disahkan_at' => now()]);
    }
}
