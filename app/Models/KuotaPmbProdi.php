<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KuotaPmbProdi extends Model
{
    protected $table = 'kuota_pmb_prodi';

    protected $fillable = ['prodi_id', 'daya_tampung', 'kuota'];

    protected function casts(): array
    {
        return [
            'daya_tampung' => 'integer',
            'kuota' => 'integer',
        ];
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }
}
