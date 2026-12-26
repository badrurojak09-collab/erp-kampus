<?php

namespace App\Console\Commands;

use App\Models\Mahasiswa;
use App\Models\User;
use Database\Seeders\Demo\DemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DemoIsiCommand extends Command
{
    protected $signature = 'demo:isi {--fresh : Kosongkan data aplikasi dulu, lalu isi ulang} {--hanya= : Tahap yang dijalankan, pisahkan dengan koma}';

    protected $description = 'Isi database dengan data demo besar ERP Kampus.';

    public function handle(): int
    {
        if ($this->option('fresh')) {
            $this->warn('PERINGATAN: --fresh akan menghapus semua data aplikasi (kecuali tabel migrations).');
            $this->truncateAll();
        } else {
            if (Mahasiswa::count() > 0 || User::count() > 10) {
                $this->error('Database sudah berisi data. Jalankan dengan --fresh untuk mengosongkan dulu.');

                return 1;
            }
        }

        $hanya = (string) $this->option('hanya');
        $stages = $hanya === '' ? ['all'] : array_map('trim', explode(',', $hanya));

        $this->info('Mengisi data demo...');
        app(DemoSeeder::class)->run($stages);
        $this->info('Seed demo selesai.');

        return 0;
    }

    private function truncateAll(): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
        } elseif ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF');
        }

        foreach (Schema::getTables() as $table) {
            $name = is_array($table) ? ($table['name'] ?? null) : ($table->name ?? null);

            if ($name === null || $name === 'migrations') {
                continue;
            }

            DB::table($name)->truncate();
        }

        if ($driver === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        } elseif ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ON');
        }
    }
}
