<?php

namespace Tests\Feature;

use App\Models\PengaturanSistem;
use App\Models\SpmiDokumen;
use App\Models\Surat;
use App\Services\QrCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\MembuatDataKeuangan;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class CetakUnduhTest extends TestCase
{
    use MembuatDataKeuangan;
    use MembuatDataSiakad;
    use RefreshDatabase;

    public function test_qr_surat_dibuat_sebagai_svg_data_uri_tanpa_xmlwriter(): void
    {
        $qr = app(QrCodeService::class);
        $url = 'https://pb4k.my.id/verifikasi-surat/token-uji';

        $svg = $qr->svg($url, 220);

        $this->assertStringStartsWith('<svg ', $svg);
        $this->assertStringContainsString('fill="#ffffff"', $svg);
        $this->assertStringContainsString('fill="#000000"', $svg);
        $this->assertMatchesRegularExpression('/<path d="M\d+ \d+h1v1h-1z/', $svg);
        $this->assertStringContainsString('</svg>', $svg);

        $dataUri = $qr->dataUri($url);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $dataUri);
        $this->assertStringContainsString('<svg ', (string) base64_decode(substr($dataUri, strlen('data:image/svg+xml;base64,'))));

        // Jangan kembali memakai renderer yang butuh ekstensi xmlwriter.
        $sumber = (string) file_get_contents(app_path('Services/QrCodeService.php'));
        $this->assertStringNotContainsString('SvgImageBackEnd', $sumber);
        $this->assertStringNotContainsString('XMLWriter', $sumber);
    }

    public function test_logo_kop_menjadi_data_uri_dan_aman_bila_berkas_hilang(): void
    {
        $sistem = PengaturanSistem::aktif();

        $sistem->update(['logo' => 'logo-tidak-ada.png']);
        $this->assertNull($sistem->fresh()->logo_data_uri);

        $path = public_path('uploads/logo-uji-cetak.png');
        file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p9sAAAAASUVORK5CYII='));

        try {
            $sistem->update(['logo' => 'logo-uji-cetak.png']);

            $this->assertStringStartsWith('data:image/png;base64,', (string) $sistem->fresh()->logo_data_uri);
        } finally {
            @unlink($path);
        }
    }

    public function test_surat_mahasiswa_cetak_dan_pdf_dengan_qr_dan_data_lama(): void
    {
        $prodi = $this->buatProdi('TI');
        $tahun = $this->buatTahunAkademik(false);
        $mahasiswa = $this->buatMahasiswa($prodi, ['nim' => '2023TI911', 'nama' => 'Mahasiswa Surat QR']);
        $akun = $this->akunUntukMahasiswa($mahasiswa);
        $admin = $this->pengguna('admin_umum');
        $dosen = $this->buatDosen($prodi, '0512038991');

        $kelas = $this->buatKelas($this->buatMataKuliah($prodi, ['sks' => 3]), $tahun, $dosen);
        $this->krsDisetujui($mahasiswa, $tahun, [$kelas]);
        $this->isiNilaiSemuaKomponen($kelas, $mahasiswa, 88);

        // Surat terbit dengan KRS lama yang tahun akademiknya sudah dihapus (soft delete).
        $this->actingAs($akun)->post(route('surat-saya.store'), [
            'jenis_surat' => 'aktif_kuliah',
            'perihal' => 'Permohonan Surat Keterangan Aktif',
            'tujuan' => 'Dinas Pendidikan',
        ])->assertRedirect();

        $surat = Surat::firstOrFail();
        $this->actingAs($admin)->post(route('surat.pengajuan.setujui', $surat), [])->assertRedirect();
        $surat->refresh();

        $tahun->delete();

        $this->actingAs($akun)->get(route('surat-saya.cetak', $surat))
            ->assertOk()
            ->assertSee($surat->nomor_surat)
            ->assertSee('Permohonan Surat Keterangan Aktif')
            ->assertSee('data:image/svg+xml;base64,', false);

        $pdf = $this->actingAs($akun)->get(route('surat-saya.pdf', $surat));
        $pdf->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    public function test_surat_keluar_admin_dapat_dicetak_dan_diunduh_pdf(): void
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

        $this->actingAs($admin)->get(route('surat.cetak', $surat))
            ->assertOk()
            ->assertSee('Surat Keterangan Admin Uji')
            ->assertSee($surat->nomor_surat);

        $pdf = $this->actingAs($admin)->get(route('surat.pdf', $surat));
        $pdf->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    public function test_khs_dan_transkrip_mahasiswa_dicetak_dan_diunduh_admin(): void
    {
        $prodi = $this->buatProdi('TI');
        $tahun = $this->buatTahunAkademik();
        $mahasiswa = $this->buatMahasiswa($prodi, ['nim' => '2023TI912', 'nama' => 'Mahasiswa KHS Admin']);
        $dosen = $this->buatDosen($prodi, '0512038992');
        $kelas = $this->buatKelas($this->buatMataKuliah($prodi, ['sks' => 3]), $tahun, $dosen);
        $this->krsDisetujui($mahasiswa, $tahun, [$kelas]);
        $this->isiNilaiSemuaKomponen($kelas, $mahasiswa, 90);

        $admin = $this->pengguna('admin_akademik');

        $this->actingAs($admin)->get(route('khs.mahasiswa.cetak', $mahasiswa))
            ->assertOk()
            ->assertSee('Mahasiswa KHS Admin');

        $this->actingAs($admin)->get(route('transkrip.mahasiswa.cetak', $mahasiswa))
            ->assertOk()
            ->assertSee('Mahasiswa KHS Admin');

        foreach (['khs.mahasiswa.pdf', 'transkrip.mahasiswa.pdf'] as $rute) {
            $pdf = $this->actingAs($admin)->get(route($rute, $mahasiswa));
            $pdf->assertOk();
            $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));
            $this->assertStringStartsWith('%PDF', $pdf->getContent());
        }
    }

    public function test_laporan_keuangan_csv_dan_xlsx_penerimaan_serta_tunggakan(): void
    {
        $prodi = $this->buatProdi('TI');
        $tahun = $this->buatTahunAkademik();
        $mahasiswa = $this->buatMahasiswa($prodi, ['nim' => '2023TI913', 'nama' => 'Mahasiswa Tunggakan']);
        $jenis = $this->buatJenisTagihan('SPP');
        $this->buatTagihan($mahasiswa, $tahun, $jenis, 1500000);

        $admin = $this->adminKeuangan();

        $csv = $this->actingAs($admin)->get(route('keuangan.laporan.tunggakan-csv'));
        $csv->assertOk();
        $this->assertInstanceOf(StreamedResponse::class, $csv->baseResponse);
        $this->assertStringContainsString('Total Tunggakan', $csv->streamedContent());

        foreach ([route('keuangan.laporan.tunggakan-xlsx'), route('keuangan.laporan.xlsx')] as $url) {
            $respons = $this->actingAs($admin)->get($url);
            $respons->assertOk();
            $this->assertStringContainsString('spreadsheetml', (string) $respons->headers->get('Content-Type'));
            $respons->baseResponse->deleteFileAfterSend(false);
        }
    }

    public function test_spmi_dokumen_unduh_berkas_lokal(): void
    {
        $admin = $this->pengguna('admin_spmi');
        $path = public_path('uploads/spmi-uji-unduh.pdf');
        file_put_contents($path, '%PDF-1.4 uji');

        try {
            $dokumen = SpmiDokumen::create([
                'judul' => 'Dokumen Uji Unduh',
                'jenis' => 'sop',
                'status' => 'berlaku',
                'file' => 'spmi-uji-unduh.pdf',
                'penyimpanan' => 'lokal',
            ]);

            $respons = $this->actingAs($admin)->get(route('spmi.dokumen.unduh', $dokumen));
            $respons->assertOk();
            $this->assertStringContainsString('spmi-uji-unduh.pdf', (string) $respons->headers->get('Content-Disposition'));
        } finally {
            @unlink($path);
        }
    }
}
