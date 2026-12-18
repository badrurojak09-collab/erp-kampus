<?php

namespace App\Models;

use App\Models\Concerns\PunyaPencarian;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MataKuliah extends Model
{
    use HasFactory;
    use PunyaPencarian;
    use SoftDeletes;

    public const JENIS = [
        'wajib' => 'Wajib',
        'pilihan' => 'Pilihan',
    ];

    protected $table = 'mata_kuliah';

    protected $fillable = ['feeder_id', 'kode', 'nama', 'sks', 'semester', 'prodi_id', 'kurikulum_id', 'jenis'];

    protected function casts(): array
    {
        return [
            'sks' => 'integer',
            'semester' => 'integer',
        ];
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public function kurikulum(): BelongsTo
    {
        return $this->belongsTo(Kurikulum::class);
    }

    public function prasyarat(): BelongsToMany
    {
        return $this->belongsToMany(
            MataKuliah::class,
            'mata_kuliah_prasyarat',
            'mata_kuliah_id',
            'prasyarat_id',
        );
    }

    public function dibutuhkanOleh(): BelongsToMany
    {
        return $this->belongsToMany(
            MataKuliah::class,
            'mata_kuliah_prasyarat',
            'prasyarat_id',
            'mata_kuliah_id',
        );
    }

    public function getLabelJenisAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }
}
