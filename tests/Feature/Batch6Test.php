<?php

namespace Tests\Feature;

use App\Models\FeederSinkronLog;
use App\Models\PengaturanSistem;
use App\Models\Prodi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class Batch6Test extends TestCase
{
    use MembuatDataSiakad;
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $tambahan
     */
    private function dataPengaturan(array $tambahan = []): array
    {
        return array_merge([
            'nama_institusi' => 'Kampus Feeder',
            'jenis_perguruan_tinggi' => 'universitas',
            'format_nim' => '{tahun}{kode_prodi}{urut}',
            'denda_perpustakaan' => 1000,
        ], $tambahan);
    }

    private function aturFeederLengkap(): void
    {
        PengaturanSistem::aktif()->update([
            'feeder_url' => 'http://feeder.uji.test:8082/ws/live2.php',
            'feeder_kode_pt' => '051001',
            'feeder_username' => 'feeder-uji',
            'feeder_password' => 'rahasia-uji',
            'feeder_aktif' => true,
        ]);
    }

    /**
     * @param  callable(string, array<string, mixed>): array<string, mixed>  $penjawab
     */
    private function palsukanFeeder(callable $penjawab): void
    {
        Http::fake(function (HttpRequest $request) use ($penjawab) {
            $data = $request->data();
            $act = (string) ($data['act'] ?? '');

            if ($act === 'GetToken') {
                if (($data['username'] ?? '') === 'feeder-uji' && ($data['password'] ?? '') === 'rahasia-uji') {
                    return Http::response(['error_code' => 0, 'error_desc' => '', 'data' => ['token' => 'token-uji']]);
                }

                return Http::response(['error_code' => 1, 'error_desc' => 'Username atau password salah', 'data' => null]);
            }

            return Http::response($penjawab($act, $data));
        });
    }

    public function test_kredensial_feeder_tersimpan_terenkripsi_dan_password_lama_dipertahankan(): void
    {
        $superAdmin = $this->pengguna('super_admin');

        $this->actingAs($superAdmin)
            ->put(route('pengaturan-sistem.update'), $this->dataPengaturan([
                'feeder_url' => 'http://feeder.uji.test:8082/ws/live2.php',
                'feeder_kode_pt' => '051001',
                'feeder_username' => 'feeder-uji',
                'feeder_password' => 'RahasiaSekali123!',
                'feeder_aktif' => '1',
            ]))
            ->assertRedirect(route('pengaturan-sistem.edit'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('sukses');

        $sistem = PengaturanSistem::aktif();
        $this->assertTrue($sistem->feeder_aktif);
        $this->assertSame('feeder-uji', $sistem->feeder_username);
        $this->assertSame('RahasiaSekali123!', $sistem->feeder_password);
        $this->assertNotSame('RahasiaSekali123!', (string) $sistem->getRawOriginal('feeder_password'));
        $this->assertStringNotContainsString('RahasiaSekali123!', (string) $sistem->getRawOriginal('feeder_password'));

        // Simpan ulang tanpa mengisi password: password lama tetap dipakai.
        $this->actingAs($superAdmin)
            ->put(route('pengaturan-sistem.update'), $this->dataPengaturan([
                'feeder_url' => 'http://feeder.uji.test:8082/ws/live2.php',
                'feeder_kode_pt' => '051001',
                'feeder_username' => 'feeder-baru',
                'feeder_password' => '',
                'feeder_aktif' => '1',
            ]))
            ->assertSessionHasNoErrors();

        $sistem = PengaturanSistem::aktif();
        $this->assertSame('feeder-baru', $sistem->feeder_username);
        $this->assertSame('RahasiaSekali123!', $sistem->feeder_password);

        $this->actingAs($superAdmin)
            ->get(route('pengaturan-sistem.edit'))
            ->assertOk()
            ->assertSee('PDDIKTI Feeder')
            ->assertSee('Terkonfigurasi')
            ->assertSee('feeder-baru')
            ->assertSee('Tes Koneksi Feeder')
            ->assertDontSee('RahasiaSekali123!');
    }

    public function test_tes_koneksi_feeder_sukses_dan_gagal_dengan_http_palsu(): void
    {
        $this->aturFeederLengkap();
        $superAdmin = $this->pengguna('super_admin');

        $this->palsukanFeeder(function (string $act) {
            if ($act === 'GetProdi') {
                return ['error_code' => 0, 'error_desc' => '', 'data' => [
                    ['id_prodi' => 'p1', 'kode_program_studi' => 'TI', 'nama_program_studi' => 'Teknik Informatika'],
                ]];
            }

            return ['error_code' => 0, 'data' => []];
        });

        $this->actingAs($superAdmin)
            ->post(route('pengaturan-sistem.feeder.tes'))
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->assertStringContainsString('Koneksi PDDIKTI Feeder berhasil', (string) session('sukses'));

        // Password salah di Feeder: pesan asli Feeder muncul.
        PengaturanSistem::aktif()->update(['feeder_password' => 'password-salah']);

        $this->actingAs($superAdmin)
            ->post(route('pengaturan-sistem.feeder.tes'))
            ->assertRedirect()
            ->assertSessionHas('gagal');

        $this->assertStringContainsString('Username atau password salah', (string) session('gagal'));
    }

    public function test_sinkron_satu_modul_prodi_sukses_dan_mencatat_log(): void
    {
        $this->aturFeederLengkap();
        $this->buatProdi('TI');
        $this->buatProdi('SI');
        $superAdmin = $this->pengguna('super_admin');

        $this->palsukanFeeder(function (string $act, array $data) {
            if ($act === 'GetProdi') {
                return ['error_code' => 0, 'error_desc' => '', 'data' => []];
            }

            if ($act === 'InsertProdi') {
                return ['error_code' => 0, 'error_desc' => '', 'data' => [
                    'id_prodi' => 'feeder-'.$data['kode_program_studi'],
                ]];
            }

            return ['error_code' => 0, 'data' => []];
        });

        $this->actingAs($superAdmin)
            ->post(route('feeder.sinkron'), ['modul' => ['prodi']])
            ->assertRedirect(route('feeder.index'))
            ->assertSessionHas('sukses');

        $this->assertSame('feeder-TI', Prodi::where('kode_prodi', 'TI')->value('feeder_id'));
        $this->assertSame('feeder-SI', Prodi::where('kode_prodi', 'SI')->value('feeder_id'));

        $log = FeederSinkronLog::where('modul', 'prodi')->latest('id')->firstOrFail();
        $this->assertSame(2, $log->jumlah_sukses);
        $this->assertSame(0, $log->jumlah_gagal);
        $this->assertNull($log->daftar_error);

        $this->actingAs($superAdmin)
            ->get(route('feeder.index'))
            ->assertOk()
            ->assertSee('Sinkron Sekarang')
            ->assertSee('Program Studi')
            ->assertSee('2 berhasil');
    }

    public function test_item_ditolak_feeder_tidak_menghentikan_item_lain_dan_tercatat_di_log(): void
    {
        $this->aturFeederLengkap();
        $this->buatProdi('BAD');
        $this->buatProdi('GOOD');
        $superAdmin = $this->pengguna('super_admin');

        $this->palsukanFeeder(function (string $act, array $data) {
            if ($act === 'GetProdi') {
                return ['error_code' => 0, 'error_desc' => '', 'data' => []];
            }

            if ($act === 'InsertProdi') {
                if ($data['kode_program_studi'] === 'BAD') {
                    return ['error_code' => 1, 'error_desc' => 'Kode program studi sudah dipakai', 'data' => null];
                }

                return ['error_code' => 0, 'error_desc' => '', 'data' => ['id_prodi' => 'feeder-GOOD']];
            }

            return ['error_code' => 0, 'data' => []];
        });

        $this->actingAs($superAdmin)
            ->post(route('feeder.sinkron'), ['modul' => ['prodi']])
            ->assertRedirect(route('feeder.index'))
            ->assertSessionHas('gagal');

        $this->assertNull(Prodi::where('kode_prodi', 'BAD')->value('feeder_id'));
        $this->assertSame('feeder-GOOD', Prodi::where('kode_prodi', 'GOOD')->value('feeder_id'));

        $log = FeederSinkronLog::where('modul', 'prodi')->latest('id')->firstOrFail();
        $this->assertSame(1, $log->jumlah_sukses);
        $this->assertSame(1, $log->jumlah_gagal);
        $this->assertCount(1, $log->daftar_error);
        $this->assertSame('Prodi BAD', $log->daftar_error[0]['data']);
        $this->assertStringContainsString('Kode program studi sudah dipakai', $log->daftar_error[0]['pesan']);
        $this->assertStringContainsString('[InsertProdi]', $log->daftar_error[0]['pesan']);

        $this->actingAs($superAdmin)
            ->get(route('feeder.index'))
            ->assertOk()
            ->assertSee('Kode program studi sudah dipakai')
            ->assertSee('Prodi BAD');
    }

    public function test_halaman_dan_tombol_sinkron_pddikti_hanya_untuk_super_admin(): void
    {
        $this->aturFeederLengkap();

        $adminAkademik = $this->pengguna('admin_akademik');

        $this->actingAs($adminAkademik)->get(route('feeder.index'))->assertForbidden();
        $this->actingAs($adminAkademik)->post(route('feeder.sinkron'), ['modul' => ['prodi']])->assertForbidden();
        $this->actingAs($adminAkademik)->put(route('feeder.mapping'), ['jenis' => 'prodi'])->assertForbidden();
        $this->actingAs($adminAkademik)->post(route('pengaturan-sistem.feeder.tes'))->assertForbidden();

        $this->actingAs($adminAkademik)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Sinkron PDDIKTI')
            ->assertDontSee(route('feeder.index'), false);

        $superAdmin = $this->pengguna('super_admin');

        $this->actingAs($superAdmin)
            ->get(route('feeder.index'))
            ->assertOk()
            ->assertSee('Sinkron PDDIKTI')
            ->assertSee('Sinkron Sekarang')
            ->assertSee('name="modul[]"', false)
            ->assertSee('Mapping ID Feeder');

        $this->actingAs($superAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder([
                'Menu utama',
                'Sinkron PDDIKTI',
                'Konten Website',
                'Ubah Kata Sandi',
                'Pengaturan Sistem',
                'Backup Database',
            ])
            ->assertSee(route('feeder.index'), false);
    }

    public function test_mapping_id_feeder_dapat_diedit_manual(): void
    {
        $this->aturFeederLengkap();
        $prodi = $this->buatProdi('TI');
        $superAdmin = $this->pengguna('super_admin');

        $this->actingAs($superAdmin)
            ->get(route('feeder.index', ['data' => 'prodi']))
            ->assertOk()
            ->assertSee('TI - Program Studi TI')
            ->assertSee('name="feeder_id['.$prodi->id.']"', false);

        $this->actingAs($superAdmin)
            ->put(route('feeder.mapping'), [
                'jenis' => 'prodi',
                'feeder_id' => [$prodi->id => 'manual-123'],
            ])
            ->assertRedirect(route('feeder.index', ['data' => 'prodi']))
            ->assertSessionHas('sukses');

        $this->assertSame('manual-123', $prodi->fresh()->feeder_id);

        $this->actingAs($superAdmin)
            ->put(route('feeder.mapping'), [
                'jenis' => 'prodi',
                'feeder_id' => [$prodi->id => ''],
            ])
            ->assertSessionHas('sukses');

        $this->assertNull($prodi->fresh()->feeder_id);
    }
}
