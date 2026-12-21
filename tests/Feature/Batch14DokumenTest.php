<?php

namespace Tests\Feature;

use App\Models\Kuitansi;
use App\Models\PengaturanSistem;
use App\Models\Surat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\MembuatDataKeuangan;
use Tests\MembuatDataSiakad;
use Tests\Support\MembacaPdf;
use Tests\TestCase;

class Batch14DokumenTest extends TestCase
{
    use MembacaPdf;
    use MembuatDataKeuangan;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private function dataPengaturan(array $tambahan = []): array
    {
        return array_merge([
            'nama_institusi' => 'Universitas Uji Dokumen',
            'jenis_perguruan_tinggi' => 'universitas',
            'alamat' => 'Jl. Pendidikan No. 1, Bandung',
            'telepon' => '022-123456',
            'email' => 'info@kampus.test',
            'format_nim' => '{tahun}{kode_prodi}{urut}',
            'denda_perpustakaan' => 1000,
        ], $tambahan);
    }

    public function test_halaman_pengaturan_menampilkan_pilihan_templat_dokumen(): void
    {
        $this->actingAs($this->pengguna('super_admin'))
            ->get(route('pengaturan-sistem.edit'))
            ->assertOk()
            ->assertSee('Templat Dokumen PDF dan Cetak')
            ->assertSee('Klasik Resmi Berkops')
            ->assertSee('Modern Minimalis')
            ->assertSee('Elegan Berbingkai')
            ->assertSee('Klasik Kotak Kwitansi')
            ->assertSee('Modern Tabel')
            ->assertSee('Warna Aksen Dokumen')
            ->assertSee('Tampilkan logo institusi di kop dokumen')
            ->assertSee('Teks Footer Dokumen');
    }

    public function test_super_admin_dapat_menyimpan_pilihan_templat_dan_dipakai_dokumen(): void
    {
        $this->actingAs($this->pengguna('super_admin'))
            ->put(route('pengaturan-sistem.update'), $this->dataPengaturan([
                'templat_surat' => 'elegan_bingkai',
                'templat_keuangan' => 'modern_tabel',
                'dokumen_warna_aksen' => 'marun',
                'dokumen_tampilkan_logo' => '0',
                'dokumen_footer' => 'Footer Uji Batch 14',
            ]))
            ->assertRedirect(route('pengaturan-sistem.edit'))
            ->assertSessionHas('sukses');

        $sistem = PengaturanSistem::aktif()->fresh();

        $this->assertSame('elegan_bingkai', $sistem->templat_surat);
        $this->assertSame('modern_tabel', $sistem->templat_keuangan);
        $this->assertSame('marun', $sistem->dokumen_warna_aksen);
        $this->assertFalse((bool) $sistem->dokumen_tampilkan_logo);
        $this->assertSame('Footer Uji Batch 14', $sistem->dokumen_footer);

        $dok = $sistem->dokumenConfig();
        $this->assertSame('elegan_bingkai', $dok['templat_surat']);
        $this->assertSame('modern_tabel', $dok['templat_keuangan']);
        $this->assertSame('#6B2737', $dok['primer']);
        $this->assertFalse($dok['tampilkan_logo']);
        $this->assertSame('Footer Uji Batch 14', $dok['footer']);
    }

    public function test_non_super_admin_tidak_dapat_menyimpan_pilihan_templat(): void
    {
        foreach (['admin_akademik', 'admin_keuangan', 'operator_prodi', 'mahasiswa'] as $peran) {
            $this->actingAs($this->pengguna($peran))
                ->put(route('pengaturan-sistem.update'), $this->dataPengaturan([
                    'templat_surat' => 'modern_minimalis',
                    'templat_keuangan' => 'elegan_bingkai',
                ]))
                ->assertForbidden();
        }

        $sistem = PengaturanSistem::aktif()->fresh();
        $this->assertNotSame('modern_minimalis', $sistem->templat_surat);
        $this->assertNotSame('elegan_bingkai', $sistem->templat_keuangan);
    }

    public function test_pengaturan_lama_tanpa_kolom_templat_tetap_aman(): void
    {
        Schema::table('pengaturan_sistem', function ($table) {
            $table->dropColumn(['templat_surat', 'templat_keuangan', 'dokumen_tampilkan_logo', 'dokumen_warna_aksen', 'dokumen_footer']);
        });

        $dok = PengaturanSistem::aktif()->dokumenConfig();

        $this->assertSame('klasik_resmi', $dok['templat_surat']);
        $this->assertSame('klasik_kotak', $dok['templat_keuangan']);
        $this->assertTrue($dok['tampilkan_logo']);
        $this->assertSame('hijau_hutan', $dok['aksen']);
    }

