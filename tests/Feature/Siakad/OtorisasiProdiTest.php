<?php

namespace Tests\Feature\Siakad;

use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Krs;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class OtorisasiProdiTest extends TestCase
{
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodiTi;

    private Prodi $prodiSi;

    private Kelas $kelasTi;

    private Kelas $kelasSi;

    private User $operator;

    private TahunAkademik $tahun;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tahun = $this->buatTahunAkademik();
        $this->prodiTi = $this->buatProdi('TI');
        $this->prodiSi = $this->buatProdi('SI');

        $dosenTi = $this->buatDosen($this->prodiTi, '0512038501');
        $dosenSi = $this->buatDosen($this->prodiSi, '0509000002');

        $this->kelasTi = $this->buatKelas($this->buatMataKuliah($this->prodiTi), $this->tahun, $dosenTi);
        $this->kelasSi = $this->buatKelas($this->buatMataKuliah($this->prodiSi), $this->tahun, $dosenSi);

        $this->operator = $this->pengguna('operator_prodi');
        $this->operator->update(['prodi_id' => $this->prodiTi->id]);
    }

    public function test_operator_dapat_mengelola_absensi_dan_nilai_prodi_sendiri(): void
    {
        $this->actingAs($this->operator)
            ->get(route('absensi.edit', ['kelas' => $this->kelasTi, 'pertemuan' => 1]))
            ->assertOk();

        $this->actingAs($this->operator)
            ->get(route('nilai.edit', $this->kelasTi))
            ->assertOk();
    }

    public function test_operator_tidak_dapat_mengakses_kelas_prodi_lain(): void
    {
        $this->actingAs($this->operator)
            ->get(route('absensi.edit', ['kelas' => $this->kelasSi, 'pertemuan' => 1]))
            ->assertForbidden();

        $this->actingAs($this->operator)
            ->get(route('nilai.edit', $this->kelasSi))
            ->assertForbidden();

        $this->actingAs($this->operator)
            ->get(route('kelas.show', $this->kelasSi))
            ->assertForbidden();
    }

    public function test_operator_hanya_melihat_krs_prodi_sendiri(): void
    {
        $mahasiswaTi = $this->buatMahasiswa($this->prodiTi, ['nim' => '2023TI001', 'nama' => 'Mahasiswa TI']);
        $mahasiswaSi = $this->buatMahasiswa($this->prodiSi, ['nim' => '2023SI001', 'nama' => 'Mahasiswa SI']);

        $this->krsDisetujui($mahasiswaTi, $this->tahun, [$this->kelasTi]);
        $this->krsDisetujui($mahasiswaSi, $this->tahun, [$this->kelasSi]);

        $this->actingAs($this->operator)
            ->get(route('pemantauan-krs.index'))
            ->assertOk()
            ->assertSee('Mahasiswa TI')
            ->assertDontSee('Mahasiswa SI');
    }

    public function test_operator_tidak_dapat_menyetujui_krs(): void
    {
        $mahasiswa = $this->buatMahasiswa($this->prodiTi);
        $krs = Krs::create([
            'mahasiswa_id' => $mahasiswa->id,
            'tahun_akademik_id' => $this->tahun->id,
            'status' => 'diajukan',
            'diajukan_at' => now(),
        ]);

        $this->actingAs($this->operator)
            ->post(route('persetujuan-krs.setujui', $krs))
            ->assertForbidden();
    }

    public function test_dosen_tidak_dapat_mengakses_kelas_yang_tidak_diampu(): void
    {
        $dosenSi = Dosen::where('nidn', '0509000002')->firstOrFail();
        $akunDosenSi = $this->akunUntukDosen($dosenSi);

        $this->actingAs($akunDosenSi)
            ->get(route('nilai.edit', $this->kelasTi))
            ->assertForbidden();

        $this->actingAs($akunDosenSi)
            ->get(route('kelas.index'))
            ->assertOk()
            ->assertDontSee($this->kelasTi->mataKuliah->nama);
    }
}
