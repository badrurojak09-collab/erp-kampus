<?php

namespace Tests\Feature;

use App\Models\Surat;
use App\Services\PembayaranService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MembuatDataKeuangan;
use Tests\MembuatDataSiakad;
use Tests\Support\MembacaPdf;
use Tests\TestCase;

class CetakPdfLayoutTest extends TestCase
{
    use MembacaPdf;
    use MembuatDataKeuangan;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private function jumlahHalamanPdf(string $isi): int
    {
        $teks = $isi;

        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $isi, $cocok)) {
            foreach ($cocok[1] as $stream) {
                $hasil = @gzuncompress($stream);
                if ($hasil !== false) {
                    $teks .= "\n".$hasil;
                }
            }
        }

        preg_match_all('/\/Type\s*\/Page\b/', $teks, $halaman);

        return count($halaman[0]);
    }

    public function test_surat_admin_muat_satu_halaman(): void
    {
        $admin = $this->pengguna('admin_umum');

        $this->actingAs($admin)->post(route('surat.store'), [
            'jenis' => 'keluar',
            'kode_surat' => 'KET',
            'tanggal' => '2026-03-01',
            'pengirim' => 'Biro Akademik',
            'tujuan' => 'Dinas Pendidikan',
            'perihal' => 'Surat Keterangan Admin Uji',
            'sifat' => 'biasa',
            'status' => 'baru',
        ])->assertRedirect();

        $surat = Surat::firstOrFail();

        $isi = (string) $this->actingAs($admin)->get(route('surat.cetak', $surat))->getContent();

        $this->assertLessThanOrEqual(1, $this->jumlahHalamanPdf($isi));
    }

    public function test_invoice_satu_baris_muat_satu_halaman(): void
    {
        $prodi = $this->buatProdi('TI');
        $tahun = $this->buatTahunAkademik();
        $mahasiswa = $this->buatMahasiswa($prodi, ['nim' => '2026TI001', 'nama' => 'Mahasiswa Invoice']);
        $jenis = $this->buatJenisTagihan('SPP');
        $tagihan = $this->buatTagihan($mahasiswa, $tahun, $jenis, 500000);
        $admin = $this->adminKeuangan();

        $isi = (string) $this->actingAs($admin)->get(route('keuangan.tagihan.cetak', $tagihan))->getContent();

        $this->assertLessThanOrEqual(1, $this->jumlahHalamanPdf($isi));
    }

    public function test_kuitansi_satu_pembayaran_muat_satu_halaman(): void
    {
        $prodi = $this->buatProdi('TI');
        $tahun = $this->buatTahunAkademik();
        $mahasiswa = $this->buatMahasiswa($prodi, ['nim' => '2026TI002', 'nama' => 'Mahasiswa Kuitansi']);
        $jenis = $this->buatJenisTagihan('SPP');
        $tagihan = $this->buatTagihan($mahasiswa, $tahun, $jenis, 500000);
        $admin = $this->adminKeuangan();

        $pembayaran = $tagihan->pembayaran()->create([
            'nomor_referensi' => 'REF-UJI',
            'metode' => 'transfer',
            'tanggal_bayar' => now()->toDateString(),
            'nominal' => 500000,
            'status' => 'terverifikasi',
            'diverifikasi_oleh_id' => $admin->id,
            'diverifikasi_at' => now(),
        ]);

        $kuitansi = app(PembayaranService::class)->buatKuitansi($pembayaran);

        $isi = (string) $this->actingAs($admin)->get(route('keuangan.kuitansi.cetak', $kuitansi))->getContent();

        $this->assertLessThanOrEqual(1, $this->jumlahHalamanPdf($isi));
    }

    public function test_blok_qr_surat_diperbesar(): void
    {
        $this->assertStringContainsString('width:96px;height:96px', (string) file_get_contents(resource_path('views/partials/ttd.blade.php')));
    }
}
