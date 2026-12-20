<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KrsItem extends Model
{
    use HasFactory;

    protected $table = 'krs_item';

    protected $fillable = ['feeder_id', 'krs_id', 'kelas_id', 'sks', 'memenuhi_kehadiran'];

    protected function casts(): array
    {
        return [
            'sks' => 'integer',
            'memenuhi_kehadiran' => 'boolean',
        ];
    }

    public function krs(): BelongsTo
    {
        return $this->belongsTo(Krs::class);
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }
}
