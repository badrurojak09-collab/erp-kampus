<?php

namespace Tests\Feature\Siakad;

use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class KelasJadwalTest extends TestCase
{
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodi;

    private TahunAkademik $tahun;

    private Dosen $dosen;

    private MataKuliah $mataKuliah;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prodi = $this->buatProdi();
        $this->tahun = $this->buatTahunAkademik();
        $this->dosen = $this->buatDosen($this->prodi);
        $this->mataKuliah = $this->buatMataKuliah($this->prodi);
    }

    private function dataKelas(array $ubah = []): array
    {
        return array_merge([
            'mata_kuliah_id' => $this->mataKuliah->id,
            'tahun_akademik_id' => $this->tahun->id,
            'dosen_id' => $this->dosen->id,
            'kode_kelas' => 'A',
            'ruang' => 'Ruang A-101',
            'hari' => 'senin',
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'kapasitas' => 40,
        ], $ubah);
    }

    private function kelasLain(array $ubah = []): Kelas
    {
        $mataKuliah = $this->buatMataKuliah($this->prodi);

        return $this->buatKelas($mataKuliah, $this->tahun, $this->dosen, $ubah);
    }

    public function test_admin_dapat_menambah_kelas(): void
    {
        $this->actingAs($this->pengguna('admin_akademik'))
            ->post(route('kelas.store'), $this->dataKelas())
            ->assertRedirect(route('kelas.index'));

        $this->assertDatabaseHas('kelas', [
            'mata_kuliah_id' => $this->mataKuliah->id,
            'kode_kelas' => 'A',
            'ruang' => 'Ruang A-101',
        ]);

        $this->assertSame(4, Kelas::first()->komponenNilai()->count());
    }

    public function test_jadwal_dosen_yang_bentrok_ditolak(): void
    {
        $this->kelasLain([
            'kode_kelas' => 'B',
            'ruang' => 'Ruang B-201',
            'hari' => 'senin',
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
        ]);

        $this->actingAs($this->pengguna('admin_akademik'))
            ->post(route('kelas.store'), $this->dataKelas())
            ->assertSessionHasErrors('jam_mulai');

        $this->assertSame(1, Kelas::count());
    }

    public function test_jadwal_ruang_yang_bentrok_ditolak(): void
    {
        $dosenLain = $this->buatDosen($this->prodi, '0509000002');

        $this->buatKelas($this->buatMataKuliah($this->prodi), $this->tahun, $dosenLain, [
            'kode_kelas' => 'B',
            'ruang' => 'Ruang A-101',
            'hari' => 'senin',
            'jam_mulai' => '09:30',
            'jam_selesai' => '11:00',
        ]);

        $this->actingAs($this->pengguna('admin_akademik'))
            ->post(route('kelas.store'), $this->dataKelas())
            ->assertSessionHasErrors('jam_mulai');

        $this->assertSame(1, Kelas::count());
    }

    public function test_jadwal_beda_hari_tidak_bentrok(): void
    {
        $dosenLain = $this->buatDosen($this->prodi, '0509000002');

        $this->buatKelas($this->buatMataKuliah($this->prodi), $this->tahun, $dosenLain, [
            'kode_kelas' => 'B',
            'ruang' => 'Ruang A-101',
            'hari' => 'selasa',
        ]);

        $this->actingAs($this->pengguna('admin_akademik'))
            ->post(route('kelas.store'), $this->dataKelas())
            ->assertRedirect(route('kelas.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Kelas::count());
    }

    public function test_operator_prodi_lain_tidak_dapat_membuat_kelas(): void
    {
        $operator = $this->pengguna('operator_prodi');
        $operator->update(['prodi_id' => $this->buatProdi('SI')->id]);

        $this->actingAs($operator)
            ->post(route('kelas.store'), $this->dataKelas())
            ->assertSessionHasErrors('mata_kuliah_id');

        $this->assertSame(0, Kelas::count());
    }

    public function test_dosen_tidak_dapat_membuat_kelas(): void
    {
        $this->actingAs($this->pengguna('dosen'))
            ->get(route('kelas.create'))
            ->assertForbidden();
    }
}
