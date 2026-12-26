<?php

namespace Tests\Feature;

use App\Models\PengumpulanTugas;
use App\Models\Tugas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class LmsTugasTest extends TestCase
{
    use MembuatDataSiakad;
    use RefreshDatabase;

    public function test_dosen_membuat_tugas_dan_mahasiswa_mengumpulkan(): void
    {
        Storage::fake('unggahan');

        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $this->actingAs($dosenUser)
            ->post(route('lms.tugas.store', $kelas), [
                'judul' => 'Tugas 1',
                'status' => 'terbit',
                'nilai_maksimal' => 100,
                'tenggat_at' => now()->addDays(3)->format('Y-m-d H:i'),
                'file' => UploadedFile::fake()->create('soal.pdf', 50, 'application/pdf'),
            ])
            ->assertRedirect(route('lms.kelas.show', $kelas));

        $tugas = Tugas::first();
        $this->assertNotNull($tugas);

        $this->actingAs($mahasiswaUser)
            ->post(route('lms.tugas.kumpul', $tugas), [
                'catatan' => 'Jawaban saya',
                'file' => UploadedFile::fake()->create('jawaban.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirect(route('lms.tugas.show', [$kelas, $tugas]));

        $pengumpulan = PengumpulanTugas::first();
        $this->assertNotNull($pengumpulan);
        $this->assertFalse($pengumpulan->terlambat);
        $this->assertTrue(Storage::disk('unggahan')->exists($pengumpulan->file_path));
    }

    public function test_kirim_ulang_memperbarui_pengumpulan(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $tugas = Tugas::create([
            'kelas_id' => $kelas->id,
            'judul' => 'Tugas 2',
            'status' => 'terbit',
            'nilai_maksimal' => 100,
            'tenggat_at' => now()->addDays(2),
        ]);

        $this->actingAs($mahasiswaUser)
            ->post(route('lms.tugas.kumpul', $tugas), ['catatan' => 'Versi 1'])
            ->assertRedirect();

        $this->actingAs($mahasiswaUser)
            ->post(route('lms.tugas.kumpul', $tugas), ['catatan' => 'Versi 2'])
            ->assertRedirect();

        $this->assertSame(1, PengumpulanTugas::count());
        $this->assertSame('Versi 2', PengumpulanTugas::first()->catatan);
    }

    public function test_pengumpulan_setelah_tenggat_ditandai_terlambat(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $tugas = Tugas::create([
            'kelas_id' => $kelas->id,
            'judul' => 'Tugas 3',
            'status' => 'terbit',
            'nilai_maksimal' => 100,
            'tenggat_at' => now()->subHour(),
        ]);

        $this->actingAs($mahasiswaUser)
            ->post(route('lms.tugas.kumpul', $tugas), ['catatan' => 'Terlambat'])
            ->assertRedirect();

        $this->assertTrue(PengumpulanTugas::first()->terlambat);
    }

    public function test_mahasiswa_lain_ditolak(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $tugas = Tugas::create([
            'kelas_id' => $kelas->id,
            'judul' => 'Tugas 4',
            'status' => 'terbit',
            'nilai_maksimal' => 100,
        ]);

        $prodi = $kelas->mataKuliah->prodi;
        $mahasiswaLain = $this->buatMahasiswa($prodi);
        $userLain = $this->akunUntukMahasiswa($mahasiswaLain);

        $this->actingAs($userLain)->get(route('lms.tugas.show', [$kelas, $tugas]))->assertForbidden();
        $this->actingAs($userLain)->post(route('lms.tugas.kumpul', $tugas), ['catatan' => 'X'])->assertForbidden();
    }

    public function test_dosen_menilai_dan_mahasiswa_melihat_nilai(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $tugas = Tugas::create([
            'kelas_id' => $kelas->id,
            'judul' => 'Tugas 5',
            'status' => 'terbit',
            'nilai_maksimal' => 100,
        ]);

        $pengumpulan = PengumpulanTugas::create([
            'tugas_id' => $tugas->id,
            'mahasiswa_id' => $mahasiswaUser->mahasiswa->id,
            'catatan' => 'Jawab',
            'submitted_at' => now(),
        ]);

        $this->actingAs($dosenUser)
            ->post(route('lms.tugas.nilai', [$kelas, $tugas, $pengumpulan]), [
                'nilai' => 85,
                'umpan_balik' => 'Bagus',
            ])
            ->assertRedirect(route('lms.tugas.show', [$kelas, $tugas]));

        $pengumpulan->refresh();
        $this->assertSame(85, $pengumpulan->nilai);
        $this->assertSame('Bagus', $pengumpulan->umpan_balik);

        $this->actingAs($mahasiswaUser)
            ->get(route('lms.tugas.show', [$kelas, $tugas]))
            ->assertOk()
            ->assertSee('85')
            ->assertSee('Bagus');
    }

    public function test_unduh_lampiran_soal_dan_jawaban(): void
    {
        Storage::fake('unggahan');

        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $tugas = Tugas::create([
            'kelas_id' => $kelas->id,
            'judul' => 'Tugas 6',
            'status' => 'terbit',
            'nilai_maksimal' => 100,
            'file_path' => 'lms/tugas/soal.pdf',
            'file_nama' => 'soal.pdf',
            'file_mime' => 'application/pdf',
        ]);
        Storage::disk('unggahan')->put('lms/tugas/soal.pdf', 'isi soal');

        $pengumpulan = PengumpulanTugas::create([
            'tugas_id' => $tugas->id,
            'mahasiswa_id' => $mahasiswaUser->mahasiswa->id,
            'submitted_at' => now(),
            'file_path' => 'lms/tugas/jawaban.pdf',
            'file_nama' => 'jawaban.pdf',
            'file_mime' => 'application/pdf',
        ]);
        Storage::disk('unggahan')->put('lms/tugas/jawaban.pdf', 'isi jawaban');

        $this->actingAs($mahasiswaUser)
            ->get(route('lms.tugas.soal.unduh', $tugas))
            ->assertOk();

        $this->actingAs($dosenUser)
            ->get(route('lms.pengumpulan.unduh', $pengumpulan))
            ->assertOk();

        $this->actingAs($mahasiswaUser)
            ->get(route('lms.pengumpulan.unduh', $pengumpulan))
            ->assertOk();
    }

    public function test_rekap_dapat_diakses_dosen(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $tugas = Tugas::create([
            'kelas_id' => $kelas->id,
            'judul' => 'Tugas 7',
            'status' => 'terbit',
            'nilai_maksimal' => 100,
        ]);

        $this->actingAs($dosenUser)
            ->get(route('lms.tugas.rekap', [$kelas, $tugas]))
            ->assertOk();

        $this->actingAs($dosenUser)
            ->get(route('lms.tugas.rekap.csv', [$kelas, $tugas]))
            ->assertOk();

        $this->actingAs($dosenUser)
            ->get(route('lms.tugas.rekap.xlsx', [$kelas, $tugas]))
            ->assertOk();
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
}