    public function test_setiap_pilihan_templat_menghasilkan_pdf_valid(): void
    {
        $admin = $this->pengguna('admin_umum');
        $adminKeuangan = $this->adminKeuangan();
        $superAdmin = $this->pengguna('super_admin');

        $this->actingAs($admin)->post(route('surat.store'), [
            'jenis' => 'keluar',
            'kode_surat' => 'KET',
            'tanggal' => '2026-03-01',
            'tujuan' => 'Dinas Pendidikan',
            'perihal' => 'Surat Uji Batch 14',
            'sifat' => 'biasa',
            'status' => 'baru',
        ])->assertRedirect();
        $surat = Surat::firstOrFail();

        $prodi = $this->buatProdi('TI');
        $tahun = $this->buatTahunAkademik();
        $mahasiswa = $this->buatMahasiswa($prodi, ['nim' => '2023TI950', 'nama' => 'Mahasiswa Uji Batch 14']);
        $jenis = $this->buatJenisTagihan('SPP');
        $tagihan = $this->buatTagihan($mahasiswa, $tahun, $jenis, 1250000);
        $pembayaran = $tagihan->pembayaran()->create([
            'nomor_referensi' => 'REF-B14',
            'metode' => 'transfer',
            'tanggal_bayar' => now()->toDateString(),
            'nominal' => 1250000,
            'status' => 'terverifikasi',
            'diverifikasi_oleh_id' => $adminKeuangan->id,
            'diverifikasi_at' => now(),
        ]);
        $kuitansi = Kuitansi::create([
            'pembayaran_id' => $pembayaran->id,
            'nomor' => 'KW-UJI-0001',
            'tahun' => 2026,
            'nomor_urut' => 1,
            'tanggal' => now()->toDateString(),
        ]);

        $templatSurat = array_keys(PengaturanSistem::pilihanTemplatSurat());
        $templatKeuangan = array_keys(PengaturanSistem::pilihanTemplatKeuangan());
        $this->assertGreaterThanOrEqual(3, count($templatSurat));
        $this->assertGreaterThanOrEqual(3, count($templatKeuangan));

        foreach ($templatSurat as $kunci) {
            $this->actingAs($superAdmin)->put(route('pengaturan-sistem.update'), $this->dataPengaturan([
                'templat_surat' => $kunci,
                'templat_keuangan' => 'klasik_kotak',
                'dokumen_warna_aksen' => 'hijau_hutan',
                'dokumen_footer' => 'Footer Uji Batch 14',
            ]))->assertRedirect();

            $teks = $this->teksPdf($this->assertBerkasPdf($this->actingAs($admin)->get(route('surat.cetak', $surat))));
            $this->assertStringContainsString('Surat Uji Batch 14', $teks);
            $this->assertStringContainsString('Surat Uji Batch 14', $this->teksPdf($this->assertBerkasPdf($this->actingAs($admin)->get(route('surat.pdf', $surat)), true)));
        }

        foreach ($templatKeuangan as $kunci) {
            $this->actingAs($superAdmin)->put(route('pengaturan-sistem.update'), $this->dataPengaturan([
                'templat_surat' => 'klasik_resmi',
                'templat_keuangan' => $kunci,
                'dokumen_warna_aksen' => 'biru_navy',
                'dokumen_footer' => 'Footer Uji Batch 14',
            ]))->assertRedirect();

            $this->actingAs($adminKeuangan)->get(route('keuangan.kuitansi.show', $kuitansi))
                ->assertOk()
                ->assertSee(PengaturanSistem::pilihanTemplatKeuangan()[$kunci]['label']);

            $teksKuitansi = $this->teksPdf($this->assertBerkasPdf($this->actingAs($adminKeuangan)->get(route('keuangan.kuitansi.cetak', $kuitansi))));
            $this->assertStringContainsString('Kuitansi Pembayaran', $teksKuitansi);
            $this->assertStringContainsString('KW-UJI-0001', $teksKuitansi);
            $this->assertStringContainsString('Terbilang', $teksKuitansi);

            $teksInvoice = $this->teksPdf($this->assertBerkasPdf($this->actingAs($adminKeuangan)->get(route('keuangan.tagihan.cetak', $tagihan))));
            $this->assertStringContainsString('Invoice / Tagihan', $teksInvoice);
            $this->assertStringContainsString('TUJUAN PEMBAYARAN', mb_strtoupper($teksInvoice));
            $this->assertStringContainsString('Mahasiswa Uji Batch 14', $teksInvoice);
            $this->assertBerkasPdf($this->actingAs($adminKeuangan)->get(route('keuangan.tagihan.pdf', $tagihan)), true);
        }
    }
}
