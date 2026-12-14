<?php

namespace Tests\Feature\Siakad;

use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Mahasiswa;
use App\Models\Nilai;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class NilaiTest extends TestCase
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

    public function test_dosen_dapat_menyimpan_nilai_dan_huruf_mutu_dihitung(): void
    {
        $akunDosen = $this->akunUntukDosen($this->dosen);

        $payload = [];
        foreach ($this->kelas->komponenNilai()->pluck('id') as $komponenId) {
            $payload['nilai'][$komponenId][$this->mahasiswa->id] = 85;
        }

        $this->actingAs($akunDosen)
            ->put(route('nilai.update', $this->kelas), $payload)
            ->assertRedirect(route('nilai.edit', $this->kelas));

        $this->assertSame(4, Nilai::count());

        $this->actingAs($akunDosen)
            ->get(route('nilai.edit', $this->kelas))
            ->assertOk()
            ->assertSee('85')
            ->assertSee('A');
    }

    public function test_total_bobot_komponen_harus_seratus(): void
    {
        $akunDosen = $this->akunUntukDosen($this->dosen);
        $komponen = $this->kelas->komponenNilai()->orderBy('id')->get();

        $bobot = [];
        foreach ($komponen as $index => $item) {
            $bobot[$item->id] = $index === 0 ? 20 : 20;
        }

        $this->actingAs($akunDosen)
            ->put(route('nilai.komponen', $this->kelas), ['bobot' => $bobot])
            ->assertSessionHasErrors('bobot');

        $this->assertSame(30.0, $komponen->first()->fresh()->bobot);
    }

    public function test_mahasiswa_tidak_dapat_membuka_halaman_nilai(): void
    {
        $akunMahasiswa = $this->akunUntukMahasiswa($this->mahasiswa);

        $this->actingAs($akunMahasiswa)
            ->get(route('nilai.edit', $this->kelas))
            ->assertForbidden();

        $this->actingAs($akunMahasiswa)
            ->put(route('nilai.update', $this->kelas), ['nilai' => []])
            ->assertForbidden();
    }

    public function test_dosen_lain_tidak_dapat_mengisi_nilai(): void
    {
        $dosenLain = $this->buatDosen($this->prodi, '0509000002');
        $akunLain = $this->akunUntukDosen($dosenLain);

        $this->actingAs($akunLain)
            ->get(route('nilai.edit', $this->kelas))
            ->assertForbidden();
    }
}
