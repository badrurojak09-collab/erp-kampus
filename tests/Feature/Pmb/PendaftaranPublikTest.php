<?php

namespace Tests\Feature\Pmb;

use App\Models\PendaftaranPmb;
use App\Models\Prodi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\MembuatDataPmb;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class PendaftaranPublikTest extends TestCase
{
    use MembuatDataPmb;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodiTi;

    private Prodi $prodiSi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prodiTi = $this->buatProdi('TI');
        $this->prodiSi = $this->buatProdi('SI');
    }

    public function test_formulir_dan_cek_status_bisa_diakses_tanpa_login(): void
    {
        $this->get(route('pmb.publik.create'))
            ->assertOk()
            ->assertSee('Formulir Pendaftaran Mahasiswa Baru');

        $this->get(route('pmb.publik.status'))
            ->assertOk()
            ->assertSee('Cek Status Pendaftaran');
    }

    public function test_pendaftaran_tersimpan_tanpa_login_dengan_nomor_berurutan_per_tahun_dan_gelombang(): void
    {
        $this->aturPengaturanPmb();
        $jalur = $this->buatJalur();
        $gelombang1 = $this->buatGelombang(['tahun' => 2026]);
        $gelombang2 = $this->buatGelombang(['tahun' => 2026]);

        $this->post(route('pmb.publik.store'), $this->dataPendaftaran($gelombang1, $jalur, $this->prodiTi, $this->prodiSi))
            ->assertRedirect(route('pmb.publik.create'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('nomor_pendaftaran', 'PMB-2026-'.str_pad((string) $gelombang1->id, 2, '0', STR_PAD_LEFT).'-0001');

        $this->post(route('pmb.publik.store'), $this->dataPendaftaran($gelombang1, $jalur, $this->prodiSi))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('nomor_pendaftaran', 'PMB-2026-'.str_pad((string) $gelombang1->id, 2, '0', STR_PAD_LEFT).'-0002');

        $this->post(route('pmb.publik.store'), $this->dataPendaftaran($gelombang2, $jalur, $this->prodiTi))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('nomor_pendaftaran', 'PMB-2026-'.str_pad((string) $gelombang2->id, 2, '0', STR_PAD_LEFT).'-0001');

        $gelombang2027 = $this->buatGelombang(['tahun' => 2027]);
        $this->post(route('pmb.publik.store'), $this->dataPendaftaran($gelombang2027, $jalur, $this->prodiTi))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('nomor_pendaftaran', 'PMB-2027-'.str_pad((string) $gelombang2027->id, 2, '0', STR_PAD_LEFT).'-0001');

        $this->assertSame(4, PendaftaranPmb::count());

        $pertama = PendaftaranPmb::where('nomor_pendaftaran', 'PMB-2026-'.str_pad((string) $gelombang1->id, 2, '0', STR_PAD_LEFT).'-0001')->firstOrFail();
        $this->assertSame(1, $pertama->nomor_urut);
        $this->assertSame('baru', $pertama->status);
        $this->assertSame('belum', $pertama->status_pembayaran);
        $this->assertSame($gelombang1->id, $pertama->gelombang_id);
        $this->assertSame($this->prodiSi->id, $pertama->prodi_pilihan_2_id);
    }

    public function test_pendaftaran_ditolak_saat_gelombang_sudah_tutup(): void
    {
        $this->aturPengaturanPmb();
        $jalur = $this->buatJalur();
        $gelombang = $this->buatGelombang([
            'tanggal_buka' => today()->subDays(30)->toDateString(),
            'tanggal_tutup' => today()->subDay()->toDateString(),
        ]);

        $this->post(route('pmb.publik.store'), $this->dataPendaftaran($gelombang, $jalur, $this->prodiTi))
            ->assertSessionHasErrors('pendaftaran');

        $this->assertSame(0, PendaftaranPmb::count());
    }

    public function test_pendaftaran_ditolak_saat_belum_buka_atau_nonaktif(): void
    {
        $this->aturPengaturanPmb();
        $jalur = $this->buatJalur();
        $belumBuka = $this->buatGelombang([
            'tanggal_buka' => today()->addDay()->toDateString(),
            'tanggal_tutup' => today()->addDays(30)->toDateString(),
        ]);

        $this->post(route('pmb.publik.store'), $this->dataPendaftaran($belumBuka, $jalur, $this->prodiTi))
            ->assertSessionHasErrors('pendaftaran');

        $nonaktif = $this->buatGelombang(['is_aktif' => false]);

        $this->post(route('pmb.publik.store'), $this->dataPendaftaran($nonaktif, $jalur, $this->prodiTi))
            ->assertSessionHasErrors('pendaftaran');

        $this->assertSame(0, PendaftaranPmb::count());
    }

    public function test_pendaftaran_ditolak_saat_kuota_penuh(): void
    {
        $this->aturPengaturanPmb();
        $jalur = $this->buatJalur();
        $gelombang = $this->buatGelombang(['kuota' => 1]);

        $this->post(route('pmb.publik.store'), $this->dataPendaftaran($gelombang, $jalur, $this->prodiTi))
            ->assertSessionHasNoErrors();

        $this->post(route('pmb.publik.store'), $this->dataPendaftaran($gelombang, $jalur, $this->prodiTi))
            ->assertSessionHasErrors('pendaftaran');

        $this->assertSame(1, PendaftaranPmb::count());
    }

    public function test_validasi_nik_dan_pilihan_prodi_kedua_harus_berbeda(): void
    {
        $this->aturPengaturanPmb();
        $jalur = $this->buatJalur();
        $gelombang = $this->buatGelombang();

        $this->post(route('pmb.publik.store'), $this->dataPendaftaran($gelombang, $jalur, $this->prodiTi, $this->prodiTi, [
            'nik' => '12345',
            'nisn' => '123',
            'email' => 'bukan-email',
        ]))->assertSessionHasErrors(['nik', 'nisn', 'email', 'prodi_pilihan_2_id']);

        $this->assertSame(0, PendaftaranPmb::count());
    }

    public function test_lampiran_berkas_valid_disimpan_dan_berkas_tidak_valid_ditolak(): void
    {
        Storage::fake('unggahan');
        $this->aturPengaturanPmb();
        $jalur = $this->buatJalur();
        $gelombang = $this->buatGelombang();

        $data = $this->dataPendaftaran($gelombang, $jalur, $this->prodiTi);
        $data['berkas_ijazah'] = UploadedFile::fake()->create('ijazah.pdf', 100, 'application/pdf');
        $data['berkas_rapor'] = UploadedFile::fake()->create('rapor.pdf', 200, 'application/pdf');
        $data['berkas_foto'] = UploadedFile::fake()->create('foto.jpg', 50, 'image/jpeg');

        $this->post(route('pmb.publik.store'), $data)->assertSessionHasNoErrors();

        $pendaftaran = PendaftaranPmb::firstOrFail();
        $this->assertNotNull($pendaftaran->berkas_ijazah);
        $this->assertNotNull($pendaftaran->berkas_rapor);
        $this->assertNotNull($pendaftaran->berkas_foto);
        Storage::disk('unggahan')->assertExists($pendaftaran->berkas_ijazah);
        Storage::disk('unggahan')->assertExists($pendaftaran->berkas_rapor);
        Storage::disk('unggahan')->assertExists($pendaftaran->berkas_foto);

        $salah = $this->dataPendaftaran($gelombang, $jalur, $this->prodiTi);
        $salah['berkas_ijazah'] = UploadedFile::fake()->create('virus.exe', 10, 'application/octet-stream');
        $salah['berkas_foto'] = UploadedFile::fake()->create('foto.pdf', 10, 'application/pdf');

        $this->post(route('pmb.publik.store'), $salah)
            ->assertSessionHasErrors(['berkas_ijazah', 'berkas_foto']);

        $besar = $this->dataPendaftaran($gelombang, $jalur, $this->prodiTi);
        $besar['berkas_rapor'] = UploadedFile::fake()->create('rapor-besar.pdf', ((int) config('pmb.batas_berkas_kb')) + 1, 'application/pdf');

        $this->post(route('pmb.publik.store'), $besar)
            ->assertSessionHasErrors('berkas_rapor');

        $this->assertSame(1, PendaftaranPmb::count());
    }

    public function test_cek_status_menampilkan_data_dan_menolak_kombinasi_salah(): void
    {
        $this->aturPengaturanPmb();
        $jalur = $this->buatJalur();
        $gelombang = $this->buatGelombang();
        $pendaftaran = $this->buatPendaftaran($gelombang, $jalur, $this->prodiTi, null, [
            'nama' => 'Rina Kurnia',
            'tanggal_lahir' => '2008-08-17',
        ]);

        $this->get(route('pmb.publik.status', [
            'nomor_pendaftaran' => $pendaftaran->nomor_pendaftaran,
            'tanggal_lahir' => '2008-08-17',
        ]))
            ->assertOk()
            ->assertSee('Rina Kurnia')
            ->assertSee($pendaftaran->nomor_pendaftaran)
            ->assertSee('Hasil seleksi belum diumumkan');

        $this->get(route('pmb.publik.status', [
            'nomor_pendaftaran' => $pendaftaran->nomor_pendaftaran,
            'tanggal_lahir' => '2008-08-18',
        ]))
            ->assertOk()
            ->assertSee('Data pendaftaran tidak ditemukan');

        $this->get(route('pmb.publik.status', [
            'nomor_pendaftaran' => 'PMB-2026-99-9999',
            'tanggal_lahir' => '2008-08-17',
        ]))
            ->assertOk()
            ->assertSee('Data pendaftaran tidak ditemukan');
    }
}
