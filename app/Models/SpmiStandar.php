<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpmiStandar extends Model
{
    public const KATEGORI = [
        'kemahasiswaan' => 'Kemahasiswaan',
        'dosen_tendik' => 'Dosen & Tenaga Kependidikan',
        'pembelajaran' => 'Pembelajaran',
        'penelitian' => 'Penelitian',
        'pengabdian' => 'Pengabdian kepada Masyarakat',
        'tata_kelola' => 'Tata Kelola',
        'pengelolaan' => 'Pengelolaan',
        'pembiayaan' => 'Pembiayaan',
        'lainnya' => 'Lainnya',
    ];

    protected $table = 'spmi_standar';

    protected $fillable = [
        'kode',
        'nomor_urut',
        'nama',
        'kategori',
        'pernyataan',
        'dasar_hukum',
        'penanggung_jawab_unit_id',
        'tahun_berlaku',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'nomor_urut' => 'integer',
            'tahun_berlaku' => 'integer',
            'is_aktif' => 'boolean',
        ];
    }

    public function indikator(): HasMany
    {
        return $this->hasMany(SpmiStandarIndikator::class, 'standar_id')->orderBy('id');
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'penanggung_jawab_unit_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SpmiPpepItem::class, 'standar_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_aktif', true);
    }

    /**
     * @return array<string, string>
     */
    public static function opsiKategori(): array
    {
        return MasterMutu::opsi('kelompok_standar', self::KATEGORI);
    }

    public function getLabelKategoriAttribute(): string
    {
        return MasterMutu::label('kelompok_standar', $this->kategori, self::KATEGORI);
    }
}
