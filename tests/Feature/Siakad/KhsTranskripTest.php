<?php

namespace Tests\Feature\Siakad;

use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use App\Services\PenilaianService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MembuatDataSiakad;
use Tests\Support\MembacaPdf;
use Tests\TestCase;

class KhsTranskripTest extends TestCase
{
    use MembacaPdf;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodi;

    private Dosen $dosen;

    private Mahasiswa $mahasiswa;

    private TahunAkademik $tahun;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prodi = $this->buatProdi();
        $this->dosen = $this->buatDosen($this->prodi);
        $this->tahun = $this->buatTahunAkademik(false);

        $this->mahasiswa = $this->buatMahasiswa($this->prodi);
        $kelas = $this->buatKelas($this->buatMataKuliah($this->prodi, ['sks' => 3]), $this->tahun, $this->dosen);
        $this->krsDisetujui($this->mahasiswa, $this->tahun, [$kelas]);
        $this->isiNilaiSemuaKomponen($kelas, $this->mahasiswa, 90);
    }

    public function test_mahasiswa_dapat_melihat_khs_dan_ipk(): void
    {
        $akun = $this->akunUntukMahasiswa($this->mahasiswa);

        $this->actingAs($akun)
            ->get(route('khs.index'))
            ->assertOk()
            ->assertSee('Kartu Hasil Studi')
            ->assertSee('4,00')
            ->assertSee('A');

        $this->assertBerkasPdf($this->actingAs($akun)->get(route('khs.cetak')));
        $this->assertBerkasPdf($this->actingAs($akun)->get(route('khs.pdf')), true);
    }

    public function test_mahasiswa_dapat_melihat_transkrip_dan_predikat(): void
    {
        $akun = $this->akunUntukMahasiswa($this->mahasiswa);

        $this->actingAs($akun)
            ->get(route('transkrip.index'))
            ->assertOk()
            ->assertSee('Transkrip Akademik')
            ->assertSee('Dengan Pujian');

        $this->assertBerkasPdf($this->actingAs($akun)->get(route('transkrip.cetak')));
        $this->assertBerkasPdf($this->actingAs($akun)->get(route('transkrip.pdf')), true);
    }

    public function test_mahasiswa_tidak_dapat_melihat_khs_mahasiswa_lain(): void
    {
        $mahasiswaLain = $this->buatMahasiswa($this->prodi, ['nim' => '2023999']);
        $akun = $this->akunUntukMahasiswa($this->mahasiswa);

        $this->actingAs($akun)
            ->get(route('khs.mahasiswa', $mahasiswaLain))
            ->assertForbidden();
    }

    public function test_admin_dapat_melihat_khs_mahasiswa(): void
    {
        $this->actingAs($this->pengguna('admin_akademik'))
            ->get(route('khs.mahasiswa', $this->mahasiswa))
            ->assertOk()
            ->assertSee($this->mahasiswa->nama);
    }

    public function test_operator_prodi_lain_tidak_dapat_melihat_khs(): void
    {
        $operator = $this->pengguna('operator_prodi');
        $operator->update(['prodi_id' => $this->buatProdi('SI')->id]);

        $this->actingAs($operator)
            ->get(route('khs.mahasiswa', $this->mahasiswa))
            ->assertForbidden();
    }

    public function test_nilai_dihitung_dari_bobot_komponen(): void
    {
        $kelas = Kelas::first();
        $komponen = $kelas->komponenNilai()->orderBy('id')->get();
        $nilai = [50, 60, 70, 80];

        foreach ($komponen->values() as $index => $item) {
            $item->nilai()->updateOrCreate(
                ['mahasiswa_id' => $this->mahasiswa->id],
                ['nilai' => $nilai[$index]],
            );
        }

        $service = app(PenilaianService::class);
        $akhir = $service->nilaiAkhir($kelas->fresh(), $this->mahasiswa);

        // 50*30% + 60*30% + 70*30% + 80*10% = 62
        $this->assertSame(62.0, $akhir);
        $this->assertSame('C', $service->hurufMutu($akhir)?->huruf);
    }
}
