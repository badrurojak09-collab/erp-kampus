<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ObeIndikator extends Model
{
    use HasFactory;

    protected $table = 'obe_indikator';

    protected $fillable = ['sub_cpmk_id', 'kode', 'deskripsi', 'urutan'];

    protected function casts(): array
    {
        return ['urutan' => 'integer'];
    }

    public function subCpmk(): BelongsTo
    {
        return $this->belongsTo(ObeSubCpmk::class);
    }
}
