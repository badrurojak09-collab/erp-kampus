<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ObeSubCpmk extends Model
{
    use HasFactory;

    protected $table = 'obe_sub_cpmk';

    protected $fillable = ['cpmk_id', 'kode', 'deskripsi', 'urutan'];

    protected function casts(): array
    {
        return ['urutan' => 'integer'];
    }

    public function cpmk(): BelongsTo
    {
        return $this->belongsTo(ObeCpmk::class);
    }

    public function indikator(): HasMany
    {
        return $this->hasMany(ObeIndikator::class, 'sub_cpmk_id');
    }
}
