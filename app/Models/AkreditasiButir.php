<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AkreditasiButir extends Model
{
    public const STATUS = [
        'ada' => 'Ada',
        'tidak' => 'Tidak',
    ];

    protected $table = 'akreditasi_butir';

    protected $fillable = ['prodi_id', 'nomor', 'butir', 'status', 'lampiran', 'catatan', 'lampiran_drive_id', 'lampiran_drive_url'];

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public function getLabelStatusAttribute(): string
    {
        return MasterMutu::label('status_butir_akreditasi', $this->status, self::STATUS);
    }

    public function getUrlLampiranAttribute(): ?string
    {
        return $this->lampiran ? asset('uploads/'.$this->lampiran) : null;
    }
}
