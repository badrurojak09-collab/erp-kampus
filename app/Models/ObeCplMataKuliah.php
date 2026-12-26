<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ObeCplMataKuliah extends Model
{
    use HasFactory;

    protected $table = 'obe_cpl_mata_kuliah';

    protected $fillable = ['cpl_id', 'mata_kuliah_id', 'bobot'];

    protected function casts(): array
    {
        return ['bobot' => 'decimal:2'];
    }

    public function cpl(): BelongsTo
    {
        return $this->belongsTo(ObeCpl::class);
    }

    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class);
    }
}
