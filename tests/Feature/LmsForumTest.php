<?php

namespace Tests\Feature;

use App\Models\ForumBalasan;
use App\Models\ForumTopik;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class LmsForumTest extends TestCase
{
    use MembuatDataSiakad;
    use RefreshDatabase;

    public function test_mahasiswa_membuat_topik_dan_membalas(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $this->actingAs($mahasiswaUser)
            ->post(route('lms.forum.store', $kelas), [
                'judul' => 'Topik 1',
                'isi' => 'Isi topik',
            ])
            ->assertRedirect();

        $topik = ForumTopik::first();
        $this->assertNotNull($topik);

        $this->actingAs($mahasiswaUser)
            ->post(route('lms.forum.balasan.store', $topik), [
                'isi' => 'Balasan saya',
            ])
            ->assertRedirect(route('lms.forum.show', $topik));

        $this->assertSame(1, $topik->balasan()->count());
    }

    public function test_topik_tertutup_menolak_balasan(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $topik = ForumTopik::create([
            'kelas_id' => $kelas->id,
            'user_id' => $dosenUser->id,
            'judul' => 'Topik Tutup',
            'isi' => 'Isi',
            'status' => 'tutup',
        ]);

        $this->actingAs($mahasiswaUser)
            ->post(route('lms.forum.balasan.store', $topik), [
                'isi' => 'Coba balas',
            ])
            ->assertRedirect(route('lms.forum.show', $topik));

        $this->assertSame(0, $topik->balasan()->count());
    }

    public function test_dosen_pin_tutup_hapus(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $topik = ForumTopik::create([
            'kelas_id' => $kelas->id,
            'user_id' => $dosenUser->id,
            'judul' => 'Topik Dosen',
            'isi' => 'Isi',
            'status' => 'buka',
        ]);

        $this->actingAs($dosenUser)
            ->patch(route('lms.forum.pin', $topik))
            ->assertRedirect(route('lms.forum.index', $kelas));
        $topik->refresh();
        $this->assertTrue($topik->is_pinned);

        $this->actingAs($dosenUser)
            ->patch(route('lms.forum.toggle', $topik))
            ->assertRedirect(route('lms.forum.show', $topik));
        $topik->refresh();
        $this->assertSame('tutup', $topik->status);

        $this->actingAs($dosenUser)
            ->delete(route('lms.forum.destroy', [$kelas, $topik]))
            ->assertRedirect(route('lms.forum.index', $kelas));
        $this->assertSoftDeleted('forum_topik', ['id' => $topik->id]);
    }

    public function test_mahasiswa_lain_ditolak(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $topik = ForumTopik::create([
            'kelas_id' => $kelas->id,
            'user_id' => $dosenUser->id,
            'judul' => 'Topik',
            'isi' => 'Isi',
            'status' => 'buka',
        ]);

        $prodi = $kelas->mataKuliah->prodi;
        $mahasiswaLain = $this->buatMahasiswa($prodi);
        $userLain = $this->akunUntukMahasiswa($mahasiswaLain);

        $this->actingAs($userLain)->get(route('lms.forum.show', $topik))->assertForbidden();
    }

    public function test_penanda_baca(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $topik = ForumTopik::create([
            'kelas_id' => $kelas->id,
            'user_id' => $dosenUser->id,
            'judul' => 'Topik Baca',
            'isi' => 'Isi',
            'status' => 'buka',
        ]);

        $this->actingAs($mahasiswaUser)
            ->get(route('lms.forum.show', $topik))
            ->assertOk();

        $this->assertDatabaseHas('lms_baca', [
            'user_id' => $mahasiswaUser->id,
            'jenis' => 'forum_topik',
            'item_id' => $topik->id,
        ]);
    }

    public function test_rekap_dan_ekspor_dapat_diakses_dosen(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        ForumTopik::create([
            'kelas_id' => $kelas->id,
            'user_id' => $dosenUser->id,
            'judul' => 'Topik',
            'isi' => 'Isi',
            'status' => 'buka',
        ]);

        $this->actingAs($dosenUser)
            ->get(route('lms.forum.index', $kelas))
            ->assertOk();

        $this->actingAs($dosenUser)
            ->get(route('lms.forum.rekap.csv', $kelas))
            ->assertOk();

        $this->actingAs($dosenUser)
            ->get(route('lms.forum.rekap.xlsx', $kelas))
            ->assertOk();
    }

    public function test_dosen_menghapus_balasan_tercatat_audit(): void
    {
        [$kelas, $dosenUser, $mahasiswaUser] = $this->siapkanKelas();

        $topik = ForumTopik::create([
            'kelas_id' => $kelas->id,
            'user_id' => $dosenUser->id,
            'judul' => 'Topik',
            'isi' => 'Isi',
            'status' => 'buka',
        ]);

        $balasan = ForumBalasan::create([
            'topik_id' => $topik->id,
            'user_id' => $mahasiswaUser->id,
            'isi' => 'Balasan',
        ]);

        $this->actingAs($dosenUser)
            ->delete(route('lms.forum.balasan.destroy', $balasan))
            ->assertRedirect(route('lms.forum.show', $topik));

        $this->assertSoftDeleted('forum_balasan', ['id' => $balasan->id]);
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
