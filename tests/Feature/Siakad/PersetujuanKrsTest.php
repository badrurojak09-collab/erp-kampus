<?php

namespace Tests\Feature\Siakad;

use App\Models\Dosen;
use App\Models\Krs;
use App\Models\KrsItem;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class PersetujuanKrsTest extends TestCase
{
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodi;

    private TahunAkademik $tahun;

    private Dosen $dosenWali;

    private Mahasiswa $mahasiswa;

    private Krs $krs;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prodi = $this->buatProdi();
        $this->tahun = $this->buatTahunAkademik();
        $this->dosenWali = $this->buatDosen($this->prodi);
        $this->mahasiswa = $this->buatMahasiswa($this->prodi, ['dosen_wali_id' => $this->dosenWali->id]);

        $kelas = $this->buatKelas($this->buatMataKuliah($this->prodi), $this->tahun, $this->dosenWali);

        $this->krs = Krs::create([
            'mahasiswa_id' => $this->mahasiswa->id,
            'tahun_akademik_id' => $this->tahun->id,
            'status' => 'diajukan',
            'diajukan_at' => now(),
        ]);

        KrsItem::create(['krs_id' => $this->krs->id, 'kelas_id' => $kelas->id, 'sks' => 3]);
    }

    public function test_dosen_wali_dapat_menyetujui_krs(): void
    {
        $akunDosen = $this->akunUntukDosen($this->dosenWali);

        $this->actingAs($akunDosen)
            ->post(route('persetujuan-krs.setujui', $this->krs))
            ->assertRedirect(route('persetujuan-krs.index'));

        $krs = $this->krs->fresh();
        $this->assertSame('disetujui', $krs->status);
        $this->assertNotNull($krs->disetujui_at);
        $this->assertSame($akunDosen->id, $krs->disetujui_oleh_id);
    }

    public function test_dosen_bukan_wali_tidak_dapat_menyetujui(): void
    {
        $dosenLain = $this->buatDosen($this->prodi, '0509000002');
        $akunLain = $this->akunUntukDosen($dosenLain);

        $this->actingAs($akunLain)
            ->post(route('persetujuan-krs.setujui', $this->krs))
            ->assertForbidden();

        $this->assertSame('diajukan', $this->krs->fresh()->status);
    }

    public function test_penolakan_wajib_memakai_alasan(): void
    {
        $akunDosen = $this->akunUntukDosen($this->dosenWali);

        $this->actingAs($akunDosen)
            ->post(route('persetujuan-krs.tolak', $this->krs), ['alasan_penolakan' => ''])
            ->assertSessionHasErrors('alasan_penolakan');

        $this->assertSame('diajukan', $this->krs->fresh()->status);
    }

    public function test_dosen_wali_dapat_menolak_krs_dengan_alasan(): void
    {
        $akunDosen = $this->akunUntukDosen($this->dosenWali);

        $this->actingAs($akunDosen)
            ->post(route('persetujuan-krs.tolak', $this->krs), [
                'alasan_penolakan' => 'Beban SKS terlalu tinggi untuk semester ini.',
            ])
            ->assertRedirect(route('persetujuan-krs.index'));

        $krs = $this->krs->fresh();
        $this->assertSame('ditolak', $krs->status);
        $this->assertStringContainsString('terlalu tinggi', $krs->alasan_penolakan);
    }

    public function test_admin_dapat_menyetujui_krs(): void
    {
        $this->actingAs($this->pengguna('admin_akademik'))
            ->post(route('persetujuan-krs.setujui', $this->krs))
            ->assertRedirect(route('persetujuan-krs.index'));

        $this->assertSame('disetujui', $this->krs->fresh()->status);
    }

    public function test_mahasiswa_tidak_dapat_menyetujui_krs_sendiri(): void
    {
        $akunMahasiswa = $this->akunUntukMahasiswa($this->mahasiswa);

        $this->actingAs($akunMahasiswa)
            ->post(route('persetujuan-krs.setujui', $this->krs))
            ->assertForbidden();
    }
}
