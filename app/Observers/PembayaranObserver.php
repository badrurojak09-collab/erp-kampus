<?php

namespace App\Observers;

use App\Models\Pembayaran;
use App\Services\AuditLogService;

class PembayaranObserver
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function created(Pembayaran $pembayaran): void
    {
        $this->audit->catat('pembayaran.dicatat', Pembayaran::class, $pembayaran->id, null, [
            'tagihan_id' => $pembayaran->tagihan_id,
            'nomor_referensi' => $pembayaran->nomor_referensi,
            'metode' => $pembayaran->metode,
            'nominal' => $pembayaran->nominal,
            'status' => $pembayaran->status,
        ]);
    }

    public function updated(Pembayaran $pembayaran): void
    {
        $kolom = ['status', 'nominal', 'metode', 'tanggal_bayar', 'nomor_referensi', 'catatan'];
        $lama = $this->audit->perubahan($pembayaran, $kolom);
        $baru = $this->audit->nilaiBaru($pembayaran, $kolom);

        if ($lama === [] || $baru === []) {
            return;
        }

        $aksi = match (true) {
            $pembayaran->wasChanged('status') && $pembayaran->status === 'terverifikasi' => 'pembayaran.diverifikasi',
            $pembayaran->wasChanged('status') && $pembayaran->status === 'ditolak' => 'pembayaran.ditolak',
            default => 'pembayaran.diubah',
        };

        $this->audit->catat($aksi, Pembayaran::class, $pembayaran->id, $lama, $baru);
    }
}
