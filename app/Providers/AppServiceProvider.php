<?php

namespace App\Providers;

use App\Models\Kelas;
use App\Models\Krs;
use App\Models\Kurikulum;
use App\Models\Mahasiswa;
use App\Policies\KelasPolicy;
use App\Policies\KrsPolicy;
use App\Policies\KurikulumPolicy;
use App\Policies\MahasiswaPolicy;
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
    }
}
