<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\MahasiswaPindahan;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use App\Models\User;
use App\Support\MenuNavigasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class Batch19aMahasiswaPindahanTest extends TestCase
{
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodi;

    private Prodi $prodiLain;

    private TahunAkademik $tahun;

    private User $admin;

    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('unggahan');

        $this->prodi = $this->buatProdi('TI');
        $this->prodiLain = $this->buatProdi('SI');
        $this->tahun = $this->buatTahunAkademik();

        $this->admin = $this->pengguna('admin_akademik');

        $this->operator = $this->pengguna('operator_prodi');
        $this->operator->update(['prodi_id' => $this->prodi->id]);
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function payload(array $override = []): array
    {
        return array_merge([
            'nama' => 'Siti Aminah',
            'nik' => '3273010101010002',
            'nisn' => '0098765432',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2004-05-12',
            'no_hp' => '081234567890',
            'email' => 'siti.pindahan@example.test',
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
        ], $override);
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, UploadedFile>
     */
    private function berkas(array $override = []): array
    {
        return array_merge([
            'transkrip' => UploadedFile::fake()->create('transkrip.pdf', 120, 'application/pdf'),
            'surat_pindah' => UploadedFile::fake()->create('surat-pindah.pdf', 120, 'application/pdf'),
            'akreditasi' => UploadedFile::fake()->create('akreditasi.pdf', 120, 'application/pdf'),
        ], $override);
    }

    /**
     * @param  array<string, mixed>  $override
     */
    private function simpanDraft(array $override = []): MahasiswaPindahan
    {
        $this->actingAs($this->admin)
            ->post(route('pindahan.store'), array_merge($this->payload($override), $this->berkas()))
            ->assertSessionHasNoErrors();

        return MahasiswaPindahan::query()->latest('id')->firstOrFail();
    }

    public function test_akses_menu_peran_dan_batas_prodi_operator(): void
    {
        $pindahan = $this->simpanDraft();

        $menu = collect(MenuNavigasi::untuk($this->admin))
            ->flatMap(fn (array $grup) => $grup['items']);

        $this->assertTrue($menu->contains(
            fn (array $item) => $item['label'] === 'Mahasiswa Pindahan' && $item['rute'] === 'pindahan.index',
        ));

        $this->actingAs($this->admin)
            ->get(route('pindahan.index'))
            ->assertOk()
            ->assertSee($pindahan->nama);

        $this->actingAs($this->admin)
            ->get(route('pindahan.create'))
            ->assertOk();

        $superAdmin = $this->pengguna('super_admin');

        $this->actingAs($superAdmin)
            ->get(route('pindahan.index'))
            ->assertOk();

        $this->actingAs($this->operator)
            ->get(route('pindahan.show', $pindahan))
            ->assertOk();

        $this->actingAs($this->operator)
            ->get(route('pindahan.create'))
            ->assertOk();

        // Operator prodi dipaksa memakai prodi sendiri walau mengirim prodi lain.
        $this->actingAs($this->operator)
            ->post(route('pindahan.store'), array_merge(
                $this->payload([
                    'nama' => 'Pendaftar Operator',
                    'email' => 'operator.pindahan@example.test',
                    'prodi_id' => $this->prodiLain->id,
                ]),
                $this->berkas(),
            ))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('mahasiswa_pindahan', [
            'email' => 'operator.pindahan@example.test',
            'prodi_id' => $this->prodi->id,
        ]);

        $operatorLain = $this->pengguna('operator_prodi');
        $operatorLain->update(['prodi_id' => $this->prodiLain->id]);

        $this->actingAs($operatorLain)
            ->get(route('pindahan.index'))
            ->assertOk()
            ->assertDontSee($pindahan->nama);

        $this->actingAs($operatorLain)
            ->get(route('pindahan.show', $pindahan))
            ->assertForbidden();

        $this->actingAs($operatorLain)
            ->get(route('pindahan.edit', $pindahan))
            ->assertForbidden();

        $this->actingAs($operatorLain)
            ->post(route('pindahan.ajukan', $pindahan))
            ->assertForbidden();

        foreach (['mahasiswa', 'dosen', 'admin_keuangan', 'admin_pmb'] as $peran) {
            $akun = $this->pengguna($peran);

            $this->actingAs($akun)
                ->get(route('pindahan.index'))
                ->assertForbidden();

            $this->actingAs($akun)
                ->get(route('pindahan.show', $pindahan))
                ->assertForbidden();
        }
    }

    public function test_crud_draft_validasi_berkas_pencarian_dan_hapus(): void
    {
        $this->actingAs($this->admin)
            ->get(route('pindahan.create'))
            ->assertOk()
            ->assertSee('Formulir Mahasiswa Pindahan');

        // Berkas wajib belum dikirim.
        $this->actingAs($this->admin)
            ->post(route('pindahan.store'), $this->payload())
            ->assertSessionHasErrors(['transkrip', 'surat_pindah']);

        // Format salah dan ukuran melebihi 4 MB.
        $this->actingAs($this->admin)
            ->post(route('pindahan.store'), array_merge($this->payload(), $this->berkas([
                'transkrip' => UploadedFile::fake()->create('virus.exe', 10, 'application/octet-stream'),
                'surat_pindah' => UploadedFile::fake()->create('surat-besar.pdf', 5000, 'application/pdf'),
            ])))
            ->assertSessionHasErrors(['transkrip', 'surat_pindah']);

        $this->actingAs($this->admin)
            ->post(route('pindahan.store'), array_merge($this->payload(), $this->berkas()))
            ->assertRedirect(route('pindahan.index'));

        $pindahan = MahasiswaPindahan::query()->firstOrFail();

        $this->assertSame('draft', $pindahan->status);
        $this->assertSame('21099887', $pindahan->nim_asal);
        $this->assertStringStartsWith('pindahan/', $pindahan->transkrip);
        $this->assertStringStartsWith('pindahan/', $pindahan->surat_pindah);
        $this->assertStringStartsWith('pindahan/', $pindahan->akreditasi);
        Storage::disk('unggahan')->assertExists($pindahan->transkrip);
        Storage::disk('unggahan')->assertExists($pindahan->surat_pindah);

        $this->actingAs($this->admin)
            ->get(route('pindahan.show', $pindahan))
            ->assertOk()
            ->assertSee($pindahan->nama)
            ->assertSee('Universitas Contoh Nusantara')
            ->assertSee('Riwayat Proses')
            ->assertSee('Unduh Transkrip Nilai')
            ->assertSee('Unduh Surat Pindah');

        $this->actingAs($this->admin)
            ->get(route('pindahan.berkas', [$pindahan, 'transkrip']))
            ->assertOk();

        // Pencarian dan filter status.
        $this->actingAs($this->admin)
            ->get(route('pindahan.index', ['status' => 'draft', 'q' => 'Universitas Contoh']))
            ->assertOk()
            ->assertSee($pindahan->nama);

        $this->actingAs($this->admin)
            ->get(route('pindahan.index', ['status' => 'disetujui']))
            ->assertOk()
            ->assertDontSee($pindahan->nama);

        // Edit dan update draft tanpa mengganti berkas.
        $this->actingAs($this->admin)
            ->get(route('pindahan.edit', $pindahan))
            ->assertOk()
            ->assertSee('Formulir Mahasiswa Pindahan');

        $this->actingAs($this->admin)
            ->put(route('pindahan.update', $pindahan), $this->payload([
                'alamat' => 'Jl. Melati No. 20, Bandung',
                'akreditasi_prodi_asal' => 'Unggul',
            ]))
            ->assertRedirect(route('pindahan.index'));

        $pindahan->refresh();
        $this->assertSame('Jl. Melati No. 20, Bandung', $pindahan->alamat);
        $this->assertSame('Unggul', $pindahan->akreditasi_prodi_asal);
        Storage::disk('unggahan')->assertExists($pindahan->transkrip);

        $pathTranskrip = $pindahan->transkrip;

        $this->actingAs($this->admin)
            ->delete(route('pindahan.destroy', $pindahan))
            ->assertRedirect(route('pindahan.index'));

        $this->assertDatabaseMissing('mahasiswa_pindahan', ['id' => $pindahan->id]);
        Storage::disk('unggahan')->assertMissing($pathTranskrip);
    }

    public function test_alur_ajukan_verifikasi_dan_setujui_membuat_mahasiswa_user_riwayat_audit(): void
    {
        $pindahan = $this->simpanDraft([
            'nama' => 'Siti Aminah',
            'email' => 'siti.pindahan@example.test',
            'tanggal_lahir' => '2004-05-12',
            'angkatan' => 2026,
        ]);

        $jumlahMahasiswaAwal = Mahasiswa::query()->count();

        // Ajukan oleh operator prodi tujuan.
        $this->actingAs($this->operator)
            ->post(route('pindahan.ajukan', $pindahan))
            ->assertRedirect(route('pindahan.show', $pindahan))
            ->assertSessionHasNoErrors();

        $pindahan->refresh();
        $this->assertSame('menunggu', $pindahan->status);
        $this->assertSame($this->operator->id, $pindahan->diajukan_oleh);

        // Verifikasi oleh admin akademik.
        $this->actingAs($this->admin)
            ->post(route('pindahan.verifikasi', $pindahan), [
                'catatan_verifikasi' => 'Berkas lengkap dan memenuhi syarat.',
            ])
            ->assertSessionHasNoErrors();

        $pindahan->refresh();
        $this->assertSame('diverifikasi', $pindahan->status);
        $this->assertSame('Berkas lengkap dan memenuhi syarat.', $pindahan->catatan_verifikasi);
        $this->assertSame($this->admin->id, $pindahan->diverifikasi_oleh);

        // Setujui dengan nomor SK manual.
        $this->actingAs($this->admin)
            ->post(route('pindahan.setujui', $pindahan), [
                'nomor_sk' => 'SK/045/PINDAHAN/2026',
                'tanggal_sk' => '2026-09-01',
            ])
            ->assertSessionHasNoErrors();

        $pindahan->refresh();

        $this->assertSame('disetujui', $pindahan->status);
        $this->assertSame('SK/045/PINDAHAN/2026', $pindahan->nomor_sk);
        $this->assertSame('2026-09-01', $pindahan->tanggal_sk?->toDateString());
        $this->assertNotNull($pindahan->mahasiswa_id);
        $this->assertSame($this->admin->id, $pindahan->diproses_oleh);
        $this->assertSame('21099887', $pindahan->nim_asal);

        $mahasiswa = Mahasiswa::query()->findOrFail($pindahan->mahasiswa_id);

        $this->assertSame($jumlahMahasiswaAwal + 1, Mahasiswa::query()->count());
        $this->assertSame('Siti Aminah', $mahasiswa->nama);
        $this->assertSame('2026TI001', $mahasiswa->nim);
        $this->assertSame($this->prodi->id, $mahasiswa->prodi_id);
        $this->assertSame(2026, $mahasiswa->angkatan);
        $this->assertSame('aktif', $mahasiswa->status);
        $this->assertSame('3273010101010002', $mahasiswa->nik);
        $this->assertSame('0098765432', $mahasiswa->nisn);
        $this->assertNotNull($mahasiswa->tanggal_masuk);

        $akun = User::query()->findOrFail($mahasiswa->user_id);
        $this->assertSame('siti.pindahan@example.test', $akun->email);
        $this->assertTrue($akun->hasRole('mahasiswa'));
        $this->assertTrue(Hash::check('12052004', $akun->password));

        $this->assertDatabaseHas('riwayat_status_mahasiswa', [
            'mahasiswa_id' => $mahasiswa->id,
            'status' => 'pindahan',
            'nomor_sk' => 'SK/045/PINDAHAN/2026',
        ]);
        $this->assertStringContainsString(
            'Universitas Contoh Nusantara',
            (string) $mahasiswa->riwayatStatus()->first()?->alasan,
        );

        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'pindahan.disetujui',
            'model_type' => MahasiswaPindahan::class,
            'model_id' => $pindahan->id,
            'user_id' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)
            ->get(route('pindahan.show', $pindahan))
            ->assertOk()
            ->assertSee('2026TI001')
            ->assertSee('SK/045/PINDAHAN/2026')
            ->assertSee('Disetujui');
    }

    public function test_setujui_tanpa_nomor_sk_mengisi_nomor_otomatis(): void
    {
        $pindahan = $this->simpanDraft();

        $this->actingAs($this->admin)
            ->post(route('pindahan.ajukan', $pindahan))
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin)
            ->post(route('pindahan.setujui', $pindahan))
            ->assertSessionHasNoErrors();

        $pindahan->refresh();
        $this->assertSame('disetujui', $pindahan->status);
        $this->assertNotNull($pindahan->nomor_sk);
        $this->assertStringContainsString('/PINDAHAN/', $pindahan->nomor_sk);
        $this->assertNotNull($pindahan->tanggal_sk);
    }

    public function test_tolak_wajib_alasan_dan_pengajuan_disetujui_tidak_bisa_diedit(): void
    {
        $pindahan = $this->simpanDraft([
            'email' => 'ditolak.pindahan@example.test',
        ]);

        $this->actingAs($this->admin)
            ->post(route('pindahan.ajukan', $pindahan))
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin)
            ->post(route('pindahan.tolak', $pindahan), ['alasan_penolakan' => ''])
            ->assertSessionHasErrors('alasan_penolakan');

        $this->assertSame('menunggu', $pindahan->fresh()->status);

        $this->actingAs($this->operator)
            ->post(route('pindahan.tolak', $pindahan), [
                'alasan_penolakan' => 'Transkrip nilai belum dilegalisir.',
            ])
            ->assertSessionHasNoErrors();

        $pindahan->refresh();
        $this->assertSame('ditolak', $pindahan->status);
        $this->assertSame('Transkrip nilai belum dilegalisir.', $pindahan->alasan_penolakan);
        $this->assertSame($this->operator->id, $pindahan->diproses_oleh);
        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'pindahan.ditolak',
            'model_type' => MahasiswaPindahan::class,
            'model_id' => $pindahan->id,
        ]);

        // Pengajuan ditolak tetap tidak bisa dihapus, tetapi bisa diedit dan diajukan ulang.
        $this->actingAs($this->admin)->delete(route('pindahan.destroy', $pindahan))->assertForbidden();

        // Pengajuan disetujui bersifat final.
        $disetujui = $this->simpanDraft([
            'nama' => 'Mahasiswa Disetujui',
            'email' => 'disetujui.pindahan@example.test',
        ]);

        $this->actingAs($this->admin)->post(route('pindahan.ajukan', $disetujui))->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('pindahan.setujui', $disetujui))->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->get(route('pindahan.edit', $disetujui))->assertForbidden();
        $this->actingAs($this->admin)->put(route('pindahan.update', $disetujui), $this->payload([
            'email' => 'disetujui.pindahan@example.test',
        ]))->assertForbidden();
        $this->actingAs($this->admin)->delete(route('pindahan.destroy', $disetujui))->assertForbidden();
        $this->actingAs($this->admin)->post(route('pindahan.setujui', $disetujui))->assertForbidden();
    }

    public function test_tolak_edit_ganti_berkas_ajukan_ulang_lalu_setujui(): void
    {
        $pindahan = $this->simpanDraft([
            'nama' => 'Calon Revisi',
            'email' => 'revisi.pindahan@example.test',
        ]);

        $pathTranskripLama = $pindahan->transkrip;
        $pathSuratLama = $pindahan->surat_pindah;

        $this->actingAs($this->admin)
            ->post(route('pindahan.ajukan', $pindahan))
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin)
            ->post(route('pindahan.verifikasi', $pindahan), [
                'catatan_verifikasi' => 'Catatan verifikasi lama.',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin)
            ->post(route('pindahan.tolak', $pindahan), [
                'alasan_penolakan' => 'Transkrip kurang lengkap.',
            ])
            ->assertSessionHasNoErrors();

        $pindahan->refresh();
        $this->assertSame('ditolak', $pindahan->status);
        $tanggalPengajuanLama = $pindahan->diajukan_at?->copy();

        // Tombol dan catatan penolakan tampil di index, show, dan form edit.
        $this->actingAs($this->admin)
            ->get(route('pindahan.index'))
            ->assertOk()
            ->assertSee('Ajukan Ulang');

        $this->actingAs($this->admin)
            ->get(route('pindahan.show', $pindahan))
            ->assertOk()
            ->assertSee('Ajukan Ulang')
            ->assertSee('Transkrip kurang lengkap.');

        $this->actingAs($this->admin)
            ->get(route('pindahan.edit', $pindahan))
            ->assertOk()
            ->assertSee('Pengajuan sebelumnya ditolak')
            ->assertSee('Transkrip kurang lengkap.');

        $this->travel(2)->hours();

        // Operator prodi tujuan dapat memperbaiki data dan mengganti satu berkas.
        $this->actingAs($this->operator)
            ->put(route('pindahan.update', $pindahan), array_merge(
                $this->payload([
                    'nama' => 'Calon Revisi Diperbaiki',
                    'email' => 'revisi.pindahan@example.test',
                    'alamat' => 'Alamat baru setelah perbaikan',
                ]),
                [
                    'transkrip' => UploadedFile::fake()->create('transkrip-baru.pdf', 150, 'application/pdf'),
                ],
            ))
            ->assertSessionHasNoErrors();

        $pindahan->refresh();
        $this->assertSame('ditolak', $pindahan->status);
        $this->assertSame('Calon Revisi Diperbaiki', $pindahan->nama);
        $this->assertSame('Alamat baru setelah perbaikan', $pindahan->alamat);
        $this->assertNotSame($pathTranskripLama, $pindahan->transkrip);
        $this->assertStringStartsWith('pindahan/', $pindahan->transkrip);
        Storage::disk('unggahan')->assertMissing($pathTranskripLama);
        Storage::disk('unggahan')->assertExists($pindahan->transkrip);
        $this->assertSame($pathSuratLama, $pindahan->surat_pindah);

        // Ajukan ulang: status kembali menunggu dan catatan lama dibersihkan.
        $this->actingAs($this->operator)
            ->post(route('pindahan.ajukan', $pindahan))
            ->assertSessionHasNoErrors();

        $pindahan->refresh();
        $this->assertSame('menunggu', $pindahan->status);
        $this->assertNull($pindahan->alasan_penolakan);
        $this->assertNull($pindahan->catatan_verifikasi);
        $this->assertNull($pindahan->diverifikasi_oleh);
        $this->assertSame($this->operator->id, $pindahan->diajukan_oleh);
        $this->assertNotNull($pindahan->diajukan_at);
        $this->assertTrue($tanggalPengajuanLama === null || $pindahan->diajukan_at->greaterThan($tanggalPengajuanLama));

        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'pindahan.diajukan_ulang',
            'model_type' => MahasiswaPindahan::class,
            'model_id' => $pindahan->id,
            'user_id' => $this->operator->id,
        ]);

        $this->actingAs($this->admin)
            ->post(route('pindahan.verifikasi', $pindahan), [
                'catatan_verifikasi' => 'Berkas sudah lengkap.',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin)
            ->post(route('pindahan.setujui', $pindahan), [
                'nomor_sk' => 'SK/099/PINDAHAN/2026',
                'tanggal_sk' => '2026-10-05',
            ])
            ->assertSessionHasNoErrors();

        $pindahan->refresh();
        $this->assertSame('disetujui', $pindahan->status);
        $this->assertNotNull($pindahan->mahasiswa_id);

        $mahasiswa = Mahasiswa::query()->findOrFail($pindahan->mahasiswa_id);
        $this->assertSame('Calon Revisi Diperbaiki', $mahasiswa->nama);
        $this->assertSame('revisi.pindahan@example.test', $mahasiswa->email);
    }

    public function test_cetak_pdf_bukti_dan_sk_pindah(): void
    {
        $pindahan = $this->simpanDraft();

        $bukti = $this->actingAs($this->admin)
            ->get(route('pindahan.bukti-pdf', $pindahan));

        $bukti->assertOk();
        $bukti->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $bukti->getContent());

        $this->actingAs($this->admin)
            ->get(route('pindahan.sk-pdf', $pindahan))
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->post(route('pindahan.ajukan', $pindahan))
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin)
            ->post(route('pindahan.setujui', $pindahan), [
                'nomor_sk' => 'SK/090/PINDAHAN/2026',
                'tanggal_sk' => '2026-10-01',
            ])
            ->assertSessionHasNoErrors();

        $sk = $this->actingAs($this->admin)
            ->get(route('pindahan.sk-pdf', $pindahan));

        $sk->assertOk();
        $sk->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $sk->getContent());
    }
}
