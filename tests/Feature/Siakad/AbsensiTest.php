<?php

namespace Tests\Feature\Siakad;

use App\Models\Absensi;
use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class AbsensiTest extends TestCase
{
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodi;

    private TahunAkademik $tahun;

    private Dosen $dosen;

    private Mahasiswa $mahasiswa;

    private Kelas $kelas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prodi = $this->buatProdi();
        $this->tahun = $this->buatTahunAkademik();
        $this->dosen = $this->buatDosen($this->prodi);
        $this->mahasiswa = $this->buatMahasiswa($this->prodi);
        $this->kelas = $this->buatKelas($this->buatMataKuliah($this->prodi), $this->tahun, $this->dosen);

        $this->krsDisetujui($this->mahasiswa, $this->tahun, [$this->kelas]);
    }

    public function test_dosen_pengampu_dapat_mengisi_absensi(): void
    {
        $akunDosen = $this->akunUntukDosen($this->dosen);

        $this->actingAs($akunDosen)
            ->put(route('absensi.update', ['kelas' => $this->kelas, 'pertemuan' => 1]), [
                'status' => [$this->mahasiswa->id => 'hadir'],
            ])
            ->assertRedirect(route('absensi.edit', ['kelas' => $this->kelas, 'pertemuan' => 1]));

        $this->assertDatabaseHas('absensi', [
            'kelas_id' => $this->kelas->id,
            'mahasiswa_id' => $this->mahasiswa->id,
            'pertemuan' => 1,
            'status' => 'hadir',
            'dicatat_oleh_id' => $akunDosen->id,
        ]);
    }

    public function test_status_absensi_divalidasi(): void
    {
        $akunDosen = $this->akunUntukDosen($this->dosen);

        $this->actingAs($akunDosen)
            ->put(route('absensi.update', ['kelas' => $this->kelas, 'pertemuan' => 1]), [
                'status' => [$this->mahasiswa->id => 'bolos'],
            ])
            ->assertSessionHasErrors('status.'.$this->mahasiswa->id);
    }

    public function test_dosen_lain_tidak_dapat_mengisi_absensi(): void
    {
        $dosenLain = $this->buatDosen($this->prodi, '0509000002');
        $akunLain = $this->akunUntukDosen($dosenLain);

        $this->actingAs($akunLain)
            ->get(route('absensi.edit', ['kelas' => $this->kelas, 'pertemuan' => 1]))
            ->assertForbidden();
    }

    public function test_mahasiswa_tidak_dapat_mengisi_absensi(): void
    {
        $akunMahasiswa = $this->akunUntukMahasiswa($this->mahasiswa);

        $this->actingAs($akunMahasiswa)
            ->get(route('absensi.edit', ['kelas' => $this->kelas, 'pertemuan' => 1]))
            ->assertForbidden();
    }

    public function test_rekap_kehadiran_tampil_di_detail_kelas(): void
    {
        $akunDosen = $this->akunUntukDosen($this->dosen);

        foreach ([1 => 'hadir', 2 => 'hadir', 3 => 'alfa'] as $pertemuan => $status) {
            $this->actingAs($akunDosen)
                ->put(route('absensi.update', ['kelas' => $this->kelas, 'pertemuan' => $pertemuan]), [
                    'status' => [$this->mahasiswa->id => $status],
                ]);
        }

        $this->assertSame(3, Absensi::count());

        $this->actingAs($akunDosen)
            ->get(route('kelas.show', $this->kelas))
            ->assertOk()
            ->assertSee('67%');
    }
}
