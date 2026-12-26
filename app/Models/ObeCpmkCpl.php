<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ObeCpmkCpl extends Model
{
    use HasFactory;

    protected $table = 'obe_cpmk_cpl';

    protected $fillable = ['cpmk_id', 'cpl_id', 'bobot'];

    protected function casts(): array
    {
        return ['bobot' => 'decimal:2'];
    }

    public function cpmk(): BelongsTo
    {
        return $this->belongsTo(ObeCpmk::class);
    }

    public function cpl(): BelongsTo
    {
        return $this->belongsTo(ObeCpl::class);
    }
}
