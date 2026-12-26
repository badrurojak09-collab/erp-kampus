<?php

namespace Tests\Feature;

use App\Models\PengaturanSistem;
use App\Models\PengumpulanTugas;
use App\Models\Skripsi;
use App\Models\Tugas;
use App\Services\KemiripanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\MembuatDataSiakad;
use Tests\TestCase;
use ZipArchive;

class KemiripanTest extends TestCase
{
    use MembuatDataSiakad;
    use RefreshDatabase;

    public function test_ekstraksi_docx_dan_txt(): void
    {
        Storage::fake('unggahan');

        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();
        $prodi = $kelas->mataKuliah->prodi;
        $tugas = Tugas::create(['kelas_id' => $kelas->id, 'judul' => 'Tugas Ekstrak', 'status' => 'terbit', 'nilai_maksimal' => 100]);

        $docx = $this->buatDocx('Teks dokumen docx untuk uji ekstraksi.');
        Storage::disk('unggahan')->put('jawaban.docx', $docx);

        $mahasiswa2 = $this->buatMahasiswa($prodi);
        $pengumpulanDocx = PengumpulanTugas::create([
            'tugas_id' => $tugas->id,
            'mahasiswa_id' => $mahasiswaUser->mahasiswa->id,
            'submitted_at' => now(),
            'file_path' => 'jawaban.docx',
            'file_nama' => 'jawaban.docx',
            'file_mime' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ]);

        $hasilDocx = app(KemiripanService::class)->ekstrakPengumpulan($pengumpulanDocx);
        $this->assertSame('berhasil', $hasilDocx['status']);
        $this->assertStringContainsString('Teks dokumen docx', (string) $hasilDocx['teks']);

        Storage::disk('unggahan')->put('jawaban.txt', 'Teks dokumen txt untuk uji ekstraksi.');
        $pengumpulanTxt = PengumpulanTugas::create([
            'tugas_id' => $tugas->id,
            'mahasiswa_id' => $mahasiswa2->id,
            'submitted_at' => now(),
            'file_path' => 'jawaban.txt',
            'file_nama' => 'jawaban.txt',
            'file_mime' => 'text/plain',
        ]);

        $hasilTxt = app(KemiripanService::class)->ekstrakPengumpulan($pengumpulanTxt);
        $this->assertSame('berhasil', $hasilTxt['status']);
        $this->assertStringContainsString('Teks dokumen txt', (string) $hasilTxt['teks']);
    }

    public function test_kemiripan_identik_tinggi_dan_berbeda_rendah(): void
    {
        Storage::fake('unggahan');

        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();
        $prodi = $kelas->mataKuliah->prodi;
        $mahasiswaLain = $this->buatMahasiswa($prodi);
        $userLain = $this->akunUntukMahasiswa($mahasiswaLain);

        $tugas = Tugas::create(['kelas_id' => $kelas->id, 'judul' => 'Tugas Sim', 'status' => 'terbit', 'nilai_maksimal' => 100]);

        $teksIdentik = str_repeat('Ini adalah kalimat uji kemiripan dokumen tugas. ', 20);
        Storage::disk('unggahan')->put('a.txt', $teksIdentik);
        Storage::disk('unggahan')->put('b.txt', $teksIdentik);

        $pengumpulanA = PengumpulanTugas::create([
            'tugas_id' => $tugas->id,
            'mahasiswa_id' => $mahasiswaUser->mahasiswa->id,
            'submitted_at' => now(),
            'file_path' => 'a.txt',
            'file_nama' => 'a.txt',
            'file_mime' => 'text/plain',
        ]);
        PengumpulanTugas::create([
            'tugas_id' => $tugas->id,
            'mahasiswa_id' => $mahasiswaLain->id,
            'submitted_at' => now(),
            'file_path' => 'b.txt',
            'file_nama' => 'b.txt',
            'file_mime' => 'text/plain',
        ]);

        $cekIdentik = app(KemiripanService::class)->cekPengumpulan($pengumpulanA, $dosenUser);
        $this->assertSame('berhasil', $cekIdentik->status_ekstraksi);
        $this->assertGreaterThanOrEqual(90, (float) $cekIdentik->persentase);

        // Berbeda.
        $mahasiswa3 = $this->buatMahasiswa($prodi);
        Storage::disk('unggahan')->put('c.txt', str_repeat('Topik lain sama sekali tentang olahraga dan musik. ', 20));
        $pengumpulanC = PengumpulanTugas::create([
            'tugas_id' => $tugas->id,
            'mahasiswa_id' => $mahasiswa3->id,
            'submitted_at' => now(),
            'file_path' => 'c.txt',
            'file_nama' => 'c.txt',
            'file_mime' => 'text/plain',
        ]);

        $cekBeda = app(KemiripanService::class)->cekPengumpulan($pengumpulanC, $dosenUser);
        $this->assertSame('berhasil', $cekBeda->status_ekstraksi);
        $this->assertLessThan(30, (float) $cekBeda->persentase);
    }

