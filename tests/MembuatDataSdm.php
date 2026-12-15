<?php

namespace Tests;

use App\Models\Dosen;
use App\Models\Jabatan;
use App\Models\JenisCuti;
use App\Models\Pegawai;
use App\Models\Prodi;
use App\Models\SaldoCuti;
use App\Models\TarifHonor;
use App\Models\UnitKerja;
use App\Models\User;

trait MembuatDataSdm
{
    protected int $urutPegawai = 0;

    protected function buatUnitKerja(?Prodi $prodi = null, array $data = []): UnitKerja
    {
        $this->urutPegawai++;

        return UnitKerja::create(array_merge([
            'kode' => 'UNIT'.$this->urutPegawai,
            'nama' => 'Unit '.$this->urutPegawai,
            'jenis' => $prodi ? 'prodi' : 'bagian',
            'prodi_id' => $prodi?->id,
            'fakultas_id' => $prodi?->fakultas_id,
        ], $data));
    }

    protected function buatJabatan(string $nama = 'Dosen Tetap'): Jabatan
    {
        return Jabatan::firstOrCreate(['nama' => $nama], ['keterangan' => 'Jabatan uji']);
    }

    protected function buatPegawai(?Prodi $prodi = null, array $data = []): Pegawai
    {
        $this->urutPegawai++;

        return Pegawai::create(array_merge([
            'nip' => '19850101201001'.str_pad((string) $this->urutPegawai, 4, '0', STR_PAD_LEFT),
            'nama' => 'Pegawai '.$this->urutPegawai,
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1985-01-01',
            'alamat' => 'Jl. Uji No. 1',
            'telepon' => '081200000000',
            'email' => 'pegawai'.$this->urutPegawai.'@kampus.test',
            'status_kepegawaian' => 'tetap',
            'tanggal_masuk' => '2015-01-01',
            'unit_kerja_id' => $this->buatUnitKerja($prodi)->id,
            'jabatan_id' => $this->buatJabatan()->id,
            'prodi_id' => $prodi?->id,
        ], $data));
    }

    /**
     * @return array{dosen: Dosen, pegawai: Pegawai, user: User}
     */
    protected function buatDosenPegawai(Prodi $prodi, array $data = []): array
    {
        $this->urutPegawai++;
        $user = $this->pengguna('dosen');

        $dosen = Dosen::create([
            'nidn' => '0501'.str_pad((string) $this->urutPegawai, 6, '0', STR_PAD_LEFT),
            'nama' => 'Dosen '.$this->urutPegawai,
            'prodi_id' => $prodi->id,
            'jabatan_akademik' => 'Lektor',
            'pendidikan_terakhir' => 'S2',
            'status' => 'aktif',
            'user_id' => $user->id,
        ]);

        $pegawai = $this->buatPegawai($prodi, array_merge([
            'nama' => $dosen->nama,
            'user_id' => $user->id,
        ], $data));

        $dosen->update(['pegawai_id' => $pegawai->id]);

        return ['dosen' => $dosen, 'pegawai' => $pegawai, 'user' => $user];
    }

    protected function buatJenisCuti(string $kode = 'TAHUNAN', array $data = []): JenisCuti
    {
        return JenisCuti::create(array_merge([
            'kode' => $kode,
            'nama' => 'Cuti '.$kode,
            'butuh_saldo' => true,
        ], $data));
    }

    protected function buatSaldo(Pegawai $pegawai, int $saldoAwal = 12, ?int $tahun = null): SaldoCuti
    {
        return SaldoCuti::create([
            'pegawai_id' => $pegawai->id,
            'tahun' => $tahun ?? now()->year,
            'saldo_awal' => $saldoAwal,
            'terpakai' => 0,
        ]);
    }

    protected function buatTarifHonor(string $dasar = 'per_jam', float $nominal = 100000): TarifHonor
    {
        TarifHonor::where('is_aktif', true)->update(['is_aktif' => false]);

        return TarifHonor::create([
            'dasar' => $dasar,
            'nominal' => $nominal,
            'is_aktif' => true,
        ]);
    }
}
