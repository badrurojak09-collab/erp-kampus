<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpmiStandarIndikator extends Model
{
    protected $table = 'spmi_standar_indikator';

    protected $fillable = ['standar_id', 'kode', 'pernyataan', 'target', 'satuan', 'dasar_hukum'];

    public function standar(): BelongsTo
    {
        return $this->belongsTo(SpmiStandar::class, 'standar_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SpmiPpepItem::class, 'indikator_id');
    }
}
