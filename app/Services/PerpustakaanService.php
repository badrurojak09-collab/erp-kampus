<?php

namespace App\Services;

use App\Models\AnggotaPerpustakaan;
use App\Models\Buku;
use App\Models\Peminjaman;
use App\Models\PengaturanPerpustakaan;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PerpustakaanService
{
    /**
     * Catat peminjaman baru. Stok salinan berkurang satu.
     */
    public function pinjam(
        AnggotaPerpustakaan $anggota,
        Buku $buku,
        ?CarbonInterface $tanggalPinjam = null,
        ?User $petugas = null,
    ): Peminjaman {
        $tanggalPinjam ??= now();
        $pengaturan = PengaturanPerpustakaan::aktif();

        if (! $anggota->aktif) {
            throw ValidationException::withMessages([
                'pinjam' => 'Anggota perpustakaan tidak aktif.',
            ]);
        }

        return DB::transaction(function () use ($anggota, $buku, $tanggalPinjam, $petugas, $pengaturan) {
            $buku = Buku::query()->whereKey($buku->id)->lockForUpdate()->firstOrFail();

            $sedangDipinjam = Peminjaman::query()
                ->where('anggota_id', $anggota->id)
                ->where('status', 'dipinjam')
                ->lockForUpdate()
                ->count();

            if ($sedangDipinjam >= $pengaturan->maks_pinjam) {
                throw ValidationException::withMessages([
                    'pinjam' => 'Anggota sudah meminjam '.$sedangDipinjam.' buku. Batas pinjam '
                        .$pengaturan->maks_pinjam.' buku.',
                ]);
            }

            if ($buku->salinan_tersedia < 1) {
                throw ValidationException::withMessages([
                    'pinjam' => 'Stok salinan buku habis.',
                ]);
            }

            $buku->decrement('salinan_tersedia');

            return Peminjaman::create([
                'buku_id' => $buku->id,
                'anggota_id' => $anggota->id,
                'tanggal_pinjam' => $tanggalPinjam->toDateString(),
                'jatuh_tempo' => Carbon::parse($tanggalPinjam)->addDays($pengaturan->lama_pinjam_hari)->toDateString(),
                'status' => 'dipinjam',
                'denda' => 0,
                'diproses_oleh_id' => $petugas?->id,
            ]);
        });
    }

    /**
     * Catat pengembalian. Stok salinan bertambah dan denda dihitung.
     */
    public function kembalikan(
        Peminjaman $peminjaman,
        ?CarbonInterface $tanggalKembali = null,
        ?User $petugas = null,
    ): Peminjaman {
        if ($peminjaman->status !== 'dipinjam') {
            throw ValidationException::withMessages([
                'pinjam' => 'Peminjaman ini sudah dikembalikan.',
            ]);
        }

        $tanggalKembali ??= now();
        $pengaturan = PengaturanPerpustakaan::aktif();

        return DB::transaction(function () use ($peminjaman, $tanggalKembali, $petugas, $pengaturan) {
            $peminjaman = Peminjaman::query()->whereKey($peminjaman->id)->lockForUpdate()->firstOrFail();
            $buku = Buku::query()->whereKey($peminjaman->buku_id)->lockForUpdate()->firstOrFail();

            $denda = $this->hitungDenda($peminjaman->jatuh_tempo, $tanggalKembali, $pengaturan->denda_per_hari);

            $peminjaman->update([
                'status' => 'dikembalikan',
                'tanggal_kembali' => $tanggalKembali->toDateString(),
                'denda' => $denda,
                'diproses_oleh_id' => $petugas?->id,
            ]);

            $buku->salinan_tersedia = min($buku->jumlah_salinan, $buku->salinan_tersedia + 1);
            $buku->save();

            return $peminjaman;
        });
    }

    /**
     * Denda keterlambatan: jumlah hari lewat jatuh tempo dikali denda per hari.
     */
    public function hitungDenda(
        CarbonInterface $jatuhTempo,
        CarbonInterface $tanggalKembali,
        float|int|string $dendaPerHari,
    ): float {
        if ($tanggalKembali->lte($jatuhTempo)) {
            return 0.0;
        }

        $hari = (int) $jatuhTempo->diffInDays($tanggalKembali);

        return round($hari * (float) $dendaPerHari, 2);
    }
}