    public function test_ambang_dari_pengaturan_sistem(): void
    {
        PengaturanSistem::aktif()->update(['ambang_kemiripan_tugas' => 10]);
        $this->assertSame(10, PengaturanSistem::ambangKemiripanTugas());
    }

    public function test_dosen_lain_ditolak(): void
    {
        Storage::fake('unggahan');

        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();
        $prodi = $kelas->mataKuliah->prodi;
        $dosenLain = $this->buatDosen($prodi, '0999999999');
        $userLain = $this->akunUntukDosen($dosenLain);

        $tugas = Tugas::create(['kelas_id' => $kelas->id, 'judul' => 'Tugas 403', 'status' => 'terbit', 'nilai_maksimal' => 100]);
        $pengumpulan = PengumpulanTugas::create([
            'tugas_id' => $tugas->id,
            'mahasiswa_id' => $mahasiswaUser->mahasiswa->id,
            'submitted_at' => now(),
        ]);

        $this->actingAs($userLain)
            ->post(route('lms.tugas.cek-kemiripan', [$kelas, $tugas, $pengumpulan]))
            ->assertForbidden();
    }

    public function test_mahasiswa_tidak_bisa_cek_dan_tidak_melihat_sumber(): void
    {
        Storage::fake('unggahan');

        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();
        $tugas = Tugas::create(['kelas_id' => $kelas->id, 'judul' => 'Tugas Mhs', 'status' => 'terbit', 'nilai_maksimal' => 100]);
        $pengumpulan = PengumpulanTugas::create([
            'tugas_id' => $tugas->id,
            'mahasiswa_id' => $mahasiswaUser->mahasiswa->id,
            'submitted_at' => now(),
        ]);

        $this->actingAs($mahasiswaUser)
            ->post(route('lms.tugas.cek-kemiripan', [$kelas, $tugas, $pengumpulan]))
            ->assertForbidden();

        $this->actingAs($mahasiswaUser)
            ->get(route('lms.tugas.show', [$kelas, $tugas]))
            ->assertOk()
            ->assertDontSee('Cek Kemiripan');
    }

    public function test_rekap_kolom_dan_ekspor(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();
        $tugas = Tugas::create(['kelas_id' => $kelas->id, 'judul' => 'Tugas Rekap', 'status' => 'terbit', 'nilai_maksimal' => 100]);

        $this->actingAs($dosenUser)
            ->get(route('lms.tugas.rekap', [$kelas, $tugas]))
            ->assertOk()
            ->assertSee('Kemiripan');

        $this->actingAs($dosenUser)
            ->get(route('lms.tugas.rekap', [$kelas, $tugas, 'filter' => 'perlu_dicek']))
            ->assertOk();

        $this->actingAs($dosenUser)
            ->get(route('lms.tugas.rekap.csv', [$kelas, $tugas]))
            ->assertOk();

        $this->actingAs($dosenUser)
            ->get(route('lms.tugas.rekap.xlsx', [$kelas, $tugas]))
            ->assertOk();
    }

    public function test_cek_skripsi(): void
    {
        Storage::fake('unggahan');

        $prodi = $this->buatProdi();
        $dosen = $this->buatDosen($prodi);
        $dosenUser = $this->akunUntukDosen($dosen);
        $mahasiswa = $this->buatMahasiswa($prodi);
        $tahun = $this->buatTahunAkademik(true);

        Storage::disk('unggahan')->put('revisi.txt', 'Teks revisi final skripsi untuk uji kemiripan.');

        $skripsi = Skripsi::create([
            'mahasiswa_id' => $mahasiswa->id,
            'tahun_akademik_id' => $tahun->id,
            'judul' => 'Skripsi Uji',
            'dosen_pembimbing1_id' => $dosen->id,
            'status' => 'selesai',
            'tanggal_pengajuan' => now()->toDateString(),
            'file_revisi_final' => 'revisi.txt',
        ]);

        $cek = app(KemiripanService::class)->cekSkripsi($skripsi, $dosenUser);
        $this->assertSame('berhasil', $cek->status_ekstraksi);

        $this->actingAs($dosenUser)
            ->post(route('skripsi.cek-kemiripan', $skripsi))
            ->assertRedirect(route('skripsi.show', $skripsi));
    }

    private function siapkanKelas(): array
    {
        $prodi = $this->buatProdi();
        $dosen = $this->buatDosen($prodi);
        $dosenUser = $this->akunUntukDosen($dosen);
        $tahun = $this->buatTahunAkademik(true);
        $mk = $this->buatMataKuliah($prodi);
        $kelas = $this->buatKelas($mk, $tahun, $dosen);
        $mahasiswa = $this->buatMahasiswa($prodi);
        $mahasiswaUser = $this->akunUntukMahasiswa($mahasiswa);
        $this->krsDisetujui($mahasiswa, $tahun, [$kelas]);

        return [$kelas, $dosenUser, $mahasiswaUser];
    }

    private function buatDocx(string $teks): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'docx');
        $zip = new ZipArchive;
        $zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>'.htmlspecialchars($teks).'</w:t></w:r></w:p></w:body></w:document>');
        $zip->close();
        $konten = (string) file_get_contents($tmp);
        @unlink($tmp);

        return $konten;
    }
}
