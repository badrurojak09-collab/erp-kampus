<?php

namespace Tests\Feature;

use App\Models\Kuis;
use App\Models\KuisPercobaan;
use App\Models\KuisPilihan;
use App\Models\KuisSoal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class LmsKuisTest extends TestCase
{
    use MembuatDataSiakad;
    use RefreshDatabase;

    public function test_dosen_membuat_kuis_dan_soal(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $this->actingAs($dosenUser)
            ->post(route('lms.kuis.store', $kelas), [
                'judul' => 'Kuis 1',
                'status' => 'terbit',
                'max_percobaan' => 1,
                'durasi_menit' => 10,
                'tampilkan_nilai' => 1,
            ])
            ->assertRedirect(route('lms.kelas.show', $kelas));

        $kuis = Kuis::first();
        $this->assertNotNull($kuis);

        $this->actingAs($dosenUser)
            ->post(route('lms.kuis.soal.store', [$kelas, $kuis]), [
                'jenis' => 'pg',
                'pertanyaan' => 'Ibu kota Indonesia?',
                'bobot' => 2,
                'pilihan_teks' => "Jakarta\nBandung",
                'benar' => 0,
            ])
            ->assertRedirect(route('lms.kuis.show', [$kelas, $kuis]));

        $this->actingAs($dosenUser)
            ->post(route('lms.kuis.soal.store', [$kelas, $kuis]), [
                'jenis' => 'isian',
                'pertanyaan' => '2 + 2 =',
                'bobot' => 1,
                'jawaban_isian' => "4\nempat",
            ])
            ->assertRedirect(route('lms.kuis.show', [$kelas, $kuis]));

        $this->assertSame(2, $kuis->soal()->count());
    }

    public function test_autosave_dan_selesai_menghitung_nilai(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $kuis = $this->buatKuis($kelas, $dosenUser);

        $soalPg = $kuis->soal()->where('jenis', 'pg')->first();
        $soalIsian = $kuis->soal()->where('jenis', 'isian')->first();
        $pilihanBenar = $soalPg->pilihan()->where('benar', true)->first();

        $this->actingAs($mahasiswaUser)
            ->post(route('lms.kuis.mulai', $kuis))
            ->assertRedirect();

        $percobaan = KuisPercobaan::first();
        $this->assertNotNull($percobaan);

        $this->actingAs($mahasiswaUser)
            ->post(route('lms.kuis.jawab', [$kuis, $percobaan]), [
                'soal_id' => $soalPg->id,
                'pilihan_id' => $pilihanBenar->id,
            ])
            ->assertJson(['ok' => true]);

        $this->actingAs($mahasiswaUser)
            ->post(route('lms.kuis.jawab', [$kuis, $percobaan]), [
                'soal_id' => $soalIsian->id,
                'jawaban' => 'salah',
            ])
            ->assertJson(['ok' => true]);

        $this->actingAs($mahasiswaUser)
            ->post(route('lms.kuis.selesai', [$kuis, $percobaan]))
            ->assertRedirect(route('lms.kuis.hasil', [$kuis, $percobaan]));

        $percobaan->refresh();
        $this->assertNotNull($percobaan->selesai_at);
        $this->assertSame('66.7', (string) $percobaan->nilai);
    }

    public function test_percobaan_kedua_ditolak_bila_maksimal_satu(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $kuis = $this->buatKuis($kelas, $dosenUser);

        $this->actingAs($mahasiswaUser)->post(route('lms.kuis.mulai', $kuis))->assertRedirect();
        $percobaan = KuisPercobaan::first();
        $this->actingAs($mahasiswaUser)->post(route('lms.kuis.selesai', [$kuis, $percobaan]))->assertRedirect();

        $this->actingAs($mahasiswaUser)
            ->post(route('lms.kuis.mulai', $kuis))
            ->assertRedirect(route('lms.kuis.show', [$kelas, $kuis]));

        $this->assertSame(1, KuisPercobaan::count());
    }

    public function test_mahasiswa_lain_ditolak(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $kuis = $this->buatKuis($kelas, $dosenUser);

        $prodi = $kelas->mataKuliah->prodi;
        $mahasiswaLain = $this->buatMahasiswa($prodi);
        $userLain = $this->akunUntukMahasiswa($mahasiswaLain);

        $this->actingAs($userLain)->get(route('lms.kuis.show', [$kelas, $kuis]))->assertForbidden();
    }

    public function test_kunci_jawaban_tidak_bocor_sebelum_selesai(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $kuis = $this->buatKuis($kelas, $dosenUser);

        $this->actingAs($mahasiswaUser)->post(route('lms.kuis.mulai', $kuis))->assertRedirect();
        $percobaan = KuisPercobaan::first();

        $response = $this->actingAs($mahasiswaUser)
            ->get(route('lms.kuis.kerjakan', [$kuis, $percobaan]));

        $response->assertOk();
        $response->assertDontSee('kunci');
    }

    public function test_rekap_dan_ekspor_dapat_diakses_dosen(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $kuis = $this->buatKuis($kelas, $dosenUser);

        $this->actingAs($dosenUser)
            ->get(route('lms.kuis.rekap', [$kelas, $kuis]))
            ->assertOk();

        $this->actingAs($dosenUser)
            ->get(route('lms.kuis.rekap.csv', [$kelas, $kuis]))
            ->assertOk();

        $this->actingAs($dosenUser)
            ->get(route('lms.kuis.rekap.xlsx', [$kelas, $kuis]))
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

    private function buatKuis($kelas, $dosenUser): Kuis
    {
        $kuis = Kuis::create([
            'kelas_id' => $kelas->id,
            'judul' => 'Kuis Test',
            'status' => 'terbit',
            'max_percobaan' => 1,
            'durasi_menit' => 10,
            'tampilkan_nilai' => true,
            'created_by' => $dosenUser->id,
        ]);

        $soalPg = KuisSoal::create([
            'kuis_id' => $kuis->id,
            'jenis' => 'pg',
            'pertanyaan' => 'Ibu kota?',
            'bobot' => 2,
            'urutan' => 1,
        ]);
        KuisPilihan::create(['soal_id' => $soalPg->id, 'teks' => 'Jakarta', 'benar' => true, 'urutan' => 0]);
        KuisPilihan::create(['soal_id' => $soalPg->id, 'teks' => 'Bandung', 'benar' => false, 'urutan' => 1]);

        $soalIsian = KuisSoal::create([
            'kuis_id' => $kuis->id,
            'jenis' => 'isian',
            'pertanyaan' => '2 + 2 =',
            'bobot' => 1,
            'urutan' => 2,
        ]);
        KuisPilihan::create(['soal_id' => $soalIsian->id, 'teks' => '4', 'benar' => true, 'urutan' => 0]);

        return $kuis;
    }
}
