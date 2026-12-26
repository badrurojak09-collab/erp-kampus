<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\PresensiSesi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class LmsPresensiTest extends TestCase
{
    use MembuatDataSiakad;
    use RefreshDatabase;

    public function test_dosen_membuka_sesi_dan_mahasiswa_masuk_dengan_kode_benar(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $response = $this->actingAs($dosenUser)
            ->post(route('lms.presensi.buka', $kelas), [
                'pertemuan' => 1,
                'durasi_menit' => 15,
            ]);
        $response->assertRedirect();
        $kode = $response->getSession()->get('kode_sesi');
        $this->assertNotNull($kode);

        $sesi = PresensiSesi::first();

        $this->actingAs($mahasiswaUser)
            ->post(route('lms.presensi.masuk', $sesi), ['kode' => $kode])
            ->assertRedirect(route('lms.presensi.index', $kelas));

        $this->assertDatabaseHas('absensi', [
            'kelas_id' => $kelas->id,
            'mahasiswa_id' => $mahasiswaUser->mahasiswa->id,
            'pertemuan' => 1,
            'status' => 'hadir',
        ]);
    }

    public function test_kode_salah_ditolak(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $sesi = PresensiSesi::create([
            'kelas_id' => $kelas->id,
            'pertemuan' => 1,
            'kode_hash' => Hash::make('ABCDEF'),
            'status' => 'buka',
            'dibuka_at' => now(),
        ]);

        $this->actingAs($mahasiswaUser)
            ->post(route('lms.presensi.masuk', $sesi), ['kode' => 'ZZZZZZ'])
            ->assertRedirect(route('lms.presensi.masuk.form', $sesi));

        $this->assertDatabaseMissing('absensi', [
            'kelas_id' => $kelas->id,
            'mahasiswa_id' => $mahasiswaUser->mahasiswa->id,
            'pertemuan' => 1,
            'status' => 'hadir',
        ]);
    }

    public function test_sesi_kedaluwarsa_ditolak(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $sesi = PresensiSesi::create([
            'kelas_id' => $kelas->id,
            'pertemuan' => 1,
            'kode_hash' => Hash::make('ABCDEF'),
            'status' => 'buka',
            'batas_at' => now()->subMinute(),
            'dibuka_at' => now()->subMinutes(20),
        ]);

        $this->actingAs($mahasiswaUser)
            ->post(route('lms.presensi.masuk', $sesi), ['kode' => 'ABCDEF'])
            ->assertRedirect(route('lms.presensi.index', $kelas));
    }

    public function test_catatan_alfa_dosen_tidak_tertimpa(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        Absensi::create([
            'kelas_id' => $kelas->id,
            'mahasiswa_id' => $mahasiswaUser->mahasiswa->id,
            'pertemuan' => 1,
            'status' => 'alfa',
            'dicatat_oleh_id' => $dosenUser->id,
        ]);

        $sesi = PresensiSesi::create([
            'kelas_id' => $kelas->id,
            'pertemuan' => 1,
            'kode_hash' => Hash::make('ABCDEF'),
            'status' => 'buka',
            'dibuka_at' => now(),
        ]);

        $this->actingAs($mahasiswaUser)
            ->post(route('lms.presensi.masuk', $sesi), ['kode' => 'ABCDEF'])
            ->assertRedirect(route('lms.presensi.index', $kelas));

        $this->assertDatabaseHas('absensi', [
            'kelas_id' => $kelas->id,
            'mahasiswa_id' => $mahasiswaUser->mahasiswa->id,
            'pertemuan' => 1,
            'status' => 'alfa',
        ]);
    }

    public function test_mahasiswa_lain_ditolak(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $sesi = PresensiSesi::create([
            'kelas_id' => $kelas->id,
            'pertemuan' => 1,
            'kode_hash' => Hash::make('ABCDEF'),
            'status' => 'buka',
            'dibuka_at' => now(),
        ]);

        $prodi = $kelas->mataKuliah->prodi;
        $mahasiswaLain = $this->buatMahasiswa($prodi);
        $userLain = $this->akunUntukMahasiswa($mahasiswaLain);

        $this->actingAs($userLain)->get(route('lms.presensi.index', $kelas))->assertForbidden();
        $this->actingAs($userLain)->post(route('lms.presensi.masuk', $sesi), ['kode' => 'ABCDEF'])->assertForbidden();
    }

    public function test_sesi_ditutup_dan_rekap_mahasiswa(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $response = $this->actingAs($dosenUser)
            ->post(route('lms.presensi.buka', $kelas), [
                'pertemuan' => 1,
                'durasi_menit' => 15,
            ]);
        $sesi = PresensiSesi::first();

        $this->actingAs($dosenUser)
            ->patch(route('lms.presensi.tutup', $sesi))
            ->assertRedirect(route('lms.presensi.index', $kelas));

        $sesi->refresh();
        $this->assertSame('tutup', $sesi->status);

        $this->actingAs($mahasiswaUser)
            ->get(route('lms.presensi.index', $kelas))
            ->assertOk();
    }

    public function test_kunci_setelah_lima_kali_salah(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $sesi = PresensiSesi::create([
            'kelas_id' => $kelas->id,
            'pertemuan' => 1,
            'kode_hash' => Hash::make('ABCDEF'),
            'status' => 'buka',
            'dibuka_at' => now(),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($mahasiswaUser)
                ->post(route('lms.presensi.masuk', $sesi), ['kode' => 'ZZZZZZ']);
        }

        $this->assertDatabaseHas('presensi_percobaan', [
            'sesi_id' => $sesi->id,
            'mahasiswa_id' => $mahasiswaUser->mahasiswa->id,
            'terkunci' => true,
        ]);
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
