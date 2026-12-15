<?php

namespace Database\Seeders;

use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Models\TahunAkademik;
use App\Models\User;
use App\Services\PembayaranService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class PembayaranKeuanganSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(PembayaranService::class);
        $admin = User::where('email', 'keuangan@kampus.test')->first();
        $aktif = TahunAkademik::where('is_aktif', true)->first();

        if (! $admin) {
            return;
        }

        $tagihan = Tagihan::query()->orderBy('id')->get();
        $bulanLalu = now()->startOfMonth();

        foreach ($tagihan as $index => $item) {
            if ($item->pembayaran()->exists()) {
                continue;
            }

            $sisa = $item->sisa();

            if ($sisa <= 0) {
                continue;
            }

            $pola = $index % 6;

            if ($pola === 4 || $pola === 5) {
                continue;
            }

            $lunas = in_array($pola, [0, 2], true);
            $nominal = $lunas ? $sisa : round($sisa / 2, 2);

            $tanggal = $item->tahun_akademik_id === $aktif?->id
                ? $bulanLalu->copy()->subDays(($index * 5) % 75)
                : now()->subMonths(14)->addDays($index % 20);

            $sekarang = Carbon::now();

            if ($tanggal->gt($sekarang)) {
                $tanggal = $sekarang->copy();
            }

            $bayar = $service->catat($item, [
                'nomor_referensi' => 'BYR/'.$item->id.'/'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                'metode' => ['transfer', 'va', 'e_wallet', 'tunai'][$index % 4],
                'tanggal_bayar' => $tanggal->toDateString(),
                'nominal' => $nominal,
            ]);

            if ($pola === 0 || $pola === 1) {
                $service->verifikasi($bayar, $admin);
            } elseif ($pola === 3) {
                $service->tolak($bayar, $admin, 'Bukti transfer tidak sesuai nominal.');
            }
        }

        // Pastikan ada satu pembayaran yang masih menunggu verifikasi.
        $menunggu = Pembayaran::where('status', 'menunggu')->exists();

        if (! $menunggu) {
            $calon = Tagihan::belumLunas()->with(['pembayaran', 'jenisTagihan'])->first();

            if ($calon && $calon->sisa() > 0) {
                $service->catat($calon, [
                    'nomor_referensi' => 'BYR/MENUNGGU/001',
                    'metode' => 'transfer',
                    'tanggal_bayar' => now()->toDateString(),
                    'nominal' => min(500000, $calon->sisa()),
                ]);
            }
        }
    }
}
