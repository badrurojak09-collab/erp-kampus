<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\MateriAjar;
use App\Models\PengumumanKelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class LmsMateriTest extends TestCase
{
    use MembuatDataSiakad;
    use RefreshDatabase;

    public function test_dosen_pengampu_dapat_mengunggah_materi_dan_mahasiswa_dapat_mengunduh(): void
    {
        Storage::fake('unggahan');

        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $file = UploadedFile::fake()->create('materi.pdf', 120, 'application/pdf');

        $this->actingAs($dosenUser)
            ->post(route('lms.materi.store', $kelas), [
                'pertemuan' => 1,
                'judul' => 'Pengantar',
                'status' => 'terbit',
                'file' => $file,
            ])
            ->assertRedirect(route('lms.kelas.show', $kelas));

        $materi = MateriAjar::first();
        $this->assertNotNull($materi);
        $this->assertSame('Pengantar', $materi->judul);
        $this->assertTrue(Storage::disk('unggahan')->exists($materi->file_path));

        $this->actingAs($mahasiswaUser)
            ->get(route('lms.materi.unduh', $materi))
            ->assertOk();
    }

    public function test_admin_dan_operator_hanya_melihat_tidak_mengubah(): void
    {
        [$kelas, $dosenUser] = $this->siapkanKelas(false);

        $admin = $this->pengguna('admin_akademik');
        $operator = $this->pengguna('operator_prodi');
        $operator->update(['prodi_id' => $kelas->mataKuliah->prodi_id]);

        $this->actingAs($admin)->get(route('lms.kelas.show', $kelas))->assertOk();
        $this->actingAs($operator)->get(route('lms.kelas.show', $kelas))->assertOk();

        $this->actingAs($admin)
            ->post(route('lms.materi.store', $kelas), [
                'pertemuan' => 1,
                'judul' => 'X',
                'status' => 'terbit',
            ])
            ->assertForbidden();

        $this->actingAs($operator)
            ->post(route('lms.materi.store', $kelas), [
                'pertemuan' => 1,
                'judul' => 'Y',
                'status' => 'terbit',
            ])
            ->assertForbidden();
    }

    public function test_mahasiswa_lain_tidak_dapat_melihat_atau_mengunduh(): void
    {
        Storage::fake('unggahan');

        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $file = UploadedFile::fake()->create('materi.pdf', 10, 'application/pdf');
        $this->actingAs($dosenUser)
            ->post(route('lms.materi.store', $kelas), [
                'pertemuan' => 1,
                'judul' => 'Rahasia',
                'status' => 'terbit',
                'file' => $file,
            ]);

        $materi = MateriAjar::first();

        $prodi = $kelas->mataKuliah->prodi;
        $mahasiswaLain = $this->buatMahasiswa($prodi);
        $userLain = $this->akunUntukMahasiswa($mahasiswaLain);

        $this->actingAs($userLain)->get(route('lms.kelas.show', $kelas))->assertForbidden();
        $this->actingAs($userLain)->get(route('lms.materi.unduh', $materi))->assertForbidden();
    }

    public function test_pengumuman_dosen_dan_penanda_baca(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $this->actingAs($dosenUser)
            ->post(route('lms.pengumuman.store', $kelas), [
                'judul' => 'Info UTS',
                'isi' => 'UTS minggu depan.',
            ])
            ->assertRedirect(route('lms.kelas.show', $kelas));

        $pengumuman = PengumumanKelas::first();
        $this->assertNotNull($pengumuman);

        // Mahasiswa membuka halaman kelas -> pengumuman ditandai dibaca.
        $this->actingAs($mahasiswaUser)->get(route('lms.kelas.show', $kelas))->assertOk();
        $this->assertDatabaseHas('lms_baca', [
            'user_id' => $mahasiswaUser->id,
            'jenis' => 'pengumuman',
            'item_id' => $pengumuman->id,
        ]);

        $this->actingAs($dosenUser)
            ->delete(route('lms.pengumuman.destroy', [$kelas, $pengumuman]))
            ->assertRedirect(route('lms.kelas.show', $kelas));
        $this->assertSoftDeleted('pengumuman_kelas', ['id' => $pengumuman->id]);
    }

    public function test_toggle_status_materi(): void
    {
        [$kelas, $dosenUser] = $this->siapkanKelas(false);

        $materi = MateriAjar::create([
            'kelas_id' => $kelas->id,
            'pertemuan' => 1,
            'judul' => 'Draft Materi',
            'status' => 'draft',
        ]);

        $this->actingAs($dosenUser)
            ->patch(route('lms.materi.toggle', [$kelas, $materi]))
            ->assertRedirect(route('lms.kelas.show', $kelas));

        $this->assertSame('terbit', $materi->fresh()->status);
    }

    /**
     * @return array{0:Kelas,1:User,2:User,3?:Kelas}
     */
    private function siapkanKelas(bool $buatMahasiswa = true): array
    {
        $prodi = $this->buatProdi();
        $dosen = $this->buatDosen($prodi);
        $dosenUser = $this->akunUntukDosen($dosen);
        $tahun = $this->buatTahunAkademik(true);
        $mk = $this->buatMataKuliah($prodi);
        $kelas = $this->buatKelas($mk, $tahun, $dosen);

        if (! $buatMahasiswa) {
            return [$kelas, $dosenUser];
        }

        $mahasiswa = $this->buatMahasiswa($prodi);
        $mahasiswaUser = $this->akunUntukMahasiswa($mahasiswa);
        $this->krsDisetujui($mahasiswa, $tahun, [$kelas]);

        return [$kelas, $dosenUser, $mahasiswaUser];
    }
}
