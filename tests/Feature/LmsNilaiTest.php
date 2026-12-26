<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\KomponenNilai;
use App\Models\Kuis;
use App\Models\KuisPercobaan;
use App\Models\KuisPilihan;
use App\Models\KuisSoal;
use App\Models\LmsNilaiPemetaan;
use App\Models\Nilai;
use App\Models\PengumpulanTugas;
use App\Models\PresensiSesi;
use App\Models\Tugas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class LmsNilaiTest extends TestCase
{
    use MembuatDataSiakad;
    use RefreshDatabase;

    public function test_pemetaan_tersimpan(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();
        $komponen = $kelas->komponenNilai()->where('nama', 'Tugas')->first();

        $this->actingAs($dosenUser)
            ->post(route('lms.nilai.pemetaan.store', [$kelas, $komponen]), [
                'sumber' => 'tugas',
                'tugas_ids_text' => '',
            ])
            ->assertRedirect(route('lms.nilai.index', $kelas));

        $this->assertDatabaseHas('lms_nilai_pemetaan', [
            'komponen_nilai_id' => $komponen->id,
            'sumber' => 'tugas',
        ]);
    }

    public function test_pratinjau_rata_rata_tugas(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $tugas = Tugas::create(['kelas_id' => $kelas->id, 'judul' => 'T1', 'status' => 'terbit', 'nilai_maksimal' => 100]);
        PengumpulanTugas::create([
            'tugas_id' => $tugas->id,
            'mahasiswa_id' => $mahasiswaUser->mahasiswa->id,
            'nilai' => 80,
            'submitted_at' => now(),
        ]);

        $komponen = $kelas->komponenNilai()->where('nama', 'Tugas')->first();
        LmsNilaiPemetaan::create([
            'kelas_id' => $kelas->id,
            'komponen_nilai_id' => $komponen->id,
            'sumber' => 'tugas',
            'tugas_ids' => [$tugas->id],
        ]);

        $this->actingAs($dosenUser)
            ->get(route('lms.nilai.pratinjau', [$kelas, $komponen]))
            ->assertOk()
            ->assertSee('80');
    }

    public function test_pratinjau_kuis_terbaik(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $kuis = Kuis::create(['kelas_id' => $kelas->id, 'judul' => 'K1', 'status' => 'terbit', 'max_percobaan' => 1]);
        $soal = KuisSoal::create(['kuis_id' => $kuis->id, 'jenis' => 'pg', 'pertanyaan' => 'Q', 'bobot' => 1, 'urutan' => 1]);
        $pilihan = KuisPilihan::create(['soal_id' => $soal->id, 'teks' => 'A', 'benar' => true, 'urutan' => 0]);
        KuisPercobaan::create([
            'kuis_id' => $kuis->id,
            'mahasiswa_id' => $mahasiswaUser->mahasiswa->id,
            'mulai_at' => now()->subMinutes(10),
            'batas_at' => now()->addMinutes(10),
            'selesai_at' => now(),
            'nilai' => 90,
            'status' => 'selesai',
        ]);

        $komponen = KomponenNilai::create(['kelas_id' => $kelas->id, 'nama' => 'Kuis', 'bobot' => 20]);
        LmsNilaiPemetaan::create([
            'kelas_id' => $kelas->id,
            'komponen_nilai_id' => $komponen->id,
            'sumber' => 'kuis',
            'kuis_ids' => [$kuis->id],
        ]);

        $this->actingAs($dosenUser)
            ->get(route('lms.nilai.pratinjau', [$kelas, $komponen]))
            ->assertOk()
            ->assertSee('90');
    }

    public function test_pratinjau_kehadiran(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $sesi = PresensiSesi::create([
            'kelas_id' => $kelas->id,
            'pertemuan' => 1,
            'kode_hash' => bcrypt('ABCDEF'),
            'status' => 'buka',
            'dibuka_at' => now(),
        ]);
        Absensi::create([
            'kelas_id' => $kelas->id,
            'mahasiswa_id' => $mahasiswaUser->mahasiswa->id,
            'pertemuan' => 1,
            'status' => 'hadir',
            'dicatat_oleh_id' => $dosenUser->id,
        ]);

        $komponen = KomponenNilai::create(['kelas_id' => $kelas->id, 'nama' => 'Hadir', 'bobot' => 10]);
        LmsNilaiPemetaan::create([
            'kelas_id' => $kelas->id,
            'komponen_nilai_id' => $komponen->id,
            'sumber' => 'kehadiran',
        ]);

        $this->actingAs($dosenUser)
            ->get(route('lms.nilai.pratinjau', [$kelas, $komponen]))
            ->assertOk()
            ->assertSee('100');
    }

    public function test_pratinjau_kombinasi(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $tugas = Tugas::create(['kelas_id' => $kelas->id, 'judul' => 'T1', 'status' => 'terbit', 'nilai_maksimal' => 100]);
        PengumpulanTugas::create([
            'tugas_id' => $tugas->id,
            'mahasiswa_id' => $mahasiswaUser->mahasiswa->id,
            'nilai' => 80,
            'submitted_at' => now(),
        ]);

        $kuis = Kuis::create(['kelas_id' => $kelas->id, 'judul' => 'K1', 'status' => 'terbit', 'max_percobaan' => 1]);
        KuisPercobaan::create([
            'kuis_id' => $kuis->id,
            'mahasiswa_id' => $mahasiswaUser->mahasiswa->id,
            'mulai_at' => now()->subMinutes(10),
            'batas_at' => now()->addMinutes(10),
            'selesai_at' => now(),
            'nilai' => 60,
            'status' => 'selesai',
        ]);

        $komponen = KomponenNilai::create(['kelas_id' => $kelas->id, 'nama' => 'Gabung', 'bobot' => 20]);
        LmsNilaiPemetaan::create([
            'kelas_id' => $kelas->id,
            'komponen_nilai_id' => $komponen->id,
            'sumber' => 'kombinasi',
            'tugas_ids' => [$tugas->id],
            'kuis_ids' => [$kuis->id],
            'bobot_tugas' => 50,
            'bobot_kuis' => 50,
        ]);

        $this->actingAs($dosenUser)
            ->get(route('lms.nilai.pratinjau', [$kelas, $komponen]))
            ->assertOk()
            ->assertSee('70');
    }

    public function test_simpan_menulis_nilai(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $tugas = Tugas::create(['kelas_id' => $kelas->id, 'judul' => 'T1', 'status' => 'terbit', 'nilai_maksimal' => 100]);
        PengumpulanTugas::create([
            'tugas_id' => $tugas->id,
            'mahasiswa_id' => $mahasiswaUser->mahasiswa->id,
            'nilai' => 80,
            'submitted_at' => now(),
        ]);

        $komponen = $kelas->komponenNilai()->where('nama', 'Tugas')->first();
        LmsNilaiPemetaan::create([
            'kelas_id' => $kelas->id,
            'komponen_nilai_id' => $komponen->id,
            'sumber' => 'tugas',
            'tugas_ids' => [$tugas->id],
        ]);

        $this->actingAs($dosenUser)
            ->post(route('lms.nilai.simpan', [$kelas, $komponen]))
            ->assertRedirect(route('lms.nilai.index', $kelas));

        $this->assertDatabaseHas('nilai', [
            'komponen_nilai_id' => $komponen->id,
            'mahasiswa_id' => $mahasiswaUser->mahasiswa->id,
            'nilai' => 80,
        ]);
    }

    public function test_ditolak_saat_diajukan(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();
        $kelas->update(['status_nilai' => 'diajukan']);

        $komponen = $kelas->komponenNilai()->where('nama', 'Tugas')->first();
        LmsNilaiPemetaan::create([
            'kelas_id' => $kelas->id,
            'komponen_nilai_id' => $komponen->id,
            'sumber' => 'tugas',
        ]);

        $this->actingAs($dosenUser)
            ->post(route('lms.nilai.pemetaan.store', [$kelas, $komponen]), [
                'sumber' => 'tugas',
            ])
            ->assertRedirect(route('lms.nilai.index', $kelas));
    }

    public function test_mahasiswa_lain_ditolak(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $prodi = $kelas->mataKuliah->prodi;
        $mahasiswaLain = $this->buatMahasiswa($prodi);
        $userLain = $this->akunUntukMahasiswa($mahasiswaLain);

        $this->actingAs($userLain)->get(route('lms.nilai.index', $kelas))->assertForbidden();
    }

    public function test_audit_log_tercatat(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $tugas = Tugas::create(['kelas_id' => $kelas->id, 'judul' => 'T1', 'status' => 'terbit', 'nilai_maksimal' => 100]);
        PengumpulanTugas::create([
            'tugas_id' => $tugas->id,
            'mahasiswa_id' => $mahasiswaUser->mahasiswa->id,
            'nilai' => 80,
            'submitted_at' => now(),
        ]);

        $komponen = $kelas->komponenNilai()->where('nama', 'Tugas')->first();
        LmsNilaiPemetaan::create([
            'kelas_id' => $kelas->id,
            'komponen_nilai_id' => $komponen->id,
            'sumber' => 'tugas',
            'tugas_ids' => [$tugas->id],
        ]);

        $this->actingAs($dosenUser)
            ->post(route('lms.nilai.simpan', [$kelas, $komponen]));

        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'simpan_nilai_lms',
            'model_type' => Nilai::class,
        ]);
    }

    public function test_rekap_dan_ekspor(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $this->actingAs($dosenUser)
            ->get(route('lms.nilai.index', $kelas))
            ->assertOk();

        $this->actingAs($dosenUser)
            ->get(route('lms.nilai.rekap.csv', $kelas))
            ->assertOk();

        $this->actingAs($dosenUser)
            ->get(route('lms.nilai.rekap.xlsx', $kelas))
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
