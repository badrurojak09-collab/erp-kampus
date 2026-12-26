<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ObeRpsPertemuan extends Model
{
    use HasFactory;

    protected $table = 'obe_rps_pertemuan';

    protected $fillable = ['rps_id', 'minggu', 'sub_cpmk_id', 'indikator_id', 'materi', 'metode', 'bentuk_penilaian', 'bobot', 'urutan'];

    protected function casts(): array
    {
        return ['minggu' => 'integer', 'bobot' => 'decimal:2', 'urutan' => 'integer'];
    }

    public function rps(): BelongsTo
    {
        return $this->belongsTo(ObeRps::class);
    }

    public function subCpmk(): BelongsTo
    {
        return $this->belongsTo(ObeSubCpmk::class);
    }

    public function indikator(): BelongsTo
    {
        return $this->belongsTo(ObeIndikator::class);
    }
}
