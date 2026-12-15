<?php

namespace Tests\Feature\Keuangan;

use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\Tagihan;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MembuatDataKeuangan;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class GenerateTagihanTest extends TestCase
{
    use MembuatDataKeuangan;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodiTi;

    private Prodi $prodiSi;

    private TahunAkademik $tahun;

    private User $admin;

    private Mahasiswa $andi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prodiTi = $this->buatProdi('TI');
        $this->prodiSi = $this->buatProdi('SI');
        $this->tahun = $this->buatTahunAkademik();
        $this->admin = $this->adminKeuangan();

        $this->andi = $this->buatMahasiswa($this->prodiTi, ['nim' => '2023TI001', 'nama' => 'Andi']);
        $this->buatMahasiswa($this->prodiTi, ['nim' => '2023TI002', 'nama' => 'Rina']);
        $this->buatMahasiswa($this->prodiSi, ['nim' => '2023SI001', 'nama' => 'Citra']);
    }

    public function test_generate_membuat_tagihan_sesuai_prodi_dan_angkatan(): void
    {
        $jenis = $this->buatJenisTagihan();
        $this->buatTarif($jenis, 4500000, $this->prodiTi, 2023);
        $this->buatTarif($jenis, 4000000, $this->prodiSi, 2023);

        $this->actingAs($this->admin)
            ->post(route('keuangan.tagihan.generate'), [
                'tahun_akademik_id' => $this->tahun->id,
                'jenis_tagihan_id' => $jenis->id,
                'prodi_id' => $this->prodiTi->id,
                'angkatan' => 2023,
                'jatuh_tempo' => now()->addDays(30)->toDateString(),
            ])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->assertSame(2, Tagihan::count());
        $this->assertDatabaseHas('tagihan', [
            'mahasiswa_id' => $this->andi->id,
            'nominal' => 4500000,
            'status' => 'belum_bayar',
        ]);
    }

    public function test_generate_ulang_tidak_membuat_tagihan_dobel(): void
    {
        $jenis = $this->buatJenisTagihan();
        $this->buatTarif($jenis, 4500000, $this->prodiTi, 2023);

        $data = [
            'tahun_akademik_id' => $this->tahun->id,
            'jenis_tagihan_id' => $jenis->id,
            'prodi_id' => $this->prodiTi->id,
            'jatuh_tempo' => now()->addDays(30)->toDateString(),
        ];

        $this->actingAs($this->admin)->post(route('keuangan.tagihan.generate'), $data);
        $this->assertSame(2, Tagihan::count());

        $this->actingAs($this->admin)
            ->post(route('keuangan.tagihan.generate'), $data)
            ->assertSessionHas('sukses');

        $this->assertSame(2, Tagihan::count());
    }

    public function test_beasiswa_otomatis_memotong_tagihan(): void
    {
        $jenis = $this->buatJenisTagihan();
        $this->buatTarif($jenis, 4000000, $this->prodiTi, 2023);
        $this->buatBeasiswa($this->tahun, $this->andi, ['jenis_potongan' => 'persen', 'nilai' => 50]);

        $this->actingAs($this->admin)->post(route('keuangan.tagihan.generate'), [
            'tahun_akademik_id' => $this->tahun->id,
            'jenis_tagihan_id' => $jenis->id,
            'prodi_id' => $this->prodiTi->id,
            'jatuh_tempo' => now()->addDays(30)->toDateString(),
        ]);

        $tagihan = Tagihan::where('mahasiswa_id', $this->andi->id)->firstOrFail();
        $this->assertEquals(2000000, (float) $tagihan->potongan);
        $this->assertNotNull($tagihan->beasiswa_id);
        $this->assertEquals(2000000, $tagihan->total());
    }

    public function test_tarif_khusus_mahasiswa_dipakai_lebih_dulu(): void
    {
        $jenis = $this->buatJenisTagihan();
        $this->buatTarif($jenis, 4500000, $this->prodiTi, 2023);
        $this->buatTarif($jenis, 3900000, null, null, $this->andi);

        $this->actingAs($this->admin)->post(route('keuangan.tagihan.generate'), [
            'tahun_akademik_id' => $this->tahun->id,
            'jenis_tagihan_id' => $jenis->id,
            'jatuh_tempo' => now()->addDays(30)->toDateString(),
        ]);

        $this->assertEquals(3900000, (float) Tagihan::where('mahasiswa_id', $this->andi->id)->value('nominal'));
        $this->assertEquals(4500000, (float) Tagihan::where('mahasiswa_id', '!=', $this->andi->id)
            ->whereHas('mahasiswa', fn ($query) => $query->where('prodi_id', $this->prodiTi->id))
            ->value('nominal'));
    }

    public function test_operator_dan_mahasiswa_tidak_dapat_generate_tagihan(): void
    {
        $operator = $this->pengguna('operator_prodi');
        $operator->update(['prodi_id' => $this->prodiTi->id]);

        $jenis = $this->buatJenisTagihan();
        $data = [
            'tahun_akademik_id' => $this->tahun->id,
            'jenis_tagihan_id' => $jenis->id,
            'jatuh_tempo' => now()->addDays(30)->toDateString(),
        ];

        $this->actingAs($operator)->post(route('keuangan.tagihan.generate'), $data)->assertForbidden();

        $akun = $this->akunUntukMahasiswa($this->andi);
        $this->actingAs($akun)->post(route('keuangan.tagihan.generate'), $data)->assertForbidden();

        $this->assertSame(0, Tagihan::count());
    }
}
