<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KomponenNilaiCpmk extends Model
{
    use HasFactory;

    protected $table = 'komponen_nilai_cpmk';

    protected $fillable = ['komponen_nilai_id', 'cpmk_id', 'bobot'];

    protected function casts(): array
    {
        return ['bobot' => 'decimal:2'];
    }

    public function komponenNilai(): BelongsTo
    {
        return $this->belongsTo(KomponenNilai::class);
    }

    public function cpmk(): BelongsTo
    {
        return $this->belongsTo(ObeCpmk::class);
    }
}
