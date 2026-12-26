<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ObeCpl extends Model
{
    use HasFactory;

    protected $table = 'obe_cpl';

    protected $fillable = ['prodi_id', 'kurikulum_id', 'kode', 'kategori', 'deskripsi', 'urutan'];

    protected function casts(): array
    {
        return ['urutan' => 'integer'];
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public function kurikulum(): BelongsTo
    {
        return $this->belongsTo(Kurikulum::class);
    }

    public function mataKuliah(): BelongsToMany
    {
        return $this->belongsToMany(MataKuliah::class, 'obe_cpl_mata_kuliah', 'cpl_id', 'mata_kuliah_id')->withPivot('bobot')->withTimestamps();
    }

    public function cpmk(): BelongsToMany
    {
        return $this->belongsToMany(ObeCpmk::class, 'obe_cpmk_cpl', 'cpl_id', 'cpmk_id')->withPivot('bobot')->withTimestamps();
    }
}
