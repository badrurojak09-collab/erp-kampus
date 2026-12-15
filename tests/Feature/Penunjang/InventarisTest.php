<?php

namespace Tests\Feature\Penunjang;

use App\Models\Aset;
use App\Models\MutasiAset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MembuatDataPenunjang;
use Tests\TestCase;

class InventarisTest extends TestCase
{
    use MembuatDataPenunjang;
    use RefreshDatabase;

    private User $adminUmum;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUmum = $this->pengguna('admin_umum');
    }

    public function test_admin_umum_dapat_menambah_mengubah_dan_menghapus_aset(): void
    {
        $this->actingAs($this->adminUmum)
            ->post(route('inventaris.aset.store'), [
                'kode_aset' => 'AST-2026-001',
                'nama' => 'Laptop Baru',
                'kategori' => 'Elektronik',
                'lokasi' => 'Ruang Dosen',
                'penanggung_jawab' => 'Bagian Umum',
                'tanggal_perolehan' => '2026-01-15',
                'harga_perolehan' => 12000000,
                'kondisi' => 'baik',
                'status' => 'tersedia',
            ])
            ->assertRedirect(route('inventaris.aset.index'))
            ->assertSessionHas('sukses');

        $aset = Aset::firstOrFail();
        $this->assertSame('AST-2026-001', $aset->kode_aset);

        $this->actingAs($this->adminUmum)
            ->put(route('inventaris.aset.update', $aset), [
                'kode_aset' => 'AST-2026-001',
                'nama' => 'Laptop Baru',
                'kategori' => 'Elektronik',
                'lokasi' => 'Ruang Dosen',
                'tanggal_perolehan' => '2026-01-15',
                'harga_perolehan' => 12000000,
                'kondisi' => 'rusak_ringan',
                'status' => 'dipakai',
            ])
            ->assertRedirect(route('inventaris.aset.show', $aset));

        $this->assertSame('rusak_ringan', $aset->fresh()->kondisi);

        $this->actingAs($this->adminUmum)
            ->delete(route('inventaris.aset.destroy', $aset))
            ->assertRedirect(route('inventaris.aset.index'));

        $this->assertSoftDeleted('aset', ['id' => $aset->id]);
    }

    public function test_peran_lain_tidak_dapat_mengakses_inventaris(): void
    {
        foreach (['pustakawan', 'mahasiswa', 'dosen', 'operator_prodi'] as $peran) {
            $akun = $this->pengguna($peran);

            $this->actingAs($akun)->get(route('inventaris.aset.index'))->assertForbidden();
            $this->actingAs($akun)->get(route('inventaris.laporan.index'))->assertForbidden();
            $this->actingAs($akun)->post(route('inventaris.aset.store'), [])->assertForbidden();
        }
    }

    public function test_mutasi_memperbarui_lokasi_dan_menyimpan_riwayat(): void
    {
        $aset = $this->buatAset([
            'lokasi' => 'Gudang Umum',
            'penanggung_jawab' => 'Bagian Umum',
        ]);

        $this->actingAs($this->adminUmum)
            ->post(route('inventaris.mutasi.store', $aset), [
                'lokasi_tujuan' => 'Lab Komputer',
                'penanggung_jawab_tujuan' => 'Kepala Lab',
                'tanggal' => '2026-02-01',
                'keterangan' => 'Pindah ruang',
            ])
            ->assertRedirect(route('inventaris.aset.show', $aset));

        $this->assertSame('Lab Komputer', $aset->fresh()->lokasi);
        $this->assertSame('Kepala Lab', $aset->fresh()->penanggung_jawab);

        $mutasi = MutasiAset::firstOrFail();
        $this->assertSame('Gudang Umum', $mutasi->lokasi_asal);
        $this->assertSame('Lab Komputer', $mutasi->lokasi_tujuan);
        $this->assertSame('Bagian Umum', $mutasi->penanggung_jawab_asal);
        $this->assertSame('Kepala Lab', $mutasi->penanggung_jawab_tujuan);

        $this->actingAs($this->adminUmum)
            ->post(route('inventaris.mutasi.store', $aset), [
                'lokasi_tujuan' => 'Ruang Rapat',
                'tanggal' => '2026-03-01',
            ])
            ->assertRedirect(route('inventaris.aset.show', $aset));

        $this->assertSame(2, $aset->mutasi()->count());
        $this->assertSame('Ruang Rapat', $aset->fresh()->lokasi);

        $this->actingAs($this->adminUmum)
            ->get(route('inventaris.aset.show', $aset))
            ->assertOk()
            ->assertSee('Gudang Umum')
            ->assertSee('Lab Komputer')
            ->assertSee('Ruang Rapat');
    }

    public function test_laporan_menghitung_nilai_aset_per_kategori(): void
    {
        $this->buatAset(['kategori' => 'Elektronik', 'harga_perolehan' => 10000000, 'kondisi' => 'baik', 'status' => 'tersedia']);
        $this->buatAset(['kategori' => 'Elektronik', 'harga_perolehan' => 5000000, 'kondisi' => 'rusak_ringan', 'status' => 'dipakai']);
        $this->buatAset(['kategori' => 'Furnitur', 'harga_perolehan' => 2000000, 'kondisi' => 'baik', 'status' => 'dihapuskan']);

        $this->actingAs($this->adminUmum)
            ->get(route('inventaris.laporan.index'))
            ->assertOk()
            ->assertSee('Elektronik')
            ->assertSee('Furnitur')
            ->assertSee('17.000.000')
            ->assertSee('15.000.000')
            ->assertSee('2.000.000');
    }
}
