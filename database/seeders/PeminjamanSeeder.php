<?php

namespace Database\Seeders;

use App\Models\AnggotaPerpustakaan;
use App\Models\Buku;
use App\Models\Peminjaman;
use App\Models\User;
use App\Services\PerpustakaanService;
use Illuminate\Database\Seeder;

class PeminjamanSeeder extends Seeder
{
    public function run(): void
    {
        if (Peminjaman::query()->exists()) {
            return;
        }

        $service = app(PerpustakaanService::class);
        $petugas = User::where('email', 'pustakawan@kampus.test')->first();
        $anggota = AnggotaPerpustakaan::orderBy('id')->get();
        $buku = Buku::orderBy('id')->get();

        if ($anggota->count() < 6 || $buku->count() < 4) {
            return;
        }

        // Pinjaman aktif, belum jatuh tempo.
        $service->pinjam($anggota[0], $buku[0], now()->subDays(1), $petugas);

        // Pinjaman aktif yang sudah terlambat 5 hari.
        $service->pinjam($anggota[1], $buku[1], now()->subDays(12), $petugas);

        // Pinjaman selesai, dikembalikan terlambat 1 hari.
        $terlambat = $service->pinjam($anggota[2], $buku[2], now()->subDays(10), $petugas);
        $service->kembalikan($terlambat, $terlambat->jatuh_tempo->copy()->addDay(), $petugas);

        // Pinjaman selesai, dikembalikan tepat waktu.
        $tepatWaktu = $service->pinjam($anggota[3], $buku[3], now()->subDays(15), $petugas);
        $service->kembalikan($tepatWaktu, now()->subDays(10), $petugas);

        // Pinjaman aktif lainnya.
        $service->pinjam($anggota[4], $buku[4], now()->subDays(2), $petugas);
        $service->pinjam($anggota[5], $buku[0], now()->subDays(1), $petugas);
    }
}
