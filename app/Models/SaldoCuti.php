<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaldoCuti extends Model
{
    use HasFactory;

    protected $table = 'saldo_cuti';

    protected $fillable = ['pegawai_id', 'tahun', 'saldo_awal', 'terpakai'];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'saldo_awal' => 'integer',
            'terpakai' => 'integer',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function getSisaAttribute(): int
    {
        return max(0, $this->saldo_awal - $this->terpakai);
    }
}
