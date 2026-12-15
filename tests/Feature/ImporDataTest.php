<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class ImporDataTest extends TestCase
{
    use MembuatDataSiakad;
    use RefreshDatabase;

    public function test_hanya_super_admin_dan_admin_akademik_yang_dapat_mengimpor(): void
    {
        $this->actingAs($this->pengguna('admin_sdm'))
            ->get(route('master.impor.index'))
            ->assertForbidden();

        $this->actingAs($this->pengguna('operator_prodi'))
            ->post(route('master.impor.proses', 'mahasiswa'))
            ->assertForbidden();

        $this->actingAs($this->pengguna('admin_akademik'))
            ->get(route('master.impor.index'))
            ->assertOk()
            ->assertSee('Impor Data dari CSV');
    }

    public function test_templat_csv_dapat_diunduh(): void
    {
        $respons = $this->actingAs($this->pengguna('admin_akademik'))
            ->get(route('master.impor.template', 'mahasiswa'));

        $respons->assertOk();
        $this->assertInstanceOf(StreamedResponse::class, $respons->baseResponse);
        $isi = $respons->streamedContent();
        $this->assertStringContainsString('nim;nama;prodi;angkatan;jenis_kelamin;tanggal_lahir;no_hp;email;status', $isi);
    }

    public function test_impor_mahasiswa_melaporkan_baris_yang_gagal(): void
    {
        $this->buatProdi('TI');

        $csv = "nim;nama;prodi;angkatan;jenis_kelamin;tanggal_lahir;no_hp;email;status\n"
            ."2026001;Andi Impor;TI;2026;L;2008-01-01;081200000001;andi@test.test;aktif\n"
            ."2026002;Budi Salah Prodi;XX;2026;L;2008-01-02;;;aktif\n"
            ."2026003;Citra Impor;TI;2026;P;2008-01-03;;;aktif\n";

        $berkas = UploadedFile::fake()->createWithContent('mahasiswa.csv', $csv);

        $this->actingAs($this->pengguna('admin_akademik'))
            ->post(route('master.impor.proses', 'mahasiswa'), ['berkas' => $berkas])
            ->assertRedirect(route('master.impor.index'))
            ->assertSessionHas('hasil_impor', function (array $hasil) {
                return $hasil['berhasil'] === 2
                    && count($hasil['gagal']) === 1
                    && $hasil['gagal'][0]['baris'] === 3
                    && str_contains($hasil['gagal'][0]['alasan'], 'XX');
            });

        $this->assertSame(2, Mahasiswa::count());
        $this->assertDatabaseHas('mahasiswa', ['nim' => '2026001', 'nama' => 'Andi Impor']);
        $this->assertDatabaseHas('mahasiswa', ['nim' => '2026003', 'nama' => 'Citra Impor']);
    }

    public function test_impor_dosen_dan_mata_kuliah_dengan_baris_gagal(): void
    {
        $this->buatProdi('TI');
        $admin = $this->pengguna('super_admin');

        $csvDosen = "nidn;nama;prodi;jabatan_akademik;pendidikan_terakhir;status\n"
            ."0012345601;Dosen Impor Satu;TI;Lektor;S2;aktif\n"
            ."0012345602;Dosen Pendidikan Salah;TI;Asisten Ahli;S1;aktif\n";

        $this->actingAs($admin)
            ->post(route('master.impor.proses', 'dosen'), [
                'berkas' => UploadedFile::fake()->createWithContent('dosen.csv', $csvDosen),
            ])
            ->assertSessionHas('hasil_impor', fn (array $hasil) => $hasil['berhasil'] === 1 && count($hasil['gagal']) === 1);

        $this->assertSame(1, Dosen::count());
        $this->assertDatabaseHas('dosen', ['nidn' => '0012345601', 'nama' => 'Dosen Impor Satu']);

        $csvMk = "kode;nama;sks;semester;prodi;jenis\n"
            ."TI101;Algoritma;3;1;TI;wajib\n"
            ."TI102;SKS Salah;9;1;TI;wajib\n"
            ."TI103;Struktur Data;3;3;TI;pilihan\n";

        $this->actingAs($admin)
            ->post(route('master.impor.proses', 'mata-kuliah'), [
                'berkas' => UploadedFile::fake()->createWithContent('mata-kuliah.csv', $csvMk),
            ])
            ->assertSessionHas('hasil_impor', fn (array $hasil) => $hasil['berhasil'] === 2 && count($hasil['gagal']) === 1);

        $this->assertSame(2, MataKuliah::count());
        $this->assertDatabaseHas('mata_kuliah', ['kode' => 'TI101', 'nama' => 'Algoritma']);
    }

    public function test_impor_menolak_kolom_yang_tidak_lengkap(): void
    {
        $csv = "nim;nama\n2026001;Tanpa Kolom Lain\n";

        $this->actingAs($this->pengguna('admin_akademik'))
            ->post(route('master.impor.proses', 'mahasiswa'), [
                'berkas' => UploadedFile::fake()->createWithContent('mahasiswa.csv', $csv),
            ])
            ->assertSessionHas('galat', fn (string $pesan) => str_contains($pesan, 'Kolom wajib tidak ditemukan'));

        $this->assertSame(0, Mahasiswa::count());
    }
}
