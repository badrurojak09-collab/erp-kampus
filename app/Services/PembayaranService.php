<?php

namespace App\Services;

use App\Models\Kuitansi;
use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PembayaranService
{
    public function __construct(private readonly JurnalService $jurnal) {}

    /**
     * Catat pembayaran baru. Pembayaran masuk sebagai menunggu verifikasi.
     *
     * @param  array{nomor_referensi:string, metode:string, tanggal_bayar:string, nominal:float|string, catatan?:string|null}  $data
     */
    public function catat(Tagihan $tagihan, array $data): Pembayaran
    {
        $nominal = round((float) $data['nominal'], 2);

        if ($nominal <= 0) {
            throw ValidationException::withMessages(['nominal' => 'Nominal pembayaran harus lebih dari nol.']);
        }

        if ($nominal > $tagihan->sisa() + 0.01) {
            throw ValidationException::withMessages([
                'nominal' => 'Nominal melebihi sisa tagihan (Rp '.number_format($tagihan->sisa(), 0, ',', '.').').',
            ]);
        }

        return $tagihan->pembayaran()->create([
            'nomor_referensi' => $data['nomor_referensi'],
            'metode' => $data['metode'],
            'tanggal_bayar' => $data['tanggal_bayar'],
            'nominal' => $nominal,
            'status' => 'menunggu',
            'catatan' => $data['catatan'] ?? null,
        ]);
    }

    public function verifikasi(Pembayaran $pembayaran, User $verifikator): void
    {
        if ($pembayaran->status !== 'menunggu') {
            throw ValidationException::withMessages([
                'pembayaran' => 'Hanya pembayaran menunggu yang dapat diverifikasi.',
            ]);
        }

        DB::transaction(function () use ($pembayaran, $verifikator) {
            $pembayaran->update([
                'status' => 'terverifikasi',
                'diverifikasi_oleh_id' => $verifikator->id,
                'diverifikasi_at' => now(),
            ]);

            $this->buatKuitansi($pembayaran);
            $this->sinkronkanStatus($pembayaran->tagihan);
            $this->jurnal->catatPembayaran($pembayaran->fresh(), $verifikator);
        });
    }

    public function tolak(Pembayaran $pembayaran, User $verifikator, ?string $catatan = null): void
    {
        if ($pembayaran->status !== 'menunggu') {
            throw ValidationException::withMessages([
                'pembayaran' => 'Hanya pembayaran menunggu yang dapat ditolak.',
            ]);
        }

        DB::transaction(function () use ($pembayaran, $verifikator, $catatan) {
            $pembayaran->update([
                'status' => 'ditolak',
                'catatan' => $catatan,
                'diverifikasi_oleh_id' => $verifikator->id,
                'diverifikasi_at' => now(),
            ]);

            $this->jurnal->balikPembayaran($pembayaran, $verifikator, 'Penolakan pembayaran');
        });
    }

    /**
     * Batalkan pembayaran yang sudah terverifikasi dan balik jurnalnya.
     */
    public function batalkan(Pembayaran $pembayaran, User $verifikator, string $catatan): void
    {
        if ($pembayaran->status !== 'terverifikasi') {
            throw ValidationException::withMessages([
                'pembayaran' => 'Hanya pembayaran terverifikasi yang dapat dibatalkan.',
            ]);
        }

        DB::transaction(function () use ($pembayaran, $verifikator, $catatan) {
            $pembayaran->update([
                'status' => 'ditolak',
                'catatan' => $catatan,
                'diverifikasi_oleh_id' => $verifikator->id,
                'diverifikasi_at' => now(),
            ]);

            $this->jurnal->balikPembayaran($pembayaran, $verifikator, $catatan);
            $this->sinkronkanStatus($pembayaran->tagihan);
        });
    }

    public function sinkronkanStatus(Tagihan $tagihan): void
    {
        $tagihan->refresh();
        $status = $tagihan->statusTersinkron();

        if ($tagihan->status !== $status) {
            $tagihan->update(['status' => $status]);
        }
    }

    /**
     * Nomor kuitansi berurutan per tahun: KW/2026/0001.
     */
    public function buatKuitansi(Pembayaran $pembayaran): Kuitansi
    {
        $pembayaran->loadMissing('kuitansi');

        if ($pembayaran->kuitansi !== null) {
            return $pembayaran->kuitansi;
        }

        return DB::transaction(function () use ($pembayaran) {
            $tahun = (int) $pembayaran->tanggal_bayar->format('Y');
            $urutTerakhir = (int) Kuitansi::query()
                ->where('tahun', $tahun)
                ->orderByDesc('nomor_urut')
                ->lockForUpdate()
                ->value('nomor_urut');

            $urut = $urutTerakhir + 1;

            return Kuitansi::create([
                'pembayaran_id' => $pembayaran->id,
                'nomor' => sprintf('%s/%d/%04d', config('keuangan.prefix_kuitansi', 'KW'), $tahun, $urut),
                'tahun' => $tahun,
                'nomor_urut' => $urut,
                'tanggal' => $pembayaran->tanggal_bayar,
            ]);
        });
    }
}
