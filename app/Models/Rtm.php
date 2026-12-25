<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rtm extends Model
{
    protected $table = 'rtm';

    protected $fillable = [
        'tanggal',
        'tahun_akademik_id',
        'agenda',
        'peserta',
        'notulen',
        'lampiran',
        'lampiran_drive_id',
        'lampiran_drive_url',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function tahunAkademik(): BelongsTo
    {
        return $this->belongsTo(TahunAkademik::class);
    }

    public function tindakLanjut(): HasMany
    {
        return $this->hasMany(RtmTindakLanjut::class, 'rtm_id')->orderBy('id');
    }
}
