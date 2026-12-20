<?php

namespace App\Observers;

use App\Models\RevisiNilai;
use App\Services\AuditLogService;

class RevisiNilaiObserver
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function created(RevisiNilai $revisi): void
    {
        $this->audit->catat('revisi_nilai.diajukan', RevisiNilai::class, $revisi->id, null, [
            'nilai_id' => $revisi->nilai_id,
            'nilai_lama' => $revisi->nilai_lama,
            'nilai_baru' => $revisi->nilai_baru,
            'alasan' => $revisi->alasan,
            'status' => $revisi->status,
        ]);
    }

    public function updated(RevisiNilai $revisi): void
    {
        if (! $revisi->wasChanged('status')) {
            return;
        }

        $aksi = match ($revisi->status) {
            'disetujui' => 'revisi_nilai.disetujui',
            'ditolak' => 'revisi_nilai.ditolak',
            default => 'revisi_nilai.diubah',
        };

        $this->audit->catat($aksi, RevisiNilai::class, $revisi->id, [
            'status' => $revisi->getOriginal('status'),
        ], [
            'status' => $revisi->status,
            'nilai_id' => $revisi->nilai_id,
            'nilai_baru' => $revisi->nilai_baru,
            'catatan' => $revisi->catatan,
        ]);
    }
}
