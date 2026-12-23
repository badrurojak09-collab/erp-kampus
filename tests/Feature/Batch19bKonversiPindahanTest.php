<?php

namespace Tests\Feature;

use App\Models\MahasiswaPindahan;
use App\Models\MataKuliah;
use App\Models\PindahanKonversi;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use App\Models\User;
use App\Support\MenuNavigasi;
use Database\Seeders\MahasiswaPindahanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class Batch19bKonversiPindahanTest extends TestCase
{
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodi;

    private Prodi $prodiLain;

    private TahunAkademik $tahun;

    private MataKuliah $mk;

    private MataKuliah $mkLain;

    private User $admin;

    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prodi = $this->buatProdi('TI');
        $this->prodiLain = $this->buatProdi('SI');
        $this->tahun = $this->buatTahunAkademik();
        $this->mk = $this->buatMataKuliah($this->prodi, ['kode' => 'TI101', 'nama' => 'Algoritma dan Pemrograman', 'sks' => 3]);
        $this->mkLain = $this->buatMataKuliah($this->prodiLain, ['kode' => 'SI101', 'nama' => 'Pengantar Sistem Informasi', 'sks' => 3]);

        $this->admin = $this->pengguna('admin_akademik');

        $this->operator = $this->pengguna('operator_prodi');
        $this->operator->update(['prodi_id' => $this->prodi->id]);
    }

    /**
     * @param  array<string, mixed>  $override
     */
    private function buatPengajuan(array $override = []): MahasiswaPindahan
    {
        return MahasiswaPindahan::create(array_merge([
            'nama' => 'Siti Aminah',
            'nik' => '3273010101010002',
            'nisn' => '0098765432',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2004-05-12',
            'no_hp' => '081234567890',
            'email' => 'pindahan.'.uniqid().'@example.test',
            'alamat' => 'Jl. Melati No. 10, Bandung',
            'perguruan_tinggi_asal' => 'Universitas Contoh Nusantara',
            'prodi_asal' => 'Sistem Informasi',
            'jenjang_asal' => 'S1',
            'nim_asal' => '21099887',
            'semester_asal' => 4,
            'ipk_asal' => 3.5,
            'akreditasi_prodi_asal' => 'Baik Sekali',
            'prodi_id' => $this->prodi->id,
            'angkatan' => 2026,
            'tahun_akademik_id' => $this->tahun->id,
            'alasan_pindah' => 'Mengikuti domisili orang tua di kota tujuan.',
        ], $override));
    }

    /**
     * @param  array<string, mixed>  $override
     */
    private function buatKonversi(MahasiswaPindahan $pengajuan, array $override = []): PindahanKonversi
    {
        return PindahanKonversi::create(array_merge([
            'mahasiswa_pindahan_id' => $pengajuan->id,
            'mata_kuliah_asal' => 'Algoritma dan Pemrograman',
            'kode_mk_asal' => 'IF101',
            'sks_asal' => 3,
            'nilai_asal' => 'A',
            'nilai_angka_asal' => 4,
            'mata_kuliah_id' => $this->mk->id,
            'sks_diakui' => 3,
            'nilai_huruf' => 'A',
            'nilai_angka' => 4,
            'keterangan' => 'Setara dengan MK tujuan.',
            'status' => 'draft',
        ], $override));
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function payloadKonversi(array $override = []): array
    {
        return array_merge([
            'mata_kuliah_asal' => 'Pemrograman Dasar',
            'kode_mk_asal' => 'IF101',
            'sks_asal' => 3,
            'nilai_asal' => 'A',
            'nilai_angka_asal' => 4,
            'mata_kuliah_id' => $this->mk->id,
            'sks_diakui' => 3,
            'nilai_huruf' => 'A',
            'nilai_angka' => 4,
            'keterangan' => 'Setara dengan mata kuliah tujuan.',
        ], $override);
    }

    public function test_menu_akses_dan_batas_prodi_operator(): void
    {
        $pengajuan = $this->buatPengajuan();

        $menu = collect(MenuNavigasi::untuk($this->admin))
            ->flatMap(fn (array $grup) => $grup['items']);

        $this->assertTrue($menu->contains(
            fn (array $item) => $item['label'] === 'Laporan Pindahan' && $item['rute'] === 'pindahan.laporan',
        ));

        $this->actingAs($this->admin)
            ->get(route('pindahan.konversi.index', $pengajuan))
            ->assertOk()
            ->assertSee('Konversi Mata Kuliah');

        $this->actingAs($this->admin)
            ->get(route('pindahan.laporan'))
            ->assertOk()
            ->assertSee('Laporan Mahasiswa Pindahan');

        $this->actingAs($this->operator)
            ->get(route('pindahan.konversi.index', $pengajuan))
            ->assertOk();

        $this->actingAs($this->operator)
            ->get(route('pindahan.laporan'))
            ->assertOk();

        $operatorLain = $this->pengguna('operator_prodi');
        $operatorLain->update(['prodi_id' => $this->prodiLain->id]);

        $this->actingAs($operatorLain)
            ->get(route('pindahan.konversi.index', $pengajuan))
            ->assertForbidden();

        $this->actingAs($operatorLain)
            ->post(route('pindahan.konversi.store', $pengajuan), $this->payloadKonversi())
            ->assertForbidden();

        $this->actingAs($operatorLain)
            ->get(route('pindahan.laporan', ['prodi_id' => $this->prodi->id]))
            ->assertOk()
            ->assertDontSee($pengajuan->nama);

        $this->actingAs($operatorLain)
            ->get(route('pindahan.konversi.pdf', $pengajuan))
            ->assertForbidden();

        foreach (['mahasiswa', 'dosen', 'admin_keuangan'] as $peran) {
            $akun = $this->pengguna($peran);

            $this->actingAs($akun)
                ->get(route('pindahan.konversi.index', $pengajuan))
                ->assertForbidden();

            $this->actingAs($akun)
                ->get(route('pindahan.laporan'))
                ->assertForbidden();
        }
    }

    public function test_crud_konversi_validasi_mk_prodi_dan_batas_sks(): void
    {
        $pengajuan = $this->buatPengajuan();

        $this->actingAs($this->admin)
            ->get(route('pindahan.konversi.index', $pengajuan))
            ->assertOk()
            ->assertSee('Belum ada baris konversi');

        // MK dari prodi lain ditolak.
        $this->actingAs($this->admin)
            ->post(route('pindahan.konversi.store', $pengajuan), $this->payloadKonversi([
                'mata_kuliah_id' => $this->mkLain->id,
            ]))
            ->assertSessionHasErrors('mata_kuliah_id');

        // Nilai melebihi batas validasi.
        $this->actingAs($this->admin)
            ->post(route('pindahan.konversi.store', $pengajuan), $this->payloadKonversi([
                'sks_asal' => 2,
                'sks_diakui' => 3,
                'nilai_huruf' => 'Z',
                'nilai_angka' => 5,
            ]))
            ->assertSessionHasErrors(['sks_diakui', 'nilai_huruf', 'nilai_angka']);

        // Default sks_diakui mengikuti SKS MK tujuan.
        $this->actingAs($this->admin)
            ->post(route('pindahan.konversi.store', $pengajuan), $this->payloadKonversi([
                'mata_kuliah_asal' => 'Pemrograman Dasar',
                'sks_diakui' => null,
            ]))
            ->assertSessionHasNoErrors();

        $baris = PindahanKonversi::query()->firstOrFail();
        $this->assertSame('draft', $baris->status);
        $this->assertSame(3, $baris->sks_diakui);
        $this->assertSame($this->mk->id, $baris->mata_kuliah_id);

        // Baris tanpa MK tujuan boleh dicatat dengan SKS diakui 0.
        $this->actingAs($this->admin)
            ->post(route('pindahan.konversi.store', $pengajuan), $this->payloadKonversi([
                'mata_kuliah_asal' => 'Mata Kuliah Tidak Diakui',
                'kode_mk_asal' => 'XX999',
                'mata_kuliah_id' => null,
                'sks_diakui' => null,
                'sks_asal' => 2,
            ]))
            ->assertSessionHasNoErrors();

        $tanpaMk = PindahanKonversi::query()->where('kode_mk_asal', 'XX999')->firstOrFail();
        $this->assertNull($tanpaMk->mata_kuliah_id);
        $this->assertSame(0, $tanpaMk->sks_diakui);

        $this->actingAs($this->admin)
            ->post(route('pindahan.konversi.setujui', [$pengajuan, $tanpaMk]))
            ->assertForbidden();
        $this->assertSame('draft', $tanpaMk->fresh()->status);

        // Ubah baris.
        $this->actingAs($this->admin)
            ->put(route('pindahan.konversi.update', [$pengajuan, $baris]), $this->payloadKonversi([
                'mata_kuliah_asal' => 'Algoritma Dasar Diperbarui',
                'sks_asal' => 4,
                'sks_diakui' => 3,
                'nilai_huruf' => 'AB',
                'nilai_angka' => 3.5,
            ]))
            ->assertSessionHasNoErrors();

        $baris->refresh();
        $this->assertSame('Algoritma Dasar Diperbarui', $baris->mata_kuliah_asal);
        $this->assertSame(4, $baris->sks_asal);
        $this->assertSame(3, $baris->sks_diakui);
        $this->assertSame('AB', $baris->nilai_huruf);

        // Hapus baris saat pengajuan masih draft.
        $this->actingAs($this->admin)
            ->delete(route('pindahan.konversi.destroy', [$pengajuan, $tanpaMk]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('pindahan_konversi', ['id' => $tanpaMk->id]);

        // Kartu ringkasan di halaman detail pengajuan.
        $this->actingAs($this->admin)
            ->get(route('pindahan.show', $pengajuan))
            ->assertOk()
            ->assertSee('Konversi Mata Kuliah')
            ->assertSee('Kelola Konversi');
    }

    public function test_setujui_tolak_baris_audit_dan_kunci_saat_pengajuan_final(): void
    {
        $pengajuan = $this->buatPengajuan();
        $baris = $this->buatKonversi($pengajuan);
        $barisTolak = $this->buatKonversi($pengajuan, [
            'mata_kuliah_asal' => 'Jaringan Komputer',
            'kode_mk_asal' => 'IF301',
            'sks_asal' => 2,
            'sks_diakui' => 2,
        ]);

        $this->actingAs($this->operator)
            ->post(route('pindahan.konversi.setujui', [$pengajuan, $baris]))
            ->assertSessionHasNoErrors();

        $baris->refresh();
        $this->assertSame('disetujui', $baris->status);
        $this->assertSame($this->operator->id, $baris->diputuskan_oleh);
        $this->assertNotNull($baris->diputuskan_at);
        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'pindahan.konversi_setuju',
            'model_type' => PindahanKonversi::class,
            'model_id' => $baris->id,
            'user_id' => $this->operator->id,
        ]);

        $this->actingAs($this->admin)
            ->post(route('pindahan.konversi.tolak', [$pengajuan, $barisTolak]), ['catatan_penolakan' => ''])
            ->assertSessionHasErrors('catatan_penolakan');

        $this->assertSame('draft', $barisTolak->fresh()->status);

        $this->actingAs($this->admin)
            ->post(route('pindahan.konversi.tolak', [$pengajuan, $barisTolak]), [
                'catatan_penolakan' => 'Mata kuliah asal tidak setara.',
            ])
            ->assertSessionHasNoErrors();

        $barisTolak->refresh();
        $this->assertSame('ditolak', $barisTolak->status);
        $this->assertSame('Mata kuliah asal tidak setara.', $barisTolak->catatan_penolakan);
        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'pindahan.konversi_tolak',
            'model_type' => PindahanKonversi::class,
            'model_id' => $barisTolak->id,
            'user_id' => $this->admin->id,
        ]);

        // Pengajuan disetujui: semua konversi terkunci read-only.
        $pengajuan->update(['status' => 'disetujui']);

        $this->actingAs($this->admin)
            ->get(route('pindahan.konversi.index', $pengajuan))
            ->assertOk()
            ->assertSee('terkunci read-only');

        $this->actingAs($this->admin)
            ->post(route('pindahan.konversi.store', $pengajuan), $this->payloadKonversi())
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->put(route('pindahan.konversi.update', [$pengajuan, $baris]), $this->payloadKonversi())
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->delete(route('pindahan.konversi.destroy', [$pengajuan, $baris]))
            ->assertForbidden();

        // Pengajuan ditolak juga terkunci untuk konversi.
        $pengajuanDitolak = $this->buatPengajuan(['status' => 'ditolak']);
        $barisDitolak = $this->buatKonversi($pengajuanDitolak);

        $this->actingAs($this->admin)
            ->post(route('pindahan.konversi.store', $pengajuanDitolak), $this->payloadKonversi())
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->post(route('pindahan.konversi.setujui', [$pengajuanDitolak, $barisDitolak]))
            ->assertForbidden();
    }

    public function test_persetujuan_pengajuan_menyimpan_total_sks_diakui(): void
    {
        $pengajuan = $this->buatPengajuan(['status' => 'menunggu']);

        $this->buatKonversi($pengajuan, ['sks_diakui' => 3, 'status' => 'disetujui']);
        $this->buatKonversi($pengajuan, [
            'mata_kuliah_asal' => 'Basis Data',
            'kode_mk_asal' => 'IF201',
            'sks_asal' => 2,
            'sks_diakui' => 2,
            'status' => 'disetujui',
        ]);
        $this->buatKonversi($pengajuan, [
            'mata_kuliah_asal' => 'Jaringan Komputer',
            'kode_mk_asal' => 'IF301',
            'sks_asal' => 4,
            'sks_diakui' => 4,
            'status' => 'draft',
        ]);
        $this->buatKonversi($pengajuan, [
            'mata_kuliah_asal' => 'Sistem Operasi',
            'kode_mk_asal' => 'IF302',
            'sks_asal' => 1,
            'sks_diakui' => 1,
            'status' => 'ditolak',
        ]);

        $this->actingAs($this->admin)
            ->post(route('pindahan.setujui', $pengajuan), [
                'nomor_sk' => 'SK/101/PINDAHAN/2026',
                'tanggal_sk' => '2026-10-10',
            ])
            ->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $this->assertSame('disetujui', $pengajuan->status);
        $this->assertSame(5, $pengajuan->total_sks_diakui);
        $this->assertNotNull($pengajuan->mahasiswa_id);
        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'pindahan.disetujui',
            'model_type' => MahasiswaPindahan::class,
            'model_id' => $pengajuan->id,
        ]);
    }

    public function test_laporan_filter_ringkasan_dan_ekspor_excel_csv_pdf(): void
    {
        $mahasiswa = $this->buatMahasiswa($this->prodi, ['nim' => '2026TI001', 'nama' => 'Mahasiswa Disetujui']);

        $disetujui = $this->buatPengajuan([
            'nama' => 'Calon Disetujui',
            'email' => 'disetujui.pindahan@example.test',
            'nim_asal' => '21099887',
            'status' => 'disetujui',
            'mahasiswa_id' => $mahasiswa->id,
            'nomor_sk' => 'SK/101/PINDAHAN/2026',
            'tanggal_sk' => '2026-10-10',
            'total_sks_diakui' => 5,
        ]);
        $this->buatKonversi($disetujui, ['sks_diakui' => 3, 'status' => 'disetujui']);
        $this->buatKonversi($disetujui, [
            'mata_kuliah_asal' => 'Basis Data',
            'kode_mk_asal' => 'IF201',
            'sks_asal' => 2,
            'sks_diakui' => 2,
            'status' => 'disetujui',
        ]);

        $draft = $this->buatPengajuan([
            'nama' => 'Calon Draft',
            'email' => 'draft.pindahan@example.test',
            'nim_asal' => '21099999',
            'prodi_id' => $this->prodiLain->id,
            'status' => 'draft',
        ]);

        $this->actingAs($this->admin)
            ->get(route('pindahan.laporan', [
                'tahun_akademik_id' => $this->tahun->id,
                'prodi_id' => $this->prodi->id,
                'status' => 'disetujui',
                'tanggal_sk_dari' => '2026-10-01',
                'tanggal_sk_sampai' => '2026-10-31',
            ]))
            ->assertOk()
            ->assertSee('Calon Disetujui')
            ->assertSee('2026TI001')
            ->assertDontSee('Calon Draft')
            ->assertSee('Mahasiswa Disetujui')
            ->assertSee('Total SKS Diakui');

        $this->actingAs($this->admin)
            ->get(route('pindahan.laporan', ['status' => 'draft']))
            ->assertOk()
            ->assertSee('Calon Draft')
            ->assertDontSee('Calon Disetujui');

        $this->actingAs($this->operator)
            ->get(route('pindahan.laporan', ['prodi_id' => $this->prodiLain->id]))
            ->assertOk()
            ->assertSee('Calon Disetujui')
            ->assertDontSee('Calon Draft');

        $query = [
            'tahun_akademik_id' => $this->tahun->id,
            'prodi_id' => $this->prodi->id,
            'status' => 'disetujui',
        ];

        $xlsx = $this->actingAs($this->admin)
            ->get(route('pindahan.laporan.ekspor.xlsx', $query));

        $xlsx->assertOk();
        $xlsx->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('rekap-pindahan-', (string) $xlsx->headers->get('Content-Disposition'));
        $this->assertStringContainsString('.xlsx', (string) $xlsx->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('PK', $xlsx->streamedContent() ?: $xlsx->getContent());

        $csv = $this->actingAs($this->admin)
            ->get(route('pindahan.laporan.ekspor.csv', $query));

        $csv->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('Content-Type'));
        $csv->assertDownload('rekap-pindahan-'.now()->format('Ymd').'.csv');
        $csvContent = $csv->streamedContent();
        $this->assertStringContainsString('Calon Disetujui', $csvContent);

        $pdf = $this->actingAs($this->admin)
            ->get(route('pindahan.laporan.pdf', $query));

        $pdf->assertOk();
        $pdf->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', (string) $pdf->getContent());

        // Ekspor rincian konversi per pengajuan.
        $xlsxDetail = $this->actingAs($this->admin)
            ->get(route('pindahan.konversi.ekspor.xlsx', $disetujui));

        $xlsxDetail->assertOk();
        $this->assertStringContainsString('konversi-21099887-', (string) $xlsxDetail->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('PK', $xlsxDetail->streamedContent() ?: $xlsxDetail->getContent());

        $csvDetail = $this->actingAs($this->admin)
            ->get(route('pindahan.konversi.ekspor.csv', $disetujui));

        $csvDetail->assertOk();
        $csvDetail->assertDownload('konversi-21099887-'.now()->format('Ymd').'.csv');
        $this->assertStringContainsString('Algoritma dan Pemrograman', $csvDetail->streamedContent());

        // PDF lampiran konversi hanya untuk pengajuan disetujui.
        $pdfLampiran = $this->actingAs($this->admin)
            ->get(route('pindahan.konversi.pdf', $disetujui));

        $pdfLampiran->assertOk();
        $pdfLampiran->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', (string) $pdfLampiran->getContent());

        $this->actingAs($this->admin)
            ->get(route('pindahan.konversi.pdf', $draft))
            ->assertForbidden();
    }

    public function test_seeder_konversi_idempoten_tiga_baris(): void
    {
        $this->seed(MahasiswaPindahanSeeder::class);
        $this->seed(MahasiswaPindahanSeeder::class);

        $this->assertSame(1, MahasiswaPindahan::query()->where('email', 'pindahan.contoh@example.test')->count());
        $this->assertSame(3, PindahanKonversi::query()->count());
        $this->assertSame(3, (int) DB::table('pindahan_konversi')->distinct()->count('kode_mk_asal'));
    }
}
