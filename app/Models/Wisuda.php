<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wisuda extends Model
{
    protected $table = 'wisuda';

    protected $fillable = ['tahun_wisuda', 'tanggal_wisuda', 'lokasi', 'kuota', 'biaya', 'keterangan'];

    protected function casts(): array
    {
        return [
            'tanggal_wisuda' => 'date',
            'kuota' => 'integer',
            'biaya' => 'decimal:2',
        ];
    }

    public function peserta(): HasMany
    {
        return $this->hasMany(WisudaPeserta::class)->orderBy('id');
    }

    public function pesertaAktif(): HasMany
    {
        return $this->peserta()->where('status', '!=', 'dibatalkan');
    }

    public function sisaKuota(): int
    {
        return max(0, (int) $this->kuota - $this->pesertaAktif()->count());
    }
}
