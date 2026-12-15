<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TarifHonor extends Model
{
    use HasFactory;

    public const DASAR = [
        'per_jam' => 'Per Jam Mengajar',
        'per_sks' => 'Per SKS',
    ];

    protected $table = 'tarif_honor';

    protected $fillable = ['dasar', 'nominal', 'is_aktif'];

    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
            'is_aktif' => 'boolean',
        ];
    }

    public function getLabelDasarAttribute(): string
    {
        return self::DASAR[$this->dasar] ?? $this->dasar;
    }
}
