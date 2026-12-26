<?php

namespace Tests\Feature;

use App\Models\CatatanPerwalian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class PerwalianTest extends TestCase
{
    use MembuatDataSiakad;
    use RefreshDatabase;

    public function test_dosen_wali_buat_catatan(): void
    {
        [$mahasiswa, $dosenUser] = $this->siapkan();

        $this->actingAs($dosenUser)
            ->post(route('perwalian.catatan.store', $mahasiswa), [
                'tanggal' => now()->toDateString(),
                'jenis' => 'akademik',
                'judul' => 'Catatan Uji',
                'isi' => 'Isi catatan',
                'status_tindak_lanjut' => 'terbuka',
            ])
            ->assertRedirect(route('perwalian.show', $mahasiswa));

        $this->assertDatabaseHas('catatan_perwalian', [
            'mahasiswa_id' => $mahasiswa->id,
            'judul' => 'Catatan Uji',
        ]);
    }

    public function test_dosen_wali_ubah_dan_tutup(): void
    {
        [$mahasiswa, $dosenUser] = $this->siapkan();
        $catatan = CatatanPerwalian::create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_wali_id' => $mahasiswa->dosen_wali_id,
            'tanggal' => now()->toDateString(),
            'jenis' => 'akademik',
            'judul' => 'Awal',
            'isi' => 'Isi',
            'status_tindak_lanjut' => 'terbuka',
            'dibuat_oleh_id' => $dosenUser->id,
        ]);

        $this->actingAs($dosenUser)
            ->put(route('perwalian.catatan.update', $catatan), [
                'tanggal' => now()->toDateString(),
                'jenis' => 'kehadiran',
                'judul' => 'Ubah',
                'isi' => 'Isi baru',
                'status_tindak_lanjut' => 'proses',
            ])
            ->assertRedirect(route('perwalian.show', $mahasiswa));

        $this->actingAs($dosenUser)
            ->post(route('perwalian.catatan.tutup', $catatan))
            ->assertRedirect(route('perwalian.show', $mahasiswa));

        $this->assertDatabaseHas('catatan_perwalian', [
            'id' => $catatan->id,
            'status_tindak_lanjut' => 'selesai',
        ]);
    }

    public function test_dosen_lain_ditolak(): void
    {
        [$mahasiswa, $dosenUser] = $this->siapkan();

        $prodi = $this->buatProdi('TI2');
        $dosenLain = $this->buatDosen($prodi, '9999');
        $userLain = $this->akunUntukDosen($dosenLain);

        $this->actingAs($userLain)->get(route('perwalian.show', $mahasiswa))->assertForbidden();
    }

    public function test_mahasiswa_lihat_dan_tanggapi(): void
    {
        [$mahasiswa, $dosenUser, $mahasiswaUser] = $this->siapkan(true);

        $catatan = CatatanPerwalian::create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_wali_id' => $mahasiswa->dosen_wali_id,
            'tanggal' => now()->toDateString(),
            'jenis' => 'akademik',
            'judul' => 'Catatan',
            'isi' => 'Isi',
            'status_tindak_lanjut' => 'terbuka',
            'dibuat_oleh_id' => $dosenUser->id,
        ]);

        $this->actingAs($mahasiswaUser)
            ->get(route('perwalian.mahasiswa.index'))
            ->assertOk()
            ->assertSee('Catatan');

        $this->actingAs($mahasiswaUser)
            ->post(route('perwalian.catatan.tanggapi', $catatan), [
                'tanggapan_mahasiswa' => 'Tanggapan saya',
            ])
            ->assertRedirect(route('perwalian.mahasiswa.index'));

        $this->assertDatabaseHas('catatan_perwalian', [
            'id' => $catatan->id,
            'tanggapan_mahasiswa' => 'Tanggapan saya',
        ]);
    }

    public function test_mahasiswa_lain_ditolak(): void
    {
        [$mahasiswa, $dosenUser] = $this->siapkan();

        $prodi = $this->buatProdi('TI3');
        $mahasiswaLain = $this->buatMahasiswa($prodi);
        $userLain = $this->akunUntukMahasiswa($mahasiswaLain);

        $catatan = CatatanPerwalian::create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_wali_id' => $mahasiswa->dosen_wali_id,
            'tanggal' => now()->toDateString(),
            'jenis' => 'akademik',
            'judul' => 'Catatan',
            'isi' => 'Isi',
            'status_tindak_lanjut' => 'terbuka',
            'dibuat_oleh_id' => $dosenUser->id,
        ]);

        $this->actingAs($userLain)->get(route('perwalian.mahasiswa.index'))->assertOk();
        $this->actingAs($userLain)->post(route('perwalian.catatan.tanggapi', $catatan), [
            'tanggapan_mahasiswa' => 'x',
        ])->assertForbidden();
    }

    public function test_admin_lihat_semua(): void
    {
        [$mahasiswa] = $this->siapkan();
        $admin = $this->pengguna('admin_akademik');

        $this->actingAs($admin)
            ->get(route('perwalian.index'))
            ->assertOk()
            ->assertSee($mahasiswa->nama);
    }

    public function test_ekspor(): void
    {
        [$mahasiswa, $dosenUser] = $this->siapkan();
        CatatanPerwalian::create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_wali_id' => $mahasiswa->dosen_wali_id,
            'tanggal' => now()->toDateString(),
            'jenis' => 'akademik',
            'judul' => 'Catatan',
            'isi' => 'Isi',
            'status_tindak_lanjut' => 'terbuka',
            'dibuat_oleh_id' => $dosenUser->id,
        ]);

        $this->actingAs($dosenUser)->get(route('perwalian.ekspor.csv'))->assertOk();
        $this->actingAs($dosenUser)->get(route('perwalian.ekspor.xlsx'))->assertOk();
    }

    private function siapkan(bool $withMahasiswaUser = false): array
    {
        $prodi = $this->buatProdi();
        $dosen = $this->buatDosen($prodi);
        $dosenUser = $this->akunUntukDosen($dosen);
        $mahasiswa = $this->buatMahasiswa($prodi, ['dosen_wali_id' => $dosen->id]);

        if ($withMahasiswaUser) {
            $mahasiswaUser = $this->akunUntukMahasiswa($mahasiswa);

            return [$mahasiswa, $dosenUser, $mahasiswaUser];
        }

        return [$mahasiswa, $dosenUser];
    }
}
