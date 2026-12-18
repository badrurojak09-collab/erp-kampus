<?php

namespace Tests\Feature;

use App\Models\AkreditasiBorang;
use App\Models\AmiChecklistButir;
use App\Models\AmiInstrumen;
use App\Models\AmiPeriode;
use App\Models\MasterMutu;
use App\Models\SpmiDokumen;
use App\Models\SpmiStandar;
use App\Models\SpmiTemplat;
use App\Models\User;
use App\Services\TemplatMutuService;
use Database\Seeders\SpmiFleksibelSeeder;
use Database\Seeders\SpmiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class Batch9Test extends TestCase
{
    use MembuatDataSiakad;
    use RefreshDatabase;

    private function adminSpmi(): User
    {
        return $this->pengguna('admin_spmi');
    }

    private function buatPeriode(string $nama = 'AMI Uji 2027'): AmiPeriode
    {
        return AmiPeriode::create([
            'nama' => $nama,
            'tahun' => 2027,
            'tanggal_mulai' => '2027-01-10',
            'tanggal_selesai' => '2027-02-10',
            'status' => 'direncanakan',
        ]);
    }

    private function buatStandar(string $kode = 'SNP-UJI', array $data = []): SpmiStandar
    {
        return SpmiStandar::create(array_merge([
            'kode' => $kode,
            'nomor_urut' => 1,
            'nama' => 'Standar Uji',
            'kategori' => 'pembelajaran',
            'pernyataan' => 'Pernyataan standar uji.',
            'tahun_berlaku' => 2026,
            'is_aktif' => true,
        ], $data));
    }

    public function test_master_data_crud_dan_backfill_data_lama(): void
    {
        // Backfill dari migrasi: 8 SNP, kategori lama, peringkat, lembaga, jawaban AMI.
        $this->assertDatabaseHas('spmi_master_acuan', ['jenis' => 'kelompok_standar', 'kode' => 'snp-1']);
        $this->assertDatabaseHas('spmi_master_acuan', ['jenis' => 'kelompok_standar', 'kode' => 'pembelajaran']);
        $this->assertDatabaseHas('spmi_master_acuan', ['jenis' => 'peringkat_akreditasi', 'kode' => 'Unggul']);
        $this->assertDatabaseHas('spmi_master_acuan', ['jenis' => 'lembaga_akreditasi', 'kode' => 'LAM-SAMA']);
        $this->assertDatabaseHas('spmi_master_acuan', ['jenis' => 'jawaban_ami', 'kode' => 'sesuai']);

        // Data lama dengan kategori enum lama tetap mendapat label.
        $lama = $this->buatStandar('SNP-LAMA', ['kategori' => 'pembelajaran']);
        $this->assertSame('Pembelajaran', $lama->label_kategori);
        $this->assertArrayHasKey('pembelajaran', SpmiStandar::opsiKategori());

        $admin = $this->adminSpmi();

        $this->actingAs($admin)->post(route('spmi.master.store'), [
            'jenis' => 'kelompok_standar',
            'kode' => 'snp-9',
            'nama' => 'Standar Inovasi Kampus',
            'nilai' => 1.5,
            'urutan' => 9,
            'is_aktif' => 1,
            'catatan' => 'Tambahan kampus',
            'dasar_hukum' => 'Permendiktisaintek 39/2025',
        ])->assertRedirect(route('spmi.master.index'));

        $master = MasterMutu::where('jenis', 'kelompok_standar')->where('kode', 'snp-9')->firstOrFail();
        $this->assertSame('Standar Inovasi Kampus', $master->nama);
        $this->assertSame('Permendiktisaintek 39/2025', $master->dasar_hukum);

        // Duplikat kode pada jenis yang sama ditolak.
        $this->actingAs($admin)->post(route('spmi.master.store'), [
            'jenis' => 'kelompok_standar',
            'kode' => 'snp-9',
            'nama' => 'Duplikat',
        ])->assertSessionHasErrors('kode');

        // Master baru langsung dipakai sebagai opsi dan label standar.
        $this->assertArrayHasKey('snp-9', SpmiStandar::opsiKategori());
        $baru = $this->buatStandar('SNP-9', ['kategori' => 'snp-9']);
        $this->assertSame('Standar Inovasi Kampus', $baru->label_kategori);

        $this->actingAs($admin)->put(route('spmi.master.update', $master), [
            'jenis' => 'kelompok_standar',
            'kode' => 'snp-9',
            'nama' => 'Standar Inovasi Diperbarui',
            'urutan' => 10,
            'is_aktif' => 1,
            'dasar_hukum' => 'Pedoman SPMI 2026',
        ])->assertRedirect(route('spmi.master.index', ['jenis' => 'kelompok_standar']));

        $this->assertSame('Standar Inovasi Diperbarui', $baru->fresh()->label_kategori);

        // Nonaktifkan: tidak muncul di opsi form, tetapi label data lama tetap ada.
        $this->actingAs($admin)->put(route('spmi.master.update', $master), [
            'jenis' => 'kelompok_standar',
            'kode' => 'snp-9',
            'nama' => 'Standar Inovasi Diperbarui',
            'urutan' => 10,
            'is_aktif' => 0,
        ])->assertRedirect();
        $this->assertArrayNotHasKey('snp-9', SpmiStandar::opsiKategori());
        $this->assertSame('Standar Inovasi Diperbarui', $baru->fresh()->label_kategori);

        $this->actingAs($admin)->delete(route('spmi.master.destroy', $master))
            ->assertRedirect(route('spmi.master.index', ['jenis' => 'kelompok_standar']));
        $this->assertDatabaseMissing('spmi_master_acuan', ['id' => $master->id]);

        // Fallback aman bila master jawaban kosong.
        MasterMutu::where('jenis', 'jawaban_ami')->delete();
        $this->assertSame(AmiInstrumen::JAWABAN, AmiInstrumen::opsiJawaban());

        // Master jawaban kustom dipakai untuk label dan nilai.
        MasterMutu::create(['jenis' => 'jawaban_ami', 'kode' => 'luar_biasa', 'nama' => 'Luar Biasa', 'nilai' => 1.25, 'urutan' => 1, 'is_aktif' => true]);
        $instrumen = AmiInstrumen::create([
            'periode_id' => $this->buatPeriode()->id,
            'standar_id' => $this->buatStandar('SNP-INS')->id,
            'pertanyaan' => 'Pertanyaan uji',
            'bobot' => 1,
            'jawaban' => 'luar_biasa',
        ]);
        $this->assertSame('Luar Biasa', $instrumen->label_jawaban);
        $this->assertSame(1.25, $instrumen->nilai);
    }

    public function test_rujukan_aturan_tampil_di_form_detail_dan_pdf(): void
    {
        Storage::fake('unggahan');
        $admin = $this->adminSpmi();

        $this->actingAs($admin)->post(route('spmi.standar.store'), [
            'kode' => 'SNP-RUJUK',
            'nomor_urut' => 1,
            'nama' => 'Standar Rujukan',
            'kategori' => 'snp-1',
            'pernyataan' => 'Pernyataan dengan rujukan.',
            'dasar_hukum' => 'Permendiktisaintek 39/2025',
            'tahun_berlaku' => 2026,
            'is_aktif' => 1,
        ])->assertRedirect(route('spmi.standar.index'));

        $standar = SpmiStandar::where('kode', 'SNP-RUJUK')->firstOrFail();

        $this->actingAs($admin)->post(route('spmi.standar.indikator.store', $standar), [
            'kode' => 'IND-RUJUK',
            'pernyataan' => 'Indikator dengan rujukan.',
            'target' => '100',
            'satuan' => '%',
            'dasar_hukum' => 'Pedoman SPMI 2026',
        ])->assertRedirect();

        $this->actingAs($admin)->get(route('spmi.standar.index'))
            ->assertOk()
            ->assertSee('Permendiktisaintek 39/2025')
            ->assertSee('Pedoman SPMI 2026');

        $this->actingAs($admin)->get(route('spmi.standar.edit', $standar))
            ->assertOk()
            ->assertSee('Permendiktisaintek 39/2025');

        $this->actingAs($admin)->post(route('spmi.dokumen.store'), [
            'kode' => 'DOK-RUJUK',
            'judul' => 'Dokumen Rujukan',
            'jenis' => 'kebijakan',
            'status' => 'berlaku',
            'dasar_hukum' => 'Pedoman SPMI 2026',
            'file' => UploadedFile::fake()->create('dokumen-rujukan.pdf', 20, 'application/pdf'),
        ])->assertRedirect(route('spmi.dokumen.index'));

        $this->actingAs($admin)->get(route('spmi.dokumen.index'))
            ->assertOk()
            ->assertSee('Pedoman SPMI 2026');

        $this->actingAs($admin)->get(route('spmi.dokumen.create'))
            ->assertOk()
            ->assertSee('Dasar Hukum');

        // Akreditasi institusi dengan rujukan.
        $this->actingAs($admin)->post(route('akreditasi.institusi.store'), [
            'peringkat' => 'Unggul',
            'lembaga' => 'BAN-PT',
            'nomor_sk' => 'SK-1',
            'tanggal_sk' => '2026-01-01',
            'masa_berlaku_akhir' => '2031-01-01',
            'status' => 'aktif',
            'dasar_hukum' => 'PerBAN-PT 20/2025',
        ])->assertRedirect();

        $this->actingAs($admin)->get(route('akreditasi.institusi.edit'))
            ->assertOk()
            ->assertSee('PerBAN-PT 20/2025');

        // PDF laporan memuat kolom dan isi rujukan.
        $htmlCapaian = view('spmi.laporan.capaian-pdf', [
            'capaian' => [[
                'kode' => 'SNP-RUJUK',
                'nama' => 'Standar Rujukan',
                'dasar_hukum' => 'Permendiktisaintek 39/2025',
                'jumlah' => 1,
                'total_target' => 100,
                'total_realisasi' => 80,
                'persentase' => 80.0,
                'tercapai' => 1,
                'belum' => 0,
            ]],
        ])->render();
        $this->assertStringContainsString('Dasar Hukum / Rujukan', $htmlCapaian);
        $this->assertStringContainsString('Permendiktisaintek 39/2025', $htmlCapaian);

        $htmlAkreditasi = view('spmi.laporan.akreditasi-pdf', [
            'akreditasi' => ['baris' => [[
                'unit' => 'Institusi',
                'peringkat' => 'Unggul',
                'lembaga' => 'BAN-PT',
                'nomor_sk' => 'SK-1',
                'tanggal_sk' => '01/01/2026',
                'masa_berlaku_akhir' => '01/01/2031',
                'label' => 'Aktif',
                'dasar_hukum' => 'PerBAN-PT 20/2025',
                'sisa' => 100,
            ]]],
        ])->render();
        $this->assertStringContainsString('PerBAN-PT 20/2025', $htmlAkreditasi);

        $this->actingAs($admin)->get(route('spmi.laporan.capaian.pdf'))->assertOk();
        $this->actingAs($admin)->get(route('spmi.laporan.akreditasi.pdf'))->assertOk();
    }

    public function test_templat_bawaan_muat_tanpa_menimpa_simpan_dan_hapus(): void
    {
        $admin = $this->adminSpmi();
        $this->buatFakultas('FT');
        $prodi = $this->buatProdi('TI');
        $periode = $this->buatPeriode();

        $this->actingAs($admin)->get(route('spmi.templat.index'))
            ->assertOk()
            ->assertSee('8 SNP Dikti + Indikator Contoh')
            ->assertSee('Checklist AMI Generik 2026')
            ->assertSee('Kerangka Borang IAPS 5.1')
            ->assertSee('Kerangka Borang IAPT 4.1')
            ->assertSee('Peringkat Akreditasi Terbaru 2025')
            ->assertSee('Lembaga Akreditasi BAN-PT + LAM Umum');

        $this->assertGreaterThanOrEqual(6, SpmiTemplat::count());

        // Data yang sudah ada tidak ditimpa.
        $existing = $this->buatStandar('SNP-1', ['nama' => 'Nama Kampus Sendiri']);
        $templatStandar = SpmiTemplat::where('nama', '8 SNP Dikti + Indikator Contoh')->firstOrFail();

        $this->actingAs($admin)->post(route('spmi.templat.muat', $templatStandar))
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->assertSame('Nama Kampus Sendiri', $existing->fresh()->nama);
        $this->assertDatabaseHas('spmi_standar', ['kode' => 'SNP-2']);
        $this->assertGreaterThan(0, SpmiStandar::where('kode', 'SNP-2')->first()->indikator()->count());

        $jumlahStandar = SpmiStandar::count();
        $this->actingAs($admin)->post(route('spmi.templat.muat', $templatStandar))->assertRedirect();
        $this->assertSame($jumlahStandar, SpmiStandar::count());

        // Muat checklist ke periode.
        $templatChecklist = SpmiTemplat::where('nama', 'Checklist AMI Generik 2026')->firstOrFail();
        $this->actingAs($admin)->post(route('spmi.templat.muat', $templatChecklist), ['periode_id' => $periode->id])
            ->assertRedirect();
        $this->assertSame(5, AmiChecklistButir::where('periode_id', $periode->id)->count());

        $this->actingAs($admin)->post(route('spmi.templat.muat', $templatChecklist), ['periode_id' => $periode->id])
            ->assertRedirect();
        $this->assertSame(5, AmiChecklistButir::where('periode_id', $periode->id)->count());

        // Muat borang ke prodi.
        $templatBorang = SpmiTemplat::where('nama', 'Kerangka Borang IAPS 5.1')->firstOrFail();
        $this->actingAs($admin)->post(route('spmi.templat.muat', $templatBorang), ['prodi_id' => $prodi->id])
            ->assertRedirect();
        $this->assertSame(3, AkreditasiBorang::where('prodi_id', $prodi->id)->count());

        // Muat master: yang sudah ada dilewati, yang dihapus ditambah lagi.
        MasterMutu::where('jenis', 'lembaga_akreditasi')->where('kode', 'LAM-SAMA')->delete();
        $templatMaster = SpmiTemplat::where('nama', 'Lembaga Akreditasi BAN-PT + LAM Umum')->firstOrFail();
        $this->actingAs($admin)->post(route('spmi.templat.muat', $templatMaster))->assertRedirect();
        $this->assertDatabaseHas('spmi_master_acuan', ['jenis' => 'lembaga_akreditasi', 'kode' => 'LAM-SAMA']);

        // Simpan templat dari data sendiri (tanpa field jenis).
        $this->actingAs($admin)->post(route('spmi.templat.simpan-standar'), [
            'nama' => 'Templat Kampus 2027',
            'versi' => '2027.1',
            'tanggal_berlaku' => '2027-01-01',
            'catatan_aturan' => 'Kebijakan kampus',
        ])->assertRedirect(route('spmi.templat.index'));

        $simpan = SpmiTemplat::where('nama', 'Templat Kampus 2027')->firstOrFail();
        $this->assertSame('standar', $simpan->jenis);
        $this->assertNotEmpty($simpan->data['standar']);

        $this->actingAs($admin)->post(route('spmi.templat.simpan-checklist'), [
            'nama' => 'Templat Checklist Kampus 2027',
        ])->assertRedirect(route('spmi.templat.index'));
        $this->assertSame('checklist', SpmiTemplat::where('nama', 'Templat Checklist Kampus 2027')->first()->jenis);

        // Templat manual: JSON tidak valid ditolak, JSON valid disimpan.
        $this->actingAs($admin)->post(route('spmi.templat.store'), [
            'nama' => 'Templat Manual',
            'jenis' => 'master',
            'data_json' => '{bukan json',
        ])->assertSessionHasErrors('data_json');

        $this->actingAs($admin)->post(route('spmi.templat.store'), [
            'nama' => 'Templat Manual',
            'jenis' => 'master',
            'data_json' => json_encode(['items' => [['jenis' => 'kategori_temuan', 'kode' => 'kritis', 'nama' => 'Kritis']]]),
        ])->assertRedirect(route('spmi.templat.index'));

        $manual = SpmiTemplat::where('nama', 'Templat Manual')->firstOrFail();
        $this->assertSame('kritis', $manual->data['items'][0]['kode']);

        // Hapus templat.
        $this->actingAs($admin)->delete(route('spmi.templat.destroy', $manual))
            ->assertRedirect(route('spmi.templat.index'));
        $this->assertDatabaseMissing('spmi_templat', ['id' => $manual->id]);
    }

    public function test_ekspor_dan_impor_dengan_laporan_per_baris(): void
    {
        $admin = $this->adminSpmi();
        $this->buatFakultas('FT');
        $prodi = $this->buatProdi('TI');
        $periode = $this->buatPeriode();
        $this->buatStandar('SNP-EKS');

        foreach (['standar', 'checklist', 'borang', 'master'] as $jenis) {
            foreach (['xlsx', 'csv', 'json'] as $format) {
                $this->actingAs($admin)->get(route('spmi.ekspor', [$jenis, $format]))->assertOk();
                $this->actingAs($admin)->get(route('spmi.impor.templat', [$jenis, $format]))->assertOk();
            }
        }

        $this->actingAs($admin)->get(route('spmi.ekspor', ['tidak-ada', 'csv']))->assertNotFound();
        $this->actingAs($admin)->get(route('spmi.impor.index'))->assertOk()->assertSee('Impor & Ekspor Mutu');

        // Impor CSV standar: 1 baris valid, 1 baris gagal (kategori tidak dikenal).
        $csv = "kode_standar;nama_standar;kategori;pernyataan;dasar_hukum;tahun_berlaku;aktif;kode_indikator;pernyataan_indikator;target;satuan;dasar_hukum_indikator\n"
            ."SNP-IMP;Standar Impor;snp-1;Pernyataan impor;Permendiktisaintek 39/2025;2026;1;IMP-I1;Indikator impor;100;%;Pedoman SPMI 2026\n"
            ."SNP-GAGAL;Standar Gagal;kategori-ngawur;Pernyataan gagal;;;;;;;\n";

        $this->actingAs($admin)->post(route('spmi.impor.proses', 'standar'), [
            'file' => UploadedFile::fake()->createWithContent('standar.csv', $csv),
        ])->assertRedirect(route('spmi.impor.index'))
            ->assertSessionHas('hasil_impor', fn ($hasil) => $hasil['berhasil'] === 1 && $hasil['gagal'] === 1);

        $this->assertDatabaseHas('spmi_standar', ['kode' => 'SNP-IMP', 'dasar_hukum' => 'Permendiktisaintek 39/2025']);
        $this->assertDatabaseHas('spmi_standar_indikator', ['kode' => 'IMP-I1', 'dasar_hukum' => 'Pedoman SPMI 2026']);
        $this->assertDatabaseMissing('spmi_standar', ['kode' => 'SNP-GAGAL']);

        // Impor XLSX standar.
        $path = tempnam(sys_get_temp_dir(), 'impor').'.xlsx';
        $writer = new XlsxWriter;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues(['kode_standar', 'nama_standar', 'kategori', 'pernyataan', 'dasar_hukum', 'tahun_berlaku', 'aktif', 'kode_indikator', 'pernyataan_indikator', 'target', 'satuan', 'dasar_hukum_indikator']));
        $writer->addRow(Row::fromValues(['SNP-XLSX', 'Standar XLSX', 'snp-2', 'Pernyataan XLSX', 'Pedoman SPMI 2026', '2026', '1', '', '', '', '', '']));
        $writer->close();

        $this->actingAs($admin)->post(route('spmi.impor.proses', 'standar'), [
            'file' => new UploadedFile($path, 'standar.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
        ])->assertRedirect(route('spmi.impor.index'))
            ->assertSessionHas('hasil_impor', fn ($hasil) => $hasil['berhasil'] === 1 && $hasil['gagal'] === 0);
        $this->assertDatabaseHas('spmi_standar', ['kode' => 'SNP-XLSX']);

        // Impor checklist: 1 valid, 1 gagal (jawaban tidak ada di master).
        $csvChecklist = "periode;kode;standar_kode;indikator_kode;pertanyaan;jenis_jawaban;jawaban_kode;skala_min;skala_max;satuan;bobot;wajib_bukti;urutan;aktif;dasar_hukum\n"
            .";CK-IMP;SNP-IMP;IMP-I1;Apakah data impor tersedia?;pilihan;sesuai;;;;2;1;1;1;Pedoman SPMI 2026\n"
            .";CK-GAGAL;;;Pertanyaan gagal?;pilihan;jawaban_ngawur;;;;1;0;2;1;\n";

        $this->actingAs($admin)->post(route('spmi.impor.proses', 'checklist'), [
            'file' => UploadedFile::fake()->createWithContent('checklist.csv', $csvChecklist),
            'periode_id' => $periode->id,
        ])->assertRedirect(route('spmi.impor.index'))
            ->assertSessionHas('hasil_impor', fn ($hasil) => $hasil['berhasil'] === 1 && $hasil['gagal'] === 1);

        $this->assertDatabaseHas('ami_checklist_butir', ['periode_id' => $periode->id, 'kode' => 'CK-IMP']);
        $this->assertDatabaseMissing('ami_checklist_butir', ['kode' => 'CK-GAGAL']);

        // Impor borang: 1 valid, 1 gagal (jenis tidak dikenal).
        $csvBorang = "nama;jenis;prodi_kode;keterangan;dasar_hukum\n"
            ."Borang Impor;borang;TI;Keterangan borang;IAPS 5.1\n"
            ."Borang Gagal;jenis_ngawur;;;\n";

        $this->actingAs($admin)->post(route('spmi.impor.proses', 'borang'), [
            'file' => UploadedFile::fake()->createWithContent('borang.csv', $csvBorang),
        ])->assertRedirect(route('spmi.impor.index'))
            ->assertSessionHas('hasil_impor', fn ($hasil) => $hasil['berhasil'] === 1 && $hasil['gagal'] === 1);

        $this->assertDatabaseHas('akreditasi_borang', ['prodi_id' => $prodi->id, 'nama' => 'Borang Impor', 'dasar_hukum' => 'IAPS 5.1']);

        // Impor master via JSON: 1 valid, 1 gagal (jenis tidak dikenal).
        $json = json_encode(['data' => [
            ['jenis' => 'kategori_temuan', 'kode' => 'kritis', 'nama' => 'Kritis', 'nilai' => '', 'urutan' => '7', 'aktif' => '1', 'catatan' => '', 'dasar_hukum' => 'Pedoman SPMI 2026'],
            ['jenis' => 'jenis_ngawur', 'kode' => 'x', 'nama' => 'X'],
        ]]);

        $this->actingAs($admin)->post(route('spmi.impor.proses', 'master'), [
            'file' => UploadedFile::fake()->createWithContent('master.json', $json),
        ])->assertRedirect(route('spmi.impor.index'))
            ->assertSessionHas('hasil_impor', fn ($hasil) => $hasil['berhasil'] === 1 && $hasil['gagal'] === 1);

        $this->assertDatabaseHas('spmi_master_acuan', ['jenis' => 'kategori_temuan', 'kode' => 'kritis', 'nama' => 'Kritis']);

        // Halaman hasil menampilkan ringkasan dan alasan baris gagal.
        $this->actingAs($admin)->withSession(['hasil_impor' => [
            'jenis' => 'master',
            'berhasil' => 1,
            'gagal' => 1,
            'rincian' => [
                ['baris' => 1, 'status' => 'berhasil', 'pesan' => 'Data disimpan.'],
                ['baris' => 2, 'status' => 'gagal', 'pesan' => 'Jenis master tidak valid.'],
            ],
        ]])->get(route('spmi.impor.index'))
            ->assertOk()
            ->assertSee('1 berhasil')
            ->assertSee('1 gagal')
            ->assertSee('Jenis master tidak valid.');
    }

    public function test_checklist_builder_salin_antar_periode_dan_instrumen_lama(): void
    {
        $admin = $this->adminSpmi();
        $periodeA = $this->buatPeriode('AMI A');
        $periodeB = $this->buatPeriode('AMI B');
        $standar = $this->buatStandar('SNP-CK');
        $jawaban = MasterMutu::where('jenis', 'jawaban_ami')->where('kode', 'sesuai')->firstOrFail();

        // Pilihan wajib memilih jawaban dari master.
        $this->actingAs($admin)->post(route('ami.checklist.store'), [
            'periode_id' => $periodeA->id,
            'standar_id' => $standar->id,
            'pertanyaan' => 'Pertanyaan tanpa jawaban master',
            'jenis_jawaban' => 'pilihan',
            'bobot' => 1,
        ])->assertSessionHasErrors('jawaban_master_id');

        // Skala minimum harus lebih kecil dari maksimum.
        $this->actingAs($admin)->post(route('ami.checklist.store'), [
            'periode_id' => $periodeA->id,
            'pertanyaan' => 'Pertanyaan skala salah',
            'jenis_jawaban' => 'skala',
            'skala_min' => 5,
            'skala_max' => 2,
            'bobot' => 1,
        ])->assertSessionHasErrors('skala_max');

        // Simpan pilihan, skala, angka, teks.
        $this->actingAs($admin)->post(route('ami.checklist.store'), [
            'periode_id' => $periodeA->id,
            'standar_id' => $standar->id,
            'kode' => 'CK-PIL',
            'pertanyaan' => 'Pertanyaan pilihan',
            'jenis_jawaban' => 'pilihan',
            'jawaban_master_id' => $jawaban->id,
            'bobot' => 2,
            'wajib_bukti' => 1,
            'urutan' => 1,
            'is_aktif' => 1,
            'dasar_hukum' => 'Pedoman SPMI 2026',
        ])->assertRedirect(route('ami.checklist.index'));

        $this->actingAs($admin)->post(route('ami.checklist.store'), [
            'periode_id' => $periodeA->id,
            'pertanyaan' => 'Pertanyaan skala',
            'jenis_jawaban' => 'skala',
            'skala_min' => 1,
            'skala_max' => 5,
            'bobot' => 1,
            'urutan' => 2,
            'is_aktif' => 1,
        ])->assertRedirect(route('ami.checklist.index'));

        $this->actingAs($admin)->post(route('ami.checklist.store'), [
            'periode_id' => $periodeA->id,
            'pertanyaan' => 'Berapa persen capaian?',
            'jenis_jawaban' => 'angka',
            'satuan' => '%',
            'bobot' => 1,
            'urutan' => 3,
            'is_aktif' => 1,
        ])->assertRedirect(route('ami.checklist.index'));

        $this->actingAs($admin)->post(route('ami.checklist.store'), [
            'periode_id' => $periodeA->id,
            'pertanyaan' => 'Jelaskan bukti pendukung',
            'jenis_jawaban' => 'teks',
            'bobot' => 1,
            'urutan' => 4,
            'is_aktif' => 1,
        ])->assertRedirect(route('ami.checklist.index'));

        $this->assertSame(4, AmiChecklistButir::where('periode_id', $periodeA->id)->count());

        $butir = AmiChecklistButir::where('kode', 'CK-PIL')->firstOrFail();
        $this->assertSame('Sesuai', $butir->jawabanMaster->nama);
        $this->assertSame('Pilihan dari master jawaban', $butir->label_jenis_jawaban);

        // Ubah butir.
        $this->actingAs($admin)->put(route('ami.checklist.update', $butir), [
            'periode_id' => $periodeA->id,
            'standar_id' => $standar->id,
            'kode' => 'CK-PIL',
            'pertanyaan' => 'Pertanyaan pilihan diperbarui',
            'jenis_jawaban' => 'pilihan',
            'jawaban_master_id' => $jawaban->id,
            'bobot' => 3,
            'wajib_bukti' => 1,
            'urutan' => 1,
            'is_aktif' => 1,
        ])->assertRedirect(route('ami.checklist.index'));
        $this->assertSame('Pertanyaan pilihan diperbarui', $butir->fresh()->pertanyaan);

        // Salin dari periode A ke B, lalu ulangi: duplikat dilewati.
        $this->actingAs($admin)->post(route('ami.checklist.salin'), [
            'dari_periode_id' => (string) $periodeA->id,
            'ke_periode_id' => $periodeB->id,
        ])->assertRedirect()->assertSessionHas('sukses');

        $this->assertSame(4, AmiChecklistButir::where('periode_id', $periodeB->id)->count());

        $this->actingAs($admin)->post(route('ami.checklist.salin'), [
            'dari_periode_id' => (string) $periodeA->id,
            'ke_periode_id' => $periodeB->id,
        ])->assertRedirect()->assertSessionHas('sukses');

        $this->assertSame(4, AmiChecklistButir::where('periode_id', $periodeB->id)->count());

        // Ambil dari templat checklist ke bank (tanpa periode).
        app(TemplatMutuService::class)->pastikanBawaan();
        $templat = SpmiTemplat::where('jenis', 'checklist')->firstOrFail();

        $this->actingAs($admin)->post(route('ami.checklist.dari-templat'), [
            'templat_id' => $templat->id,
        ])->assertRedirect()->assertSessionHas('sukses');

        $this->assertGreaterThan(0, AmiChecklistButir::whereNull('periode_id')->count());

        // Hapus butir.
        $this->actingAs($admin)->delete(route('ami.checklist.destroy', $butir))
            ->assertRedirect(route('ami.checklist.index'));
        $this->assertDatabaseMissing('ami_checklist_butir', ['id' => $butir->id]);

        // Instrumen AMI lama tetap berjalan.
        $this->actingAs($admin)->post(route('ami.instrumen.store'), [
            'periode_id' => $periodeA->id,
            'standar_id' => $standar->id,
            'pertanyaan' => 'Pertanyaan instrumen lama',
            'bobot' => 1,
            'jawaban' => 'sebagian',
            'dasar_hukum' => 'Pedoman SPMI 2026',
        ])->assertRedirect(route('ami.instrumen.index'));

        $instrumen = AmiInstrumen::where('pertanyaan', 'Pertanyaan instrumen lama')->firstOrFail();
        $this->assertSame('Sebagian Sesuai', $instrumen->label_jawaban);
        $this->assertSame(0.5, $instrumen->nilai);
        $this->assertSame('Pedoman SPMI 2026', $instrumen->dasar_hukum);
    }

    public function test_hak_akses_modul_fleksibel(): void
    {
        $admin = $this->adminSpmi();
        $superAdmin = $this->pengguna('super_admin');
        $adminAkademik = $this->pengguna('admin_akademik');
        $master = MasterMutu::where('jenis', 'kelompok_standar')->where('kode', 'snp-1')->firstOrFail();
        $templat = SpmiTemplat::firstOrCreate(['nama' => 'Templat Uji Akses', 'is_bawaan' => true], [
            'jenis' => 'master',
            'data' => ['items' => []],
        ]);

        // Admin lain hanya baca.
        foreach (['spmi.master.index', 'spmi.templat.index', 'ami.checklist.index', 'spmi.impor.index'] as $rute) {
            $this->actingAs($adminAkademik)->get(route($rute))->assertOk();
        }

        $this->actingAs($adminAkademik)->get(route('spmi.master.create'))->assertForbidden();
        $this->actingAs($adminAkademik)->post(route('spmi.master.store'), [
            'jenis' => 'kelompok_standar', 'kode' => 'x', 'nama' => 'X',
        ])->assertForbidden();
        $this->actingAs($adminAkademik)->put(route('spmi.master.update', $master), [
            'jenis' => 'kelompok_standar', 'kode' => 'snp-1', 'nama' => 'X',
        ])->assertForbidden();
        $this->actingAs($adminAkademik)->delete(route('spmi.master.destroy', $master))->assertForbidden();
        $this->actingAs($adminAkademik)->post(route('spmi.templat.muat', $templat))->assertForbidden();
        $this->actingAs($adminAkademik)->delete(route('spmi.templat.destroy', $templat))->assertForbidden();
        $this->actingAs($adminAkademik)->get(route('ami.checklist.create'))->assertForbidden();
        $this->actingAs($adminAkademik)->post(route('ami.checklist.store'), [
            'pertanyaan' => 'X', 'jenis_jawaban' => 'teks', 'bobot' => 1,
        ])->assertForbidden();
        $this->actingAs($adminAkademik)->post(route('spmi.impor.proses', 'master'), [])->assertForbidden();

        // Dosen dan mahasiswa tetap 403 di halaman admin baru.
        foreach ([$this->pengguna('dosen'), $this->pengguna('mahasiswa')] as $pengguna) {
            foreach (['spmi.master.index', 'spmi.templat.index', 'ami.checklist.index', 'spmi.impor.index'] as $rute) {
                $this->actingAs($pengguna)->get(route($rute))->assertForbidden();
            }
            $this->actingAs($pengguna)->get(route('spmi.ekspor-ringkas.json'))->assertForbidden();
            $this->actingAs($pengguna)->get(route('spmi.ekspor', ['master', 'csv']))->assertForbidden();
        }

        // Super admin dan admin SPMI boleh mengelola.
        $this->actingAs($superAdmin)->post(route('spmi.master.store'), [
            'jenis' => 'kategori_temuan',
            'kode' => 'kritis',
            'nama' => 'Kritis',
            'is_aktif' => 1,
        ])->assertRedirect(route('spmi.master.index'));
        $this->assertDatabaseHas('spmi_master_acuan', ['jenis' => 'kategori_temuan', 'kode' => 'kritis']);

        $this->actingAs($admin)->post(route('spmi.master.store'), [
            'jenis' => 'kategori_temuan',
            'kode' => 'berat',
            'nama' => 'Berat',
            'is_aktif' => 1,
        ])->assertRedirect(route('spmi.master.index'));
        $this->assertDatabaseHas('spmi_master_acuan', ['jenis' => 'kategori_temuan', 'kode' => 'berat']);
    }

    public function test_ekspor_ringkas_csv_dan_json(): void
    {
        $admin = $this->adminSpmi();
        $this->buatFakultas('FT');
        $this->buatProdi('TI');
        $this->buatStandar('SNP-RINGKAS', ['dasar_hukum' => 'Permendiktisaintek 39/2025']);

        $this->actingAs($admin)->get(route('spmi.ekspor-ringkas.csv'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $respons = $this->actingAs($admin)->get(route('spmi.ekspor-ringkas.json'));
        $respons->assertOk();
        $json = $respons->json();

        $this->assertArrayHasKey('institusi', $json);
        $this->assertArrayHasKey('standar', $json);
        $this->assertArrayHasKey('akreditasi', $json);
        $this->assertArrayHasKey('master_acuan', $json);
        $this->assertStringContainsString('belum merupakan API resmi PDDikti', $json['catatan']);
        $this->assertSame('SNP-RINGKAS', $json['standar'][0]['kode']);
        $this->assertSame('Permendiktisaintek 39/2025', $json['standar'][0]['dasar_hukum']);
    }

    public function test_seeder_fleksibel_idempoten(): void
    {
        $this->seed(SpmiSeeder::class);
        $this->seed(SpmiFleksibelSeeder::class);

        $this->assertGreaterThanOrEqual(count(MasterMutu::dataAwal()), MasterMutu::count());
        $this->assertGreaterThanOrEqual(6, SpmiTemplat::where('is_bawaan', true)->count());
        $this->assertGreaterThan(0, AmiChecklistButir::count());
        $this->assertNotNull(SpmiStandar::whereNotNull('dasar_hukum')->first());
        $this->assertNotNull(SpmiDokumen::whereNotNull('dasar_hukum')->first());

        $jumlahMaster = MasterMutu::count();
        $jumlahTemplat = SpmiTemplat::count();
        $jumlahButir = AmiChecklistButir::count();

        $this->seed(SpmiFleksibelSeeder::class);

        $this->assertSame($jumlahMaster, MasterMutu::count());
        $this->assertSame($jumlahTemplat, SpmiTemplat::count());
        $this->assertSame($jumlahButir, AmiChecklistButir::count());
    }
}
