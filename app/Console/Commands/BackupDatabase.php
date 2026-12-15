<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

class BackupDatabase extends Command
{
    protected $signature = 'backup:database';

    protected $description = 'Buat arsip backup database terkompresi (.sql.gz) ke folder backup';

    public function handle(BackupService $backup): int
    {
        try {
            $hasil = $backup->buat();
        } catch (\Throwable $e) {
            $this->error('Backup gagal: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('Backup dibuat: '.$hasil['nama'].' ('.number_format($hasil['ukuran'] / 1024, 1, ',', '.').' KB)');
        $this->line('Lokasi: '.$backup->direktori());

        return self::SUCCESS;
    }
}
