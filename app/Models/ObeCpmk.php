<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ObeCpmk extends Model
{
    use HasFactory;

    protected $table = 'obe_cpmk';

    protected $fillable = ['mata_kuliah_id', 'kode', 'deskripsi', 'urutan'];

    protected function casts(): array
    {
        return ['urutan' => 'integer'];
    }

    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class);
    }

    public function cpl(): BelongsToMany
    {
        return $this->belongsToMany(ObeCpl::class, 'obe_cpmk_cpl', 'cpmk_id', 'cpl_id')->withPivot('bobot')->withTimestamps();
    }

    public function subCpmk(): HasMany
    {
        return $this->hasMany(ObeSubCpmk::class, 'cpmk_id');
    }
}
