<?php

namespace App\Services;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;

class BackupService
{
    /**
     * Folder tempat arsip backup disimpan.
     */
    public function direktori(): string
    {
        $path = (string) config('backup.path', storage_path('backups'));

        if (! is_dir($path) && ! mkdir($path, 0755, true) && ! is_dir($path)) {
            throw new RuntimeException('Folder backup tidak dapat dibuat: '.$path);
        }

        return $path;
    }

    /**
     * Buat arsip backup database terkompresi (.sql.gz).
     *
     * @return array{nama: string, ukuran: int, waktu: int}
     */
    public function buat(): array
    {
        $nama = 'backup-'.now()->format('Ymd-His').'.sql.gz';
        $tujuan = $this->direktori().DIRECTORY_SEPARATOR.$nama;

        $gz = gzopen($tujuan, 'wb9');

        if ($gz === false) {
            throw new RuntimeException('Berkas backup tidak dapat ditulis: '.$tujuan);
        }

        try {
            $this->tulisDump($gz);
        } finally {
            gzclose($gz);
        }

        $this->bersihkanArsipLama();

        clearstatcache(true, $tujuan);

        return [
            'nama' => $nama,
            'ukuran' => (int) filesize($tujuan),
            'waktu' => (int) filemtime($tujuan),
        ];
    }

    /**
     * Daftar arsip backup, terbaru lebih dulu.
     *
     * @return array<int, array{nama: string, ukuran: int, waktu: int}>
     */
    public function daftar(): array
    {
        $berkas = glob($this->direktori().DIRECTORY_SEPARATOR.'backup-*.sql.gz') ?: [];

        return collect($berkas)
            ->map(fn (string $path) => [
                'nama' => basename($path),
                'ukuran' => (int) filesize($path),
                'waktu' => (int) filemtime($path),
            ])
            ->sortByDesc('waktu')
            ->values()
            ->all();
    }

    /**
     * @param  resource  $gz
     */
    private function tulisDump($gz): void
    {
        $koneksi = DB::connection();

        gzwrite($gz, "-- Backup database ERP Kampus\n");
        gzwrite($gz, '-- Dibuat: '.now()->toDateTimeString()."\n\n");

        if ($koneksi->getDriverName() === 'sqlite') {
            $this->dumpSqlite($koneksi, $gz);

            return;
        }

        $this->dumpMysql($koneksi, $gz);
    }

    /**
     * @param  resource  $gz
     */
    private function dumpMysql(Connection $koneksi, $gz): void
    {
        $pdo = $koneksi->getPdo();
        $tabel = $pdo->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_NUM);

        gzwrite($gz, "SET FOREIGN_KEY_CHECKS=0;\n\n");

        foreach ($tabel as $baris) {
            $nama = (string) $baris[0];
            $tipe = strtoupper((string) ($baris[1] ?? 'BASE TABLE'));

            if ($tipe !== 'BASE TABLE') {
                continue;
            }

            $buat = $pdo->query('SHOW CREATE TABLE `'.str_replace('`', '``', $nama).'`')->fetch(PDO::FETCH_NUM);
            $sql = (string) ($buat[1] ?? '');

            gzwrite($gz, "DROP TABLE IF EXISTS `{$nama}`;\n{$sql};\n\n");

            $this->tulisInsert($pdo, $gz, $nama);
            gzwrite($gz, "\n");
        }

        gzwrite($gz, "SET FOREIGN_KEY_CHECKS=1;\n");
    }

    /**
     * @param  resource  $gz
     */
    private function tulisInsert(PDO $pdo, $gz, string $nama): void
    {
        $kutip = '`'.str_replace('`', '``', $nama).'`';
        $hasil = $pdo->query('SELECT * FROM '.$kutip);
        $batch = [];

        while (($baris = $hasil->fetch(PDO::FETCH_ASSOC)) !== false) {
            $nilai = array_map(
                fn ($nilai) => $nilai === null ? 'NULL' : $pdo->quote((string) $nilai),
                array_values($baris),
            );

            $batch[] = '('.implode(', ', $nilai).')';

            if (count($batch) >= 100) {
                gzwrite($gz, 'INSERT INTO '.$kutip.' VALUES '.implode(",\n", $batch).";\n");
                $batch = [];
            }
        }

        if ($batch !== []) {
            gzwrite($gz, 'INSERT INTO '.$kutip.' VALUES '.implode(",\n", $batch).";\n");
        }
    }

    /**
     * @param  resource  $gz
     */
    private function dumpSqlite(Connection $koneksi, $gz): void
    {
        $pdo = $koneksi->getPdo();
        $tabel = $pdo->query("SELECT name, sql FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'")->fetchAll(PDO::FETCH_ASSOC);

        gzwrite($gz, "PRAGMA foreign_keys=OFF;\n\n");

        foreach ($tabel as $item) {
            $nama = (string) $item['name'];
            $sql = (string) $item['sql'];
            $kutip = '"'.str_replace('"', '""', $nama).'"';

            gzwrite($gz, "DROP TABLE IF EXISTS {$kutip};\n{$sql};\n\n");

            $hasil = $pdo->query('SELECT * FROM '.$kutip);
            $batch = [];

            while (($baris = $hasil->fetch(PDO::FETCH_ASSOC)) !== false) {
                $nilai = array_map(
                    fn ($nilai) => $nilai === null ? 'NULL' : $pdo->quote((string) $nilai),
                    array_values($baris),
                );

                $batch[] = '('.implode(', ', $nilai).')';

                if (count($batch) >= 100) {
                    gzwrite($gz, 'INSERT INTO '.$kutip.' VALUES '.implode(",\n", $batch).";\n");
                    $batch = [];
                }
            }

            if ($batch !== []) {
                gzwrite($gz, 'INSERT INTO '.$kutip.' VALUES '.implode(",\n", $batch).";\n");
            }

            gzwrite($gz, "\n");
        }

        gzwrite($gz, "PRAGMA foreign_keys=ON;\n");
    }

    private function bersihkanArsipLama(): void
    {
        $hari = (int) config('backup.retensi_hari', 0);

        if ($hari <= 0) {
            return;
        }

        $batas = now()->subDays($hari)->getTimestamp();

        foreach (glob($this->direktori().DIRECTORY_SEPARATOR.'backup-*.sql.gz') ?: [] as $berkas) {
            if (filemtime($berkas) !== false && filemtime($berkas) < $batas) {
                @unlink($berkas);
            }
        }
    }
}
