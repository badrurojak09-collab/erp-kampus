<?php

namespace Tests\Feature;

use App\Models\KomponenNilai;
use App\Models\Nilai;
use App\Models\ObeCpl;
use App\Models\ObeCpmk;
use App\Models\ObeRps;
use App\Models\ObeSubCpmk;
use App\Models\PengaturanSistem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class ObeTest extends TestCase
{
    use MembuatDataSiakad;
    use RefreshDatabase;

    public function test_admin_dapat_menambah_cpl(): void
    {
        $prodi = $this->buatProdi();
        $this->actingAs($this->pengguna('admin_akademik'))
            ->post(route('obe.cpl.store'), [
                'prodi_id' => $prodi->id,
                'kode' => 'CPL1',
                'kategori' => 'sikap',
                'deskripsi' => 'Deskripsi CPL',
                'urutan' => 1,
            ])
            ->assertRedirect(route('obe.cpl.index'));
        $this->assertDatabaseHas('obe_cpl', ['prodi_id' => $prodi->id, 'kode' => 'CPL1']);
    }

    public function test_dosen_tidak_dapat_menambah_cpl(): void
    {
        $prodi = $this->buatProdi();
        $dosen = $this->buatDosen($prodi);
        $user = $this->akunUntukDosen($dosen);
        $this->actingAs($user)
            ->post(route('obe.cpl.store'), [
                'prodi_id' => $prodi->id,
                'kode' => 'CPLX',
                'kategori' => 'sikap',
                'deskripsi' => 'x',
            ])
            ->assertForbidden();
    }

    public function test_crud_cpmk(): void
    {
        $prodi = $this->buatProdi();
        $mk = $this->buatMataKuliah($prodi);
        $this->actingAs($this->pengguna('admin_akademik'))
            ->post(route('obe.cpmk.store'), [
                'mata_kuliah_id' => $mk->id,
                'kode' => 'CPMK1',
                'deskripsi' => 'Desk CPMK',
                'urutan' => 1,
            ])
            ->assertRedirect();
        $cpmk = ObeCpmk::first();
        $this->assertNotNull($cpmk);
        $this->actingAs($this->pengguna('admin_akademik'))
            ->put(route('obe.cpmk.update', $cpmk), [
                'mata_kuliah_id' => $mk->id,
                'kode' => 'CPMK1',
                'deskripsi' => 'Desk CPMK 2',
                'urutan' => 2,
            ])
            ->assertRedirect();
        $this->actingAs($this->pengguna('admin_akademik'))
            ->delete(route('obe.cpmk.destroy', $cpmk))
            ->assertRedirect();
        $this->assertDatabaseMissing('obe_cpmk', ['id' => $cpmk->id]);
    }

    public function test_matriks_cpl_mk_dan_cpmk_cpl(): void
    {
        $prodi = $this->buatProdi();
        $mk = $this->buatMataKuliah($prodi);
        $cpl = ObeCpl::create(['prodi_id' => $prodi->id, 'kode' => 'CPL1', 'kategori' => 'sikap', 'deskripsi' => 'd', 'urutan' => 1]);
        $cpmk = ObeCpmk::create(['mata_kuliah_id' => $mk->id, 'kode' => 'CPMK1', 'deskripsi' => 'd', 'urutan' => 1]);

        $this->actingAs($this->pengguna('admin_akademik'))
            ->post(route('obe.cpl.matriks.simpan', $cpl), [
                'mk' => [$mk->id => ['aktif' => '1', 'bobot' => 50]],
            ])
            ->assertRedirect();
        $this->assertTrue($cpl->mataKuliah()->where('mata_kuliah.id', $mk->id)->exists());

        $this->actingAs($this->pengguna('admin_akademik'))
            ->post(route('obe.cpmk.cpl.simpan', $cpmk), [
                'cpl' => [$cpl->id => ['aktif' => '1', 'bobot' => 40]],
            ])
            ->assertRedirect();
        $this->assertTrue($cpmk->cpl()->where('obe_cpl.id', $cpl->id)->exists());
    }

    public function test_sub_cpmk_dan_indikator(): void
    {
        $prodi = $this->buatProdi();
        $mk = $this->buatMataKuliah($prodi);
        $cpmk = ObeCpmk::create(['mata_kuliah_id' => $mk->id, 'kode' => 'CPMK1', 'deskripsi' => 'd', 'urutan' => 1]);

        $this->actingAs($this->pengguna('admin_akademik'))
            ->post(route('obe.cpmk.sub.store', $cpmk), ['kode' => 'SUB1', 'deskripsi' => 'sub', 'urutan' => 1])
            ->assertRedirect();
        $sub = ObeSubCpmk::first();
        $this->assertNotNull($sub);
        $this->actingAs($this->pengguna('admin_akademik'))
            ->post(route('obe.cpmk.indikator.store', $sub), ['kode' => 'IND1', 'deskripsi' => 'ind', 'urutan' => 1])
            ->assertRedirect();
        $this->assertDatabaseHas('obe_indikator', ['sub_cpmk_id' => $sub->id, 'kode' => 'IND1']);
    }

    public function test_rps_crud_pertemuan_salin_pdf(): void
    {
        $prodi = $this->buatProdi();
        $mk = $this->buatMataKuliah($prodi);
        $dosen = $this->buatDosen($prodi);
        $user = $this->akunUntukDosen($dosen);
        $this->actingAs($user)
            ->post(route('obe.rps.store'), [
                'mata_kuliah_id' => $mk->id,
                'judul' => 'RPS Uji',
                'deskripsi' => 'desc',
                'referensi' => 'ref',
            ])
            ->assertRedirect();
        $rps = ObeRps::first();
        $this->assertNotNull($rps);

        $sub = ObeSubCpmk::create(['cpmk_id' => ObeCpmk::create(['mata_kuliah_id' => $mk->id, 'kode' => 'CPMK1', 'deskripsi' => 'd', 'urutan' => 1])->id, 'kode' => 'SUB1', 'deskripsi' => 'sub', 'urutan' => 1]);
        $this->actingAs($user)
            ->post(route('obe.rps.pertemuan.store', $rps), [
                'minggu' => 1,
                'sub_cpmk_id' => $sub->id,
                'materi' => 'Materi 1',
                'metode' => 'Ceramah',
                'bentuk_penilaian' => 'Tugas',
                'bobot' => 10,
            ])
            ->assertRedirect();
        $this->assertDatabaseHas('obe_rps_pertemuan', ['rps_id' => $rps->id, 'minggu' => 1]);

        $this->actingAs($user)
            ->post(route('obe.rps.copy', $rps))
            ->assertRedirect();
        $this->assertSame(2, ObeRps::count());

        $this->actingAs($user)
            ->get(route('obe.rps.pdf', $rps))
            ->assertOk();
    }

    public function test_pemetaan_komponen_dan_capaian_kelas(): void
    {
        $prodi = $this->buatProdi();
        $mk = $this->buatMataKuliah($prodi);
        $tahun = $this->buatTahunAkademik();
        $dosen = $this->buatDosen($prodi);
        $kelas = $this->buatKelas($mk, $tahun, $dosen);
        $mahasiswa = $this->buatMahasiswa($prodi);
        $userMhs = $this->akunUntukMahasiswa($mahasiswa);
        $this->krsDisetujui($mahasiswa, $tahun, [$kelas]);

        $cpmk = ObeCpmk::create(['mata_kuliah_id' => $mk->id, 'kode' => 'CPMK1', 'deskripsi' => 'd', 'urutan' => 1]);
        $komponen = KomponenNilai::create(['kelas_id' => $kelas->id, 'nama' => 'Kuis', 'bobot' => 10, 'urutan' => 1]);
        Nilai::create(['komponen_nilai_id' => $komponen->id, 'mahasiswa_id' => $mahasiswa->id, 'nilai' => 80]);

        $this->actingAs($this->pengguna('admin_akademik'))
            ->post(route('obe.capaian.mapping.simpan', $kelas), [
                'cpmk' => [$komponen->id => [$cpmk->id => ['aktif' => '1', 'bobot' => 100]]],
            ])
            ->assertRedirect();

        $this->actingAs($this->pengguna('admin_akademik'))
            ->get(route('obe.capaian.kelas', $kelas))
            ->assertOk()
            ->assertSee('CPMK1');
        $this->assertDatabaseHas('obe_capaian_cpmk', ['kelas_id' => $kelas->id, 'mahasiswa_id' => $mahasiswa->id, 'cpmk_id' => $cpmk->id]);
    }

    public function test_akses_capaian_prodi_dosen_vs_admin(): void
    {
        $prodi = $this->buatProdi();
        $dosen = $this->buatDosen($prodi);
        $userDosen = $this->akunUntukDosen($dosen);
        $this->actingAs($userDosen)
            ->get(route('obe.capaian.prodi', ['prodi_id' => $prodi->id]))
            ->assertForbidden();
        $this->actingAs($this->pengguna('admin_akademik'))
            ->get(route('obe.capaian.prodi', ['prodi_id' => $prodi->id]))
            ->assertOk();
    }

    public function test_capaian_cpl_mahasiswa_toggle(): void
    {
        $prodi = $this->buatProdi();
        $mahasiswa = $this->buatMahasiswa($prodi);
        $user = $this->akunUntukMahasiswa($mahasiswa);
        PengaturanSistem::aktif()->update(['obe_tampilkan_capaian_mahasiswa' => true]);
        $this->actingAs($user)
            ->get(route('obe.capaian.mahasiswa'))
            ->assertOk();
    }

    public function test_ekspor_laporan_obe(): void
    {
        $prodi = $this->buatProdi();
        $this->actingAs($this->pengguna('admin_akademik'))
            ->get(route('obe.laporan.pdf', ['prodi_id' => $prodi->id]))
            ->assertOk();
        $this->actingAs($this->pengguna('admin_akademik'))
            ->get(route('obe.laporan.xlsx', ['prodi_id' => $prodi->id]))
            ->assertOk();
        $this->actingAs($this->pengguna('admin_akademik'))
            ->get(route('obe.laporan.csv', ['prodi_id' => $prodi->id]))
            ->assertOk();
    }

    public function test_profil_lulusan_crud(): void
    {
        $prodi = $this->buatProdi();
        $this->actingAs($this->pengguna('admin_akademik'))
            ->post(route('obe.profil.store'), [
                'prodi_id' => $prodi->id,
                'kode' => 'PL1',
                'nama' => 'Profil 1',
                'urutan' => 1,
            ])
            ->assertRedirect(route('obe.profil.index'));
        $this->assertDatabaseHas('obe_profil_lulusan', ['prodi_id' => $prodi->id, 'kode' => 'PL1']);
    }

    public function test_menu_obe_tampil_untuk_admin(): void
    {
        $this->actingAs($this->pengguna('admin_akademik'))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('OBE');
    }
}
