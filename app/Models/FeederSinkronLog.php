<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeederSinkronLog extends Model
{
    protected $table = 'feeder_sinkron_log';

    protected $fillable = [
        'user_id',
        'modul',
        'mulai_at',
        'selesai_at',
        'jumlah_sukses',
        'jumlah_gagal',
        'ringkasan',
        'daftar_error',
    ];

    protected function casts(): array
    {
        return [
            'mulai_at' => 'datetime',
            'selesai_at' => 'datetime',
            'jumlah_sukses' => 'integer',
            'jumlah_gagal' => 'integer',
            'daftar_error' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getLabelModulAttribute(): string
    {
        return (string) config('feeder.modul.'.$this->modul.'.label', $this->modul);
    }
}
