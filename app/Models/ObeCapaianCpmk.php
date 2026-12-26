<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ObeCapaianCpmk extends Model
{
    use HasFactory;

    protected $table = 'obe_capaian_cpmk';

    protected $fillable = ['kelas_id', 'mahasiswa_id', 'cpmk_id', 'nilai', 'skala'];

    protected function casts(): array
    {
        return ['nilai' => 'decimal:2'];
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function cpmk(): BelongsTo
    {
        return $this->belongsTo(ObeCpmk::class);
    }
}
