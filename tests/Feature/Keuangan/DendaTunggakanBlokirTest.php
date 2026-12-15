<?php

namespace Tests\Feature\Keuangan;

use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use App\Models\User;
use App\Services\PembayaranService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MembuatDataKeuangan;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class DendaTunggakanBlokirTest extends TestCase
{
    use MembuatDataKeuangan;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodi;

    private TahunAkademik $tahun;

    private Mahasiswa $mahasiswa;

    private User $admin;

    private User $akunMahasiswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prodi = $this->buatProdi();
        $this->tahun = $this->buatTahunAkademik();
        $this->admin = $this->adminKeuangan();
        $this->mahasiswa = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI001']);
        $this->akunMahasiswa = $this->akunUntukMahasiswa($this->mahasiswa);
    }

    public function test_denda_persen_dihitung_otomatis_setelah_jatuh_tempo(): void
    {
        $jenis = $this->buatJenisTagihan('SPP', ['denda_persen' => 2]);
        $tagihan = $this->buatTagihan($this->mahasiswa, $this->tahun, $jenis, 1000000, [
            'jatuh_tempo' => now()->subDay()->toDateString(),
        ]);

        $this->assertSame(20000.0, $tagihan->dendaTerhitung());
        $this->assertSame(1020000.0, $tagihan->total());
    }

    public function test_denda_nominal_dipakai_bila_diatur(): void
    {
        $jenis = $this->buatJenisTagihan('SPP', ['denda_persen' => 2, 'denda_nominal' => 50000]);
        $tagihan = $this->buatTagihan($this->mahasiswa, $this->tahun, $jenis, 1000000, [
            'jatuh_tempo' => now()->subDays(3)->toDateString(),
        ]);

        $this->assertSame(50000.0, $tagihan->dendaTerhitung());
    }

    public function test_belum_jatuh_tempo_tidak_ada_denda(): void
    {
        $jenis = $this->buatJenisTagihan('SPP', ['denda_persen' => 2]);
        $tagihan = $this->buatTagihan($this->mahasiswa, $this->tahun, $jenis, 1000000);

        $this->assertSame(0.0, $tagihan->dendaTerhitung());
    }

    private function krsDraf(): Krs
    {
        $dosen = $this->buatDosen($this->prodi);
        $kelas = $this->buatKelas($this->buatMataKuliah($this->prodi), $this->tahun, $dosen);

        $krs = Krs::create([
            'mahasiswa_id' => $this->mahasiswa->id,
            'tahun_akademik_id' => $this->tahun->id,
            'status' => 'draf',
        ]);

        $krs->items()->create(['kelas_id' => $kelas->id, 'sks' => 3]);

        return $krs;
    }

    public function test_tunggakan_memblokir_pengajuan_krs(): void
    {
        $this->buatTagihan($this->mahasiswa, $this->tahun, $this->buatJenisTagihan(), 1000000);
        $krs = $this->krsDraf();

        $this->actingAs($this->akunMahasiswa)
            ->post(route('krs.ajukan'))
            ->assertSessionHasErrors('krs');

        $this->assertSame('draf', $krs->fresh()->status);
    }

    public function test_pelunasan_membuka_blokir_krs(): void
    {
        $tagihan = $this->buatTagihan($this->mahasiswa, $this->tahun, $this->buatJenisTagihan(), 1000000);
        $krs = $this->krsDraf();

        $service = app(PembayaranService::class);
        $bayar = $service->catat($tagihan, [
            'nomor_referensi' => 'LUNAS-1',
            'metode' => 'transfer',
            'tanggal_bayar' => now()->toDateString(),
            'nominal' => 1000000,
        ]);
        $service->verifikasi($bayar, $this->admin);

        $this->actingAs($this->akunMahasiswa)
            ->post(route('krs.ajukan'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('sukses');

        $this->assertSame('diajukan', $krs->fresh()->status);
    }

    public function test_override_admin_keuangan_mengizinkan_pengajuan_krs(): void
    {
        $this->buatTagihan($this->mahasiswa, $this->tahun, $this->buatJenisTagihan(), 1000000);
        $krs = $this->krsDraf();

        $this->actingAs($this->admin)
            ->post(route('keuangan.tunggakan.override', $this->mahasiswa), [
                'alasan' => 'Mahasiswa mengajukan keringanan, disetujui pimpinan.',
            ])
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('blokir_krs_override', [
            'mahasiswa_id' => $this->mahasiswa->id,
            'alasan' => 'Mahasiswa mengajukan keringanan, disetujui pimpinan.',
        ]);

        $this->actingAs($this->akunMahasiswa)
            ->post(route('krs.ajukan'))
            ->assertSessionHasNoErrors();

        $this->assertSame('diajukan', $krs->fresh()->status);
    }

    public function test_operator_tidak_dapat_override_blokir(): void
    {
        $this->buatTagihan($this->mahasiswa, $this->tahun, $this->buatJenisTagihan(), 1000000);
        $operator = $this->pengguna('operator_prodi');
        $operator->update(['prodi_id' => $this->prodi->id]);

        $this->actingAs($operator)
            ->post(route('keuangan.tunggakan.override', $this->mahasiswa), ['alasan' => 'Coba override'])
            ->assertForbidden();

        $this->assertDatabaseCount('blokir_krs_override', 0);
    }

    public function test_daftar_tunggakan_menampilkan_total_dan_status_blokir(): void
    {
        $jenis = $this->buatJenisTagihan();
        $tagihan = $this->buatTagihan($this->mahasiswa, $this->tahun, $jenis, 1000000);

        $service = app(PembayaranService::class);
        $bayar = $service->catat($tagihan, [
            'nomor_referensi' => 'CICIL-1',
            'metode' => 'va',
            'tanggal_bayar' => now()->toDateString(),
            'nominal' => 250000,
        ]);
        $service->verifikasi($bayar, $this->admin);

        $this->actingAs($this->admin)
            ->get(route('keuangan.tunggakan.index'))
            ->assertOk()
            ->assertSee('Mahasiswa 1')
            ->assertSee('750.000')
            ->assertSee('Diblokir');
    }

    public function test_mahasiswa_tidak_dapat_membuka_halaman_tunggakan(): void
    {
        $this->actingAs($this->akunMahasiswa)
            ->get(route('keuangan.tunggakan.index'))
            ->assertForbidden();
    }

    public function test_tagihan_mahasiswa_lain_tidak_dapat_dibuka(): void
    {
        $tagihan = $this->buatTagihan($this->mahasiswa, $this->tahun, $this->buatJenisTagihan(), 1000000);
        $lain = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI777']);
        $akunLain = $this->akunUntukMahasiswa($lain);

        $this->actingAs($akunLain)
            ->get(route('keuangan.tagihan.show', $tagihan))
            ->assertForbidden();
    }
}
