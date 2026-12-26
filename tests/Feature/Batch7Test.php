<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\MenuNavigasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class Batch7Test extends TestCase
{
    use MembuatDataSiakad;
    use RefreshDatabase;

    /**
     * @return array<int, string>
     */
    private function modulKeys(User $pengguna): array
    {
        return array_column(MenuNavigasi::untuk($pengguna), 'kunci');
    }

    public function test_menu_super_admin_memuat_semua_modul_dan_item_yang_benar(): void
    {
        $this->buatFakultas('FT');
        $superAdmin = $this->pengguna('super_admin');

        $this->actingAs($superAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder([
                'Dasbor',
                'Master Data',
                'SIAKAD',
                'LMS',
                'Keuangan',
                'SDM',
                'PMB',
                'Penunjang',
                'SPMI & AMI',
                'PDDIKTI',
                'Website',
                'Akun',
            ])
            ->assertSeeInOrder([
                'Fakultas',
                'Program Studi',
                'Tahun Akademik',
                'Mahasiswa',
                'Dosen',
                'Mata Kuliah',
                'Impor Data',
            ])
            ->assertSee('Kurikulum')
            ->assertSee('Pengaturan Nilai')
            ->assertSee('Jenis Tagihan')
            ->assertSee('Laporan Keuangan')
            ->assertSee('Unit Kerja')
            ->assertSee('Honor Mengajar')
            ->assertSee('Gelombang PMB')
            ->assertSee('Data Pendaftar')
            ->assertSee('Data Buku')
            ->assertSee('Inventaris Aset')
            ->assertSee('Surat Menyurat')
            ->assertSee('Standar Mutu')
            ->assertSee('Dokumen Mutu')
            ->assertSee('Siklus PPEPP')
            ->assertSee('Laporan Mutu')
            ->assertSee('SPMI')
            ->assertSee('AMI')
            ->assertSee('Akreditasi')
            ->assertSee('Sinkron PDDIKTI')
            ->assertSee('Laporan PDDikti')
            ->assertSee('Konten Website')
            ->assertSee('Landing Page')
            ->assertSee('Ubah Kata Sandi')
            ->assertSee('Pengaturan Sistem')
            ->assertSee('Backup Database');
    }

    public function test_drawer_hp_memuat_semua_modul_dan_tidak_ada_menu_ganda(): void
    {
        $this->buatFakultas('FT');
        $superAdmin = $this->pengguna('super_admin');
        $modul = MenuNavigasi::untuk($superAdmin);

        $this->assertSame(
            ['dasbor', 'master', 'siakad', 'lms', 'keuangan', 'sdm', 'pmb', 'penunjang', 'spmi', 'pddikti', 'website', 'akun'],
            array_column($modul, 'kunci'),
        );

        $respons = $this->actingAs($superAdmin)->get(route('dashboard'))->assertOk();
        $html = (string) $respons->getContent();

        $respons->assertSee('id="menu-samping"', false)
            ->assertSee('data-menu-toggle', false)
            ->assertSee('aria-label="Buka menu"', false)
            ->assertSee('lg:translate-x-0', false)
            ->assertSee('data-menu-group-toggle', false);

        $awal = strpos($html, '<aside id="menu-samping"');
        $akhir = strpos($html, '</aside>');
        $this->assertNotFalse($awal);
        $this->assertNotFalse($akhir);
        $menu = substr($html, $awal, $akhir - $awal);

        foreach ($modul as $grup) {
            if (! $grup['langsung']) {
                $respons->assertSee('data-menu-modul="'.$grup['kunci'].'"', false);
                $respons->assertSee('aria-controls="menu-grup-'.$grup['kunci'].'"', false);
                $respons->assertSee('id="menu-grup-'.$grup['kunci'].'"', false);
            }

            foreach ($grup['items'] as $item) {
                $url = route($item['rute']);

                $this->assertSame(
                    1,
                    substr_count($menu, 'href="'.$url.'"'),
                    'Menu ganda atau hilang: '.$item['label'].' ('.$url.')',
                );
            }
        }
    }

    public function test_role_terbatas_hanya_melihat_modul_yang_diizinkan(): void
    {
        $mahasiswa = $this->pengguna('mahasiswa');
        $this->assertSame(['dasbor', 'siakad', 'lms', 'keuangan', 'penunjang', 'spmi', 'akun'], $this->modulKeys($mahasiswa));

        $this->actingAs($mahasiswa)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Kartu Rencana Studi')
            ->assertSee('Tagihan Saya')
            ->assertSee('Surat Keterangan')
            ->assertSee('Ubah Kata Sandi')
            ->assertDontSee('data-menu-modul="master"', false)
            ->assertDontSee('data-menu-modul="sdm"', false)
            ->assertDontSee('data-menu-modul="pmb"', false)
            ->assertDontSee('data-menu-modul="pddikti"', false)
            ->assertDontSee('data-menu-modul="website"', false)
            ->assertDontSee('Pengaturan Sistem')
            ->assertDontSee('Backup Database')
            ->assertDontSee('Sinkron PDDIKTI')
            ->assertSee('Informasi Mutu')
            ->assertDontSee('Standar Mutu')
            ->assertDontSee('Auditor');

        $dosen = $this->pengguna('dosen');
        $this->assertSame(['dasbor', 'siakad', 'lms', 'sdm', 'penunjang', 'spmi', 'akun'], $this->modulKeys($dosen));

        $this->actingAs($dosen)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Presensi Saya')
            ->assertSee('Honor Saya')
            ->assertSee('Informasi Mutu')
            ->assertDontSee('Standar Mutu')
            ->assertDontSee('Gelombang PMB')
            ->assertDontSee('Data Pendaftar')
            ->assertDontSee('data-menu-modul="keuangan"', false)
            ->assertDontSee('data-menu-modul="master"', false);

        $adminAkademik = $this->pengguna('admin_akademik');
        $this->assertSame(['dasbor', 'master', 'siakad', 'lms', 'penunjang', 'spmi', 'akun'], $this->modulKeys($adminAkademik));

        $this->actingAs($adminAkademik)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Impor Data')
            ->assertSee('Pengaturan Nilai')
            ->assertSee('Standar Mutu')
            ->assertSee('Dokumen Mutu')
            ->assertSee('Akreditasi')
            ->assertDontSee('Pengaturan Sistem')
            ->assertDontSee('Konten Website')
            ->assertDontSee('Backup Database')
            ->assertDontSee('Sinkron PDDIKTI');

        $adminPmb = $this->pengguna('admin_pmb');
        $this->assertSame(['dasbor', 'pmb', 'penunjang', 'spmi', 'pddikti', 'akun'], $this->modulKeys($adminPmb));

        $this->actingAs($adminPmb)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Gelombang PMB')
            ->assertSee('Laporan PDDikti')
            ->assertDontSee('Sinkron PDDIKTI')
            ->assertDontSee('Konten Website');
    }

    public function test_grup_modul_aktif_terbuka_otomatis_dan_modul_lain_tertutup(): void
    {
        $adminAkademik = $this->pengguna('admin_akademik');

        $this->actingAs($adminAkademik)
            ->get(route('prodi.index'))
            ->assertOk()
            ->assertSee('aria-controls="menu-grup-master" aria-expanded="true"', false)
            ->assertSee('id="menu-grup-master" class="app-menu-panel mt-1 space-y-0.5">', false)
            ->assertSee('aria-controls="menu-grup-siakad" aria-expanded="false"', false)
            ->assertSee('id="menu-grup-siakad" class="app-menu-panel mt-1 space-y-0.5 hidden">', false)
            ->assertSee('Master Data');
    }

    public function test_semua_menu_lama_tetap_ada_tepat_satu_kali(): void
    {
        $this->buatFakultas('FT');
        $superAdmin = $this->pengguna('super_admin');
        $modul = MenuNavigasi::untuk($superAdmin);
        $rute = [];

        foreach ($modul as $grup) {
            foreach ($grup['items'] as $item) {
                $rute[] = $item['rute'];
            }
        }

        $this->assertSame(count($rute), count(array_unique($rute)), 'Ada rute menu yang ganda.');

        $wajib = [
            'dashboard',
            'fakultas.index',
            'prodi.index',
            'tahun-akademik.index',
            'mahasiswa.index',
            'dosen.index',
            'mata-kuliah.index',
            'master.impor.index',
            'kurikulum.index',
            'kelas.index',
            'persetujuan-krs.index',
            'pemantauan-krs.index',
            'revisi-nilai.index',
            'cuti-akademik.index',
            'pindahan.index',
            'pindahan.laporan',
            'riwayat-status.index',
            'skripsi.index',
            'yudisium.index',
            'laporan-akademik.index',
            'laporan-pengajar.index',
            'bkd.lembar',
            'bkd-kegiatan.index',
            'bkd.rekap',
            'bkd.lkd.index',
            'bkd.lkd.verifikasi.index',
            'wisuda.index',
            'mbkm.index',
            'rpl.index',
            'blok-akademik.index',
            'pengaturan-nilai.index',
            'perwalian.index',
            'repositori.admin.index',
            'lms.kelas.index',
            'keuangan.jenis-tagihan.index',
            'keuangan.tarif.index',
            'keuangan.beasiswa.index',
            'keuangan.tagihan.index',
            'keuangan.pembayaran.index',
            'keuangan.pembayaran.qris',
            'keuangan.qris.pengaturan',
            'keuangan.jurnal.index',
            'keuangan.akun.index',
            'keuangan.neraca.index',
            'keuangan.rekap.index',
            'keuangan.tunggakan.index',
            'keuangan.kuitansi.index',
            'keuangan.laporan.index',
            'sdm.unit-kerja.index',
            'sdm.jabatan.index',
            'sdm.pegawai.index',
            'sdm.presensi.index',
            'sdm.cuti.index',
            'sdm.honor.index',
            'pmb.gelombang.index',
            'pmb.jalur.index',
            'pmb.pendaftaran.index',
            'pmb.seleksi.index',
            'pmb.pengaturan.edit',
            'perpustakaan.buku.index',
            'perpustakaan.kategori.index',
            'perpustakaan.anggota.index',
            'perpustakaan.peminjaman.index',
            'perpustakaan.reservasi.index',
            'perpustakaan.denda.index',
            'perpustakaan.notifikasi.index',
            'perpustakaan.label.index',
            'perpustakaan.laporan.index',
            'perpustakaan.katalog.index',
            'inventaris.aset.index',
            'inventaris.laporan.index',
            'surat.index',
            'surat.pengajuan.index',
            'surat.template.form',
            'pengumuman.kelola.index',
            'pengumuman.index',
            'spmi.index',
            'spmi.standar.index',
            'spmi.dokumen.index',
            'spmi.siklus.index',
            'spmi.laporan.index',
            'spmi.master.index',
            'spmi.templat.index',
            'ami.index',
            'ami.periode.index',
            'ami.auditor.index',
            'ami.tugas.index',
            'ami.instrumen.index',
            'ami.temuan.index',
            'ami.checklist.index',
            'ami.laporan.index',
            'rtm.index',
            'akreditasi.index',
            'spmi.impor.index',
            'feeder.index',
            'pmb.laporan.index',
            'konten-website.edit',
            'beranda',
            'password.edit',
            'audit-log.index',
            'pengaturan-sistem.edit',
            'backup.index',
            'obe.cpl.index',
        ];

        foreach ($wajib as $nama) {
            $this->assertTrue(Route::has($nama), 'Route tidak ada: '.$nama);
            $this->assertSame(1, count(array_keys($rute, $nama, true)), 'Menu hilang atau ganda: '.$nama);
        }

        $this->assertSame(count($wajib), count($rute));
    }
}
