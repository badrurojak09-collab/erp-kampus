<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use App\Models\PresensiPegawai;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\MembuatDataKeuangan;
use Tests\MembuatDataSiakad;
use Tests\Support\MembacaPdf;
use Tests\TestCase;

class EksporCetakTest extends TestCase
{
    use MembacaPdf;
    use MembuatDataKeuangan;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private function isiCsv($respons): string
    {
        $respons->assertOk();
        $this->assertInstanceOf(StreamedResponse::class, $respons->baseResponse);

        return $respons->streamedContent();
    }

    public function test_csv_daftar_mahasiswa_dan_filter_prodi(): void
    {
        $prodiTi = $this->buatProdi('TI');
        $prodiSi = $this->buatProdi('SI');
        $this->buatMahasiswa($prodiTi, ['nim' => '2026TI001', 'nama' => 'Andi TI']);
        $this->buatMahasiswa($prodiSi, ['nim' => '2026SI001', 'nama' => 'Citra SI']);

        $admin = $this->pengguna('admin_akademik');

        $isi = $this->isiCsv($this->actingAs($admin)->get(route('mahasiswa.csv')));
        $this->assertStringContainsString('NIM;Nama;"Program Studi"', $isi);
        $this->assertStringContainsString('2026TI001', $isi);
        $this->assertStringContainsString('2026SI001', $isi);

        $isiProdi = $this->isiCsv($this->actingAs($admin)->get(route('mahasiswa.csv', ['prodi' => $prodiTi->id])));
        $this->assertStringContainsString('2026TI001', $isiProdi);
        $this->assertStringNotContainsString('2026SI001', $isiProdi);

        $this->actingAs($this->pengguna('dosen'))
            ->get(route('mahasiswa.csv'))
            ->assertForbidden();
    }

    public function test_csv_daftar_pegawai_dan_pembatasan_operator_prodi(): void
    {
        $prodiTi = $this->buatProdi('TI');
        $prodiSi = $this->buatProdi('SI');

        Pegawai::create(['nip' => '198001012005011001', 'nama' => 'Pegawai TI', 'prodi_id' => $prodiTi->id, 'jenis_kelamin' => 'L', 'tanggal_lahir' => '1980-01-01', 'tanggal_masuk' => '2020-01-01', 'status_kepegawaian' => 'tetap']);
        Pegawai::create(['nip' => '198001012005011002', 'nama' => 'Pegawai SI', 'prodi_id' => $prodiSi->id, 'jenis_kelamin' => 'P', 'tanggal_lahir' => '1985-02-02', 'tanggal_masuk' => '2021-01-01', 'status_kepegawaian' => 'kontrak']);

        $adminSdm = $this->pengguna('admin_sdm');
        $isi = $this->isiCsv($this->actingAs($adminSdm)->get(route('sdm.pegawai.csv')));
        $this->assertStringContainsString('NIP;Nama;"Unit Kerja"', $isi);
        $this->assertStringContainsString('Pegawai TI', $isi);
        $this->assertStringContainsString('Pegawai SI', $isi);

        $operator = $this->pengguna('operator_prodi');
        $operator->update(['prodi_id' => $prodiTi->id]);

        $isiOperator = $this->isiCsv($this->actingAs($operator)->get(route('sdm.pegawai.csv')));
        $this->assertStringContainsString('Pegawai TI', $isiOperator);
        $this->assertStringNotContainsString('Pegawai SI', $isiOperator);
    }

    public function test_csv_dan_cetak_honor(): void
    {
        $prodi = $this->buatProdi('TI');
        $tahun = $this->buatTahunAkademik();
        $dosen = $this->buatDosen($prodi, '0512038577');
        $dosen->update(['nama' => 'Dosen Honor Uji']);
        $mk = $this->buatMataKuliah($prodi);
        $this->buatKelas($mk, $tahun, $dosen);

        $adminSdm = $this->pengguna('admin_sdm');

        $isi = $this->isiCsv($this->actingAs($adminSdm)->get(route('sdm.honor.csv', ['tahun_akademik_id' => $tahun->id])));
        $this->assertStringContainsString('NIDN;Nama;Prodi', $isi);
        $this->assertStringContainsString('0512038577', $isi);
        $this->assertStringContainsString('Dosen Honor Uji', $isi);

        $teksHonor = $this->teksPdf($this->assertBerkasPdf($this->actingAs($adminSdm)->get(route('sdm.honor.cetak', ['tahun_akademik_id' => $tahun->id]))));
        $this->assertStringContainsString('Laporan Honor Mengajar', $teksHonor);
        $this->assertStringContainsString('Dosen Honor Uji', $teksHonor);
        $this->assertBerkasPdf($this->actingAs($adminSdm)->get(route('sdm.honor.pdf', ['tahun_akademik_id' => $tahun->id])), true);
    }

    public function test_csv_rekap_presensi(): void
    {
        $pegawai = Pegawai::create(['nip' => '198001012005011009', 'nama' => 'Pegawai Presensi Uji', 'jenis_kelamin' => 'L', 'tanggal_lahir' => '1980-01-01', 'tanggal_masuk' => '2020-01-01', 'status_kepegawaian' => 'tetap']);

        PresensiPegawai::create(['pegawai_id' => $pegawai->id, 'tanggal' => now()->toDateString(), 'status' => 'hadir', 'jam_masuk' => '07:30', 'jam_pulang' => '16:00']);
        PresensiPegawai::create(['pegawai_id' => $pegawai->id, 'tanggal' => now()->subDay()->toDateString(), 'status' => 'telat', 'jam_masuk' => '08:30', 'jam_pulang' => '16:00']);

        $isi = $this->isiCsv($this->actingAs($this->pengguna('admin_sdm'))->get(route('sdm.presensi.csv', ['bulan' => now()->format('Y-m')])));
        $this->assertStringContainsString('NIP;Nama;"Unit Kerja"', $isi);
        $this->assertStringContainsString('Pegawai Presensi Uji', $isi);
    }

    public function test_cetak_dan_csv_pembayaran_laporan_keuangan(): void
    {
        $admin = $this->adminKeuangan();

        $isi = $this->isiCsv($this->actingAs($admin)->get(route('keuangan.laporan.pembayaran-csv')));
        $this->assertStringContainsString('Tanggal;"Nomor Kuitansi";NIM', $isi);

        $teksLaporan = $this->teksPdf($this->assertBerkasPdf($this->actingAs($admin)->get(route('keuangan.laporan.cetak'))));
        $this->assertStringContainsString('Laporan Keuangan', $teksLaporan);
        $this->assertStringContainsString('Total Penerimaan', $teksLaporan);
        $this->assertStringContainsString('Total Tunggakan', $teksLaporan);
        $this->assertBerkasPdf($this->actingAs($admin)->get(route('keuangan.laporan.pdf')), true);

        $this->actingAs($this->pengguna('mahasiswa'))
            ->get(route('keuangan.laporan.cetak'))
            ->assertForbidden();
    }
}
