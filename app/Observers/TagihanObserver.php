<?php

namespace App\Observers;

use App\Models\Tagihan;
use App\Services\AuditLogService;

class TagihanObserver
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function updated(Tagihan $tagihan): void
    {
        $kolom = ['nominal', 'potongan'];
        $lama = $this->audit->perubahan($tagihan, $kolom);
        $baru = $this->audit->nilaiBaru($tagihan, $kolom);

        if ($lama === [] || $baru === []) {
            return;
        }

        $this->audit->catat('tagihan.nominal_diubah', Tagihan::class, $tagihan->id, array_merge($lama, [
            'mahasiswa_id' => $tagihan->mahasiswa_id,
        ]), array_merge($baru, [
            'mahasiswa_id' => $tagihan->mahasiswa_id,
        ]));
    }
}
