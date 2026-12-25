<?php

namespace App\Providers;

use App\Models\AkunKeuangan;
use App\Models\AnggotaPerpustakaan;
use App\Models\Aset;
use App\Models\Beasiswa;
use App\Models\Buku;
use App\Models\Cuti;
use App\Models\CutiAkademik;
use App\Models\Jabatan;
use App\Models\JenisTagihan;
use App\Models\Jurnal;
use App\Models\Kelas;
use App\Models\Krs;
use App\Models\Kuitansi;
use App\Models\Kurikulum;
use App\Models\LkdKegiatan;
use App\Models\Mahasiswa;
use App\Models\MahasiswaPindahan;
use App\Models\MutasiAset;
use App\Models\Nilai;
use App\Models\Pegawai;
use App\Models\Pembayaran;
use App\Models\Peminjaman;
use App\Models\PengaturanPerpustakaan;
use App\Models\Pengumuman;
use App\Models\PindahanKonversi;
use App\Models\PresensiPegawai;
use App\Models\RevisiNilai;
use App\Models\Skripsi;
use App\Models\Surat;
use App\Models\Tagihan;
use App\Models\TarifTagihan;
use App\Models\UnitKerja;
use App\Models\User;
use App\Models\Wisuda;
use App\Models\Yudisium;
use App\Observers\KelasObserver;
use App\Observers\NilaiObserver;
use App\Observers\PembayaranObserver;
use App\Observers\RevisiNilaiObserver;
use App\Observers\TagihanObserver;
use App\Policies\AkunKeuanganPolicy;
use App\Policies\AnggotaPerpustakaanPolicy;
use App\Policies\AsetPolicy;
use App\Policies\BeasiswaPolicy;
use App\Policies\BukuPolicy;
use App\Policies\CutiAkademikPolicy;
use App\Policies\CutiPolicy;
use App\Policies\JabatanPolicy;
use App\Policies\JenisTagihanPolicy;
use App\Policies\JurnalPolicy;
use App\Policies\KelasPolicy;
use App\Policies\KrsPolicy;
use App\Policies\KuitansiPolicy;
use App\Policies\KurikulumPolicy;
use App\Policies\LkdKegiatanPolicy;
use App\Policies\MahasiswaPindahanPolicy;
use App\Policies\MahasiswaPolicy;
use App\Policies\MutasiAsetPolicy;
use App\Policies\PegawaiPolicy;
use App\Policies\PembayaranPolicy;
use App\Policies\PeminjamanPolicy;
use App\Policies\PengaturanPerpustakaanPolicy;
use App\Policies\PengumumanPolicy;
use App\Policies\PindahanKonversiPolicy;
use App\Policies\PresensiPolicy;
use App\Policies\RevisiNilaiPolicy;
use App\Policies\SkripsiPolicy;
use App\Policies\SuratPolicy;
use App\Policies\TagihanPolicy;
use App\Policies\TarifTagihanPolicy;
use App\Policies\UnitKerjaPolicy;
use App\Policies\WisudaPolicy;
use App\Policies\YudisiumPolicy;
use App\Services\AuditLogService;
use App\Services\Feeder\FeederClient;
use App\Services\Feeder\FeederClientInterface;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Events\PermissionAttachedEvent;
use Spatie\Permission\Events\PermissionDetachedEvent;
use Spatie\Permission\Events\RoleAttachedEvent;
use Spatie\Permission\Events\RoleDetachedEvent;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(FeederClientInterface::class, FeederClient::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::defaultView('pagination.sederhana');

        Carbon::setLocale(config('app.locale'));

        $uploadDir = public_path('uploads');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }
        @chmod($uploadDir, 0775);
        Gate::policy(Kurikulum::class, KurikulumPolicy::class);
        Gate::policy(Kelas::class, KelasPolicy::class);
        Gate::policy(Krs::class, KrsPolicy::class);
        Gate::policy(Mahasiswa::class, MahasiswaPolicy::class);
        Gate::policy(MahasiswaPindahan::class, MahasiswaPindahanPolicy::class);
        Gate::policy(PindahanKonversi::class, PindahanKonversiPolicy::class);
        Gate::policy(JenisTagihan::class, JenisTagihanPolicy::class);
        Gate::policy(TarifTagihan::class, TarifTagihanPolicy::class);
        Gate::policy(Beasiswa::class, BeasiswaPolicy::class);
        Gate::policy(Tagihan::class, TagihanPolicy::class);
        Gate::policy(Pembayaran::class, PembayaranPolicy::class);
        Gate::policy(Kuitansi::class, KuitansiPolicy::class);
        Gate::policy(UnitKerja::class, UnitKerjaPolicy::class);
        Gate::policy(Jabatan::class, JabatanPolicy::class);
        Gate::policy(Pegawai::class, PegawaiPolicy::class);
        Gate::policy(PresensiPegawai::class, PresensiPolicy::class);
        Gate::policy(Cuti::class, CutiPolicy::class);
        Gate::policy(CutiAkademik::class, CutiAkademikPolicy::class);
        Gate::policy(RevisiNilai::class, RevisiNilaiPolicy::class);
        Gate::policy(Buku::class, BukuPolicy::class);
        Gate::policy(AnggotaPerpustakaan::class, AnggotaPerpustakaanPolicy::class);
        Gate::policy(Peminjaman::class, PeminjamanPolicy::class);
        Gate::policy(PengaturanPerpustakaan::class, PengaturanPerpustakaanPolicy::class);
        Gate::policy(Aset::class, AsetPolicy::class);
        Gate::policy(MutasiAset::class, MutasiAsetPolicy::class);
        Gate::policy(Surat::class, SuratPolicy::class);
        Gate::policy(Pengumuman::class, PengumumanPolicy::class);
        Gate::policy(Skripsi::class, SkripsiPolicy::class);
        Gate::policy(Yudisium::class, YudisiumPolicy::class);
        Gate::policy(Wisuda::class, WisudaPolicy::class);
        Gate::policy(Jurnal::class, JurnalPolicy::class);
        Gate::policy(AkunKeuangan::class, AkunKeuanganPolicy::class);
        Gate::policy(LkdKegiatan::class, LkdKegiatanPolicy::class);

        Nilai::observe(NilaiObserver::class);

        $uploadDir = public_path('uploads');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }
        @chmod($uploadDir, 0775);
        Kelas::observe(KelasObserver::class);
        RevisiNilai::observe(RevisiNilaiObserver::class);
        Pembayaran::observe(PembayaranObserver::class);

        $uploadDir = public_path('uploads');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }
        @chmod($uploadDir, 0775);
        Tagihan::observe(TagihanObserver::class);

        Event::listen(RoleAttachedEvent::class, function (RoleAttachedEvent $event): void {
            if (! $event->model instanceof User) {
                return;
            }

            app(AuditLogService::class)->catat(
                'peran.ditambahkan',
                User::class,
                $event->model->getKey(),
                null,
                ['peran' => $this->namaItem($event->rolesOrIds)],
            );
        });

        Event::listen(RoleDetachedEvent::class, function (RoleDetachedEvent $event): void {
            if (! $event->model instanceof User) {
                return;
            }

            app(AuditLogService::class)->catat(
                'peran.dihapus',
                User::class,
                $event->model->getKey(),
                ['peran' => $this->namaItem($event->rolesOrIds)],
                null,
            );
        });

        Event::listen(PermissionAttachedEvent::class, function (PermissionAttachedEvent $event): void {
            if (! $event->model instanceof User) {
                return;
            }

            app(AuditLogService::class)->catat(
                'hak_akses.ditambahkan',
                User::class,
                $event->model->getKey(),
                null,
                ['hak_akses' => $this->namaItem($event->permissionsOrIds)],
            );
        });

        Event::listen(PermissionDetachedEvent::class, function (PermissionDetachedEvent $event): void {
            if (! $event->model instanceof User) {
                return;
            }

            app(AuditLogService::class)->catat(
                'hak_akses.dihapus',
                User::class,
                $event->model->getKey(),
                ['hak_akses' => $this->namaItem($event->permissionsOrIds)],
                null,
            );
        });
    }

    /**
     * Ambil nama peran/hak akses dari objek atau ID yang dikirim event Spatie.
     *
     * @return array<int, string>
     */
    private function namaItem(mixed $daftar): array
    {
        $kumpulan = $daftar instanceof Collection ? $daftar->all() : (array) $daftar;

        return collect($kumpulan)
            ->map(function ($item): ?string {
                if (is_object($item)) {
                    return isset($item->name) ? (string) $item->name : null;
                }

                if (is_numeric($item)) {
                    return (string) (Role::find($item)?->name
                        ?? Permission::find($item)?->name
                        ?? $item);
                }

                return is_string($item) ? $item : null;
            })
            ->filter()
            ->values()
            ->all();
    }
}
