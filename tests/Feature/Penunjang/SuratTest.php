<?php

namespace Tests\Feature\Penunjang;

use App\Models\Prodi;
use App\Models\Surat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\MembuatDataPenunjang;
use Tests\MembuatDataSiakad;
use Tests\Support\MembacaPdf;
use Tests\TestCase;

class SuratTest extends TestCase
{
    use MembacaPdf;
    use MembuatDataPenunjang;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private User $adminUmum;

    private Prodi $prodi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUmum = $this->pengguna('admin_umum');
        $this->prodi = $this->buatProdi('TI');
    }

    public function test_nomor_surat_keluar_berurutan_per_jenis_dan_tahun(): void
    {
        $kirim = function (string $kode, string $tanggal) {
            return $this->actingAs($this->adminUmum)->post(route('surat.store'), [
                'jenis' => 'keluar',
                'kode_surat' => $kode,
                'tanggal' => $tanggal,
                'tujuan' => 'Seluruh Dosen',
                'perihal' => 'Surat Uji '.$kode,
                'sifat' => 'biasa',
                'status' => 'baru',
            ]);
        };

        $kirim('UND', '2026-03-01')->assertRedirect();
        $kirim('UND', '2026-03-02')->assertRedirect();
        $kirim('SK', '2026-03-03')->assertRedirect();
        $kirim('UND', '2027-01-05')->assertRedirect();

        $nomor = Surat::query()->orderBy('id')->pluck('nomor_surat')->all();

        $this->assertSame([
            '001/UND/2026',
            '002/UND/2026',
            '001/SK/2026',
            '001/UND/2027',
        ], $nomor);

        $this->assertSame(2, Surat::where('kode_surat', 'UND')->where('tahun', 2026)->count());
    }

    public function test_surat_masuk_memakai_nomor_manual_dan_tahun_dari_tanggal(): void
    {
        $this->actingAs($this->adminUmum)
            ->post(route('surat.store'), [
                'jenis' => 'masuk',
                'nomor_surat' => '421/010/BAAK/2025',
                'tanggal' => '2025-12-20',
                'pengirim' => 'Dinas Pendidikan',
                'tujuan' => 'Rektor',
                'perihal' => 'Pemberitahuan',
                'sifat' => 'penting',
                'status' => 'baru',
            ])
            ->assertRedirect();

        $surat = Surat::firstOrFail();
        $this->assertSame('421/010/BAAK/2025', $surat->nomor_surat);
        $this->assertSame(2025, $surat->tahun);
        $this->assertNull($surat->kode_surat);
        $this->assertNull($surat->nomor_urut);
    }

    public function test_pencarian_dan_filter_surat(): void
    {
        $this->actingAs($this->adminUmum)->post(route('surat.store'), [
            'jenis' => 'masuk',
            'nomor_surat' => '421/001/2026',
            'tanggal' => '2026-02-01',
            'pengirim' => 'Dinas Pendidikan',
            'perihal' => 'Pemberitahuan Beasiswa',
            'sifat' => 'rahasia',
            'status' => 'baru',
        ]);

        $this->actingAs($this->adminUmum)->post(route('surat.store'), [
            'jenis' => 'keluar',
            'kode_surat' => 'UND',
            'tanggal' => '2026-02-02',
            'tujuan' => 'Seluruh Mahasiswa',
            'perihal' => 'Undangan Rapat',
            'sifat' => 'biasa',
            'status' => 'selesai',
        ]);

        $this->actingAs($this->adminUmum)
            ->get(route('surat.index', ['q' => 'Beasiswa']))
            ->assertOk()
            ->assertSee('Pemberitahuan Beasiswa')
            ->assertDontSee('Undangan Rapat');

        $this->actingAs($this->adminUmum)
            ->get(route('surat.index', ['jenis' => 'keluar']))
            ->assertOk()
            ->assertSee('Undangan Rapat')
            ->assertDontSee('Pemberitahuan Beasiswa');

        $this->actingAs($this->adminUmum)
            ->get(route('surat.index', ['sifat' => 'rahasia']))
            ->assertOk()
            ->assertSee('Pemberitahuan Beasiswa')
            ->assertDontSee('Undangan Rapat');

        $this->actingAs($this->adminUmum)
            ->get(route('surat.index', ['status' => 'selesai']))
            ->assertOk()
            ->assertSee('Undangan Rapat')
            ->assertDontSee('Pemberitahuan Beasiswa');
    }

    public function test_unggah_file_scan_opsional(): void
    {
        Storage::fake('unggahan');

        $this->actingAs($this->adminUmum)
            ->post(route('surat.store'), [
                'jenis' => 'masuk',
                'nomor_surat' => '421/099/2026',
                'tanggal' => '2026-02-05',
                'pengirim' => 'Dinas Pendidikan',
                'perihal' => 'Surat dengan Scan',
                'sifat' => 'biasa',
                'status' => 'baru',
                'file_scan' => UploadedFile::fake()->create('scan.pdf', 120, 'application/pdf'),
            ])
            ->assertRedirect();

        $surat = Surat::firstOrFail();
        $this->assertNotNull($surat->file_scan);
        Storage::disk('unggahan')->assertExists($surat->file_scan);
    }

    public function test_template_surat_mengambil_data_dari_siakad(): void
    {
        $mahasiswa = $this->buatMahasiswa($this->prodi, [
            'nim' => '2023TI001',
            'nama' => 'Andi Saputra',
            'angkatan' => 2023,
            'status' => 'aktif',
        ]);

        $teks = $this->teksPdf($this->assertBerkasPdf($this->actingAs($this->adminUmum)->get(route('surat.template.cetak', [
            'mahasiswa_id' => $mahasiswa->id,
            'jenis' => 'aktif_kuliah',
            'nomor' => '001/KET/2026',
        ]))));
        $this->assertStringContainsString('Andi Saputra', $teks);
        $this->assertStringContainsString('2023TI001', $teks);
        $this->assertStringContainsString('Program Studi', $teks);
        $this->assertStringContainsString('mahasiswa aktif', $teks);
        $this->assertStringContainsString('001/KET/2026', $teks);

        $this->actingAs($this->adminUmum)
            ->get(route('surat.template.cetak', [
                'mahasiswa_id' => $mahasiswa->id,
                'jenis' => 'lulus',
            ]))
            ->assertRedirect(route('surat.template.form'))
            ->assertSessionHas('gagal');

        $mahasiswa->update(['status' => 'lulus']);

        $teksLulus = $this->teksPdf($this->assertBerkasPdf($this->actingAs($this->adminUmum)->get(route('surat.template.cetak', [
            'mahasiswa_id' => $mahasiswa->id,
            'jenis' => 'lulus',
        ]))));
        $this->assertStringContainsString('LULUS', $teksLulus);
        $this->assertStringContainsString('Andi Saputra', $teksLulus);
    }

    public function test_hanya_admin_umum_dan_super_admin_yang_dapat_mengelola_surat(): void
    {
        $mahasiswa = $this->buatMahasiswa($this->prodi);

        foreach (['pustakawan', 'dosen', 'mahasiswa', 'operator_prodi'] as $peran) {
            $akun = $this->pengguna($peran);

            $this->actingAs($akun)->get(route('surat.index'))->assertForbidden();
            $this->actingAs($akun)->get(route('surat.template.form'))->assertForbidden();
            $this->actingAs($akun)->post(route('surat.store'), ['jenis' => 'masuk'])->assertForbidden();
            $this->actingAs($akun)->get(route('surat.template.cetak', [
                'mahasiswa_id' => $mahasiswa->id,
                'jenis' => 'aktif_kuliah',
            ]))->assertForbidden();
        }

        $this->actingAs($this->pengguna('super_admin'))->get(route('surat.index'))->assertOk();
    }
}
