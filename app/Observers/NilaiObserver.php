<?php

namespace App\Observers;

use App\Models\Nilai;
use App\Services\AuditLogService;

class NilaiObserver
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function created(Nilai $nilai): void
    {
        $this->audit->catat('nilai.dibuat', Nilai::class, $nilai->id, null, [
            'nilai' => $nilai->nilai,
            'mahasiswa_id' => $nilai->mahasiswa_id,
            'komponen_nilai_id' => $nilai->komponen_nilai_id,
        ]);
    }

    public function updated(Nilai $nilai): void
    {
        if (! $nilai->wasChanged('nilai')) {
            return;
        }

        $this->audit->catat('nilai.diubah', Nilai::class, $nilai->id, [
            'nilai' => $nilai->getOriginal('nilai'),
        ], [
            'nilai' => $nilai->nilai,
            'mahasiswa_id' => $nilai->mahasiswa_id,
            'komponen_nilai_id' => $nilai->komponen_nilai_id,
        ]);
    }

    public function deleted(Nilai $nilai): void
    {
        $this->audit->catat('nilai.dihapus', Nilai::class, $nilai->id, [
            'nilai' => $nilai->nilai,
            'mahasiswa_id' => $nilai->mahasiswa_id,
            'komponen_nilai_id' => $nilai->komponen_nilai_id,
        ], null);
    }
}
