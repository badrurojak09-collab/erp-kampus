<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RtmTindakLanjut extends Model
{
    public const STATUS = [
        'belum' => 'Belum',
        'proses' => 'Proses',
        'selesai' => 'Selesai',
    ];

    protected $table = 'rtm_tindak_lanjut';

    protected $fillable = [
        'rtm_id',
        'uraian',
        'penanggung_jawab',
        'tenggat',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tenggat' => 'date',
        ];
    }

    public function rtm(): BelongsTo
    {
        return $this->belongsTo(Rtm::class, 'rtm_id');
    }

    public function getLabelStatusAttribute(): string
    {
        return MasterMutu::label('status_rtm', $this->status, self::STATUS);
    }
}
