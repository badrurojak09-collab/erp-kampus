<?php

namespace App\Models;

use App\Models\Concerns\PunyaPencarian;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class GelombangPmb extends Model
{
    use HasFactory;
    use PunyaPencarian;
    use SoftDeletes;

    protected $table = 'gelombang_pmb';

    protected $fillable = ['nama', 'tahun', 'tanggal_buka', 'tanggal_tutup', 'kuota', 'daya_tampung', 'pakai_standar', 'is_aktif'];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'tanggal_buka' => 'date',
            'tanggal_tutup' => 'date',
            'kuota' => 'integer',
            'daya_tampung' => 'integer',
            'pakai_standar' => 'boolean',
            'is_aktif' => 'boolean',
        ];
    }

    public function pendaftaran(): HasMany
    {
        return $this->hasMany(PendaftaranPmb::class, 'gelombang_id');
    }

    public function scopeBuka(Builder $query): Builder
    {
        $hariIni = today()->toDateString();

        return $query->where('is_aktif', true)
            ->whereDate('tanggal_buka', '<=', $hariIni)
            ->whereDate('tanggal_tutup', '>=', $hariIni);
    }

    public function getStatusAttribute(): string
    {
        if (! $this->is_aktif) {
            return 'nonaktif';
        }

        if (today()->lt($this->tanggal_buka)) {
            return 'belum_buka';
        }

        if (today()->gt($this->tanggal_tutup)) {
            return 'ditutup';
        }

        return 'dibuka';
    }

    public function getLabelStatusAttribute(): string
    {
        return [
            'nonaktif' => 'Nonaktif',
            'belum_buka' => 'Belum Dibuka',
            'dibuka' => 'Dibuka',
            'ditutup' => 'Ditutup',
        ][$this->status] ?? $this->status;
    }

    public function getTerpakaiAttribute(): int
    {
        return $this->pendaftaran()->count();
    }

    public function getSisaKuotaAttribute(): int
    {
        return max(0, $this->kuota - $this->terpakai);
    }
}
