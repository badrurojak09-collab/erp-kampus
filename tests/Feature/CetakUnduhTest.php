<?php

namespace Tests\Feature;

use App\Models\PengaturanSistem;
use App\Models\SpmiDokumen;
use App\Models\Surat;
use App\Services\PdfService;
use App\Services\PembayaranService;
use App\Services\QrCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\MembuatDataKeuangan;
use Tests\MembuatDataSiakad;
use Tests\Support\MembacaPdf;
use Tests\TestCase;

class CetakUnduhTest extends TestCase
{
    use MembacaPdf;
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

        $cetak = $this->actingAs($akun)->get(route('surat-saya.cetak', $surat));
        $teks = $this->teksPdf($this->assertBerkasPdf($cetak));
        $this->assertStringContainsString($surat->nomor_surat, $teks);
        $this->assertStringContainsString('Permohonan Surat Keterangan Aktif', $teks);

        $this->assertBerkasPdf($this->actingAs($akun)->get(route('surat-saya.pdf', $surat)), true);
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

        $teks = $this->teksPdf($this->assertBerkasPdf($this->actingAs($admin)->get(route('surat.cetak', $surat))));
        $this->assertStringContainsString('Surat Keterangan Admin Uji', $teks);
        $this->assertStringContainsString($surat->nomor_surat, $teks);

        $this->assertBerkasPdf($this->actingAs($admin)->get(route('surat.pdf', $surat)), true);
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

        foreach (['khs.mahasiswa.cetak', 'transkrip.mahasiswa.cetak'] as $rute) {
            $teks = $this->teksPdf($this->assertBerkasPdf($this->actingAs($admin)->get(route($rute, $mahasiswa))));
            $this->assertStringContainsString('Mahasiswa KHS Admin', $teks);
        }

        foreach (['khs.mahasiswa.pdf', 'transkrip.mahasiswa.pdf'] as $rute) {
            $this->assertBerkasPdf($this->actingAs($admin)->get(route($rute, $mahasiswa)), true);
        }
    }

    public function test_cetak_dan_unduh_memakai_view_data_dan_nama_berkas_pdf_yang_sama(): void
    {
        $prodi = $this->buatProdi('TI');
        $tahun = $this->buatTahunAkademik();
        $mahasiswa = $this->buatMahasiswa($prodi, ['nim' => '2023TI914', 'nama' => 'Mahasiswa Sumber Sama']);
        $akunMahasiswa = $this->akunUntukMahasiswa($mahasiswa);
        $dosen = $this->buatDosen($prodi, '0512038993');
        $kelas = $this->buatKelas($this->buatMataKuliah($prodi, ['sks' => 3]), $tahun, $dosen);
        $this->krsDisetujui($mahasiswa, $tahun, [$kelas]);
        $this->isiNilaiSemuaKomponen($kelas, $mahasiswa, 85);

        $admin = $this->pengguna('admin_umum');
        $adminKeuangan = $this->adminKeuangan();
        $adminSdm = $this->pengguna('admin_sdm');

        $this->actingAs($admin)->post(route('surat.store'), [
            'jenis' => 'keluar',
            'kode_surat' => 'KET',
            'tanggal' => '2026-03-01',
            'tujuan' => 'Dinas Pendidikan',
            'perihal' => 'Surat Sumber Sama',
            'sifat' => 'biasa',
            'status' => 'baru',
        ])->assertRedirect();
        $surat = Surat::firstOrFail();

        $jenis = $this->buatJenisTagihan('SPP');
        $tagihan = $this->buatTagihan($mahasiswa, $tahun, $jenis, 500000);
        $pembayaran = $tagihan->pembayaran()->create([
            'nomor_referensi' => 'REF-SAMA',
            'metode' => 'transfer',
            'tanggal_bayar' => now()->toDateString(),
            'nominal' => 500000,
            'status' => 'terverifikasi',
            'diverifikasi_oleh_id' => $adminKeuangan->id,
            'diverifikasi_at' => now(),
        ]);
        $kuitansi = app(PembayaranService::class)->buatKuitansi($pembayaran);

        $spy = new class extends PdfService
        {
            /** @var array<int, array{view: string, nama: string, unduh: bool, kunci: array<int, string>}> */
            public array $panggilan = [];

            public function render(string $view, array $data = [], string $namaBerkas = 'dokumen.pdf', bool $unduh = false): Response
            {
                $this->panggilan[] = [
                    'view' => $view,
                    'nama' => $namaBerkas,
                    'unduh' => $unduh,
                    'kunci' => array_keys($data),
                ];

                return response('%PDF-1.4 uji', 200, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => ($unduh ? 'attachment' : 'inline').'; filename="'.$namaBerkas.'"',
                ]);
            }
        };
        $this->app->instance(PdfService::class, $spy);

        $pasangan = [
            [$admin, route('surat.cetak', $surat), route('surat.pdf', $surat)],
            [$akunMahasiswa, route('khs.cetak'), route('khs.pdf')],
            [$akunMahasiswa, route('transkrip.cetak'), route('transkrip.pdf')],
            [$adminKeuangan, route('keuangan.kuitansi.cetak', $kuitansi), route('keuangan.kuitansi.pdf', $kuitansi)],
            [$adminKeuangan, route('keuangan.laporan.cetak'), route('keuangan.laporan.pdf')],
            [$adminSdm, route('sdm.honor.cetak'), route('sdm.honor.pdf')],
            [$admin, route('surat.template.cetak', ['mahasiswa_id' => $mahasiswa->id, 'jenis' => 'aktif_kuliah']), null],
        ];

        foreach ($pasangan as [$pengguna, $urlCetak, $urlUnduh]) {
            $this->actingAs($pengguna)->get($urlCetak)->assertOk();
            $cetak = array_pop($spy->panggilan);
            $this->assertFalse($cetak['unduh']);

            if ($urlUnduh === null) {
                continue;
            }

            $this->actingAs($pengguna)->get($urlUnduh)->assertOk();
            $unduh = array_pop($spy->panggilan);

            $this->assertTrue($unduh['unduh']);
            $this->assertSame($cetak['view'], $unduh['view']);
            $this->assertSame($cetak['nama'], $unduh['nama']);
            $this->assertSame($cetak['kunci'], $unduh['kunci']);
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
