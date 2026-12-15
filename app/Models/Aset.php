<?php

namespace App\Models;

use App\Models\Concerns\PunyaPencarian;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Aset extends Model
{
    use HasFactory;
    use PunyaPencarian;
    use SoftDeletes;

    public const KONDISI = [
        'baik' => 'Baik',
        'rusak_ringan' => 'Rusak Ringan',
        'rusak_berat' => 'Rusak Berat',
    ];

    public const STATUS = [
        'tersedia' => 'Tersedia',
        'dipakai' => 'Dipakai',
        'dihapuskan' => 'Dihapuskan',
    ];

    protected $table = 'aset';

    protected $fillable = [
        'kode_aset',
        'nama',
        'kategori',
        'lokasi',
        'penanggung_jawab',
        'tanggal_perolehan',
        'harga_perolehan',
        'kondisi',
        'status',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_perolehan' => 'date',
            'harga_perolehan' => 'decimal:2',
        ];
    }

    public function mutasi(): HasMany
    {
        return $this->hasMany(MutasiAset::class)->orderByDesc('tanggal')->orderByDesc('id');
    }

    public function getLabelKondisiAttribute(): string
    {
        return self::KONDISI[$this->kondisi] ?? $this->kondisi;
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }
}
