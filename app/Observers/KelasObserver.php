<?php

namespace App\Observers;

use App\Models\Kelas;
use App\Services\AuditLogService;

class KelasObserver
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function updated(Kelas $kelas): void
    {
        if (! $kelas->wasChanged(['status_nilai', 'nilai_disahkan_at', 'nilai_disahkan_oleh_id'])) {
            return;
        }

        $aksi = match ($kelas->status_nilai) {
            'disahkan' => 'nilai.disahkan_dan_dikunci',
            'diajukan' => 'nilai.diajukan_sah',
            default => 'nilai.status_diubah',
        };

        $this->audit->catat($aksi, Kelas::class, $kelas->id, [
            'status_nilai' => $kelas->getOriginal('status_nilai'),
        ], [
            'status_nilai' => $kelas->status_nilai,
            'nilai_disahkan_at' => $kelas->nilai_disahkan_at?->format('Y-m-d H:i:s'),
            'nilai_disahkan_oleh_id' => $kelas->nilai_disahkan_oleh_id,
        ]);
    }
}
