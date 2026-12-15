<?php

namespace App\Providers;

use App\Models\Beasiswa;
use App\Models\Cuti;
use App\Models\Jabatan;
use App\Models\JenisTagihan;
use App\Models\Kelas;
use App\Models\Krs;
use App\Models\Kuitansi;
use App\Models\Kurikulum;
use App\Models\Mahasiswa;
use App\Models\Pegawai;
use App\Models\Pembayaran;
use App\Models\PresensiPegawai;
use App\Models\Tagihan;
use App\Models\TarifTagihan;
use App\Models\UnitKerja;
use App\Policies\BeasiswaPolicy;
use App\Policies\CutiPolicy;
use App\Policies\JabatanPolicy;
use App\Policies\JenisTagihanPolicy;
use App\Policies\KelasPolicy;
use App\Policies\KrsPolicy;
use App\Policies\KuitansiPolicy;
use App\Policies\KurikulumPolicy;
use App\Policies\MahasiswaPolicy;
use App\Policies\PegawaiPolicy;
use App\Policies\PembayaranPolicy;
use App\Policies\PresensiPolicy;
use App\Policies\TagihanPolicy;
use App\Policies\TarifTagihanPolicy;
use App\Policies\UnitKerjaPolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::defaultView('pagination.sederhana');

        Carbon::setLocale(config('app.locale'));

        Gate::policy(Kurikulum::class, KurikulumPolicy::class);
        Gate::policy(Kelas::class, KelasPolicy::class);
        Gate::policy(Krs::class, KrsPolicy::class);
        Gate::policy(Mahasiswa::class, MahasiswaPolicy::class);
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
    }
}
