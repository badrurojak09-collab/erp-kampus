<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AmiTemuan extends Model
{
    public const KATEGORI = [
        'mayor' => 'Mayor',
        'minor' => 'Minor',
        'observasi' => 'Observasi',
    ];

    public const STATUS = [
        'terbuka' => 'Terbuka',
        'dalam_perbaikan' => 'Dalam Perbaikan',
        'selesai' => 'Selesai',
    ];

    protected $table = 'ami_temuan';

    protected $fillable = [
        'periode_id',
        'instrumen_id',
        'uraian',
        'kategori',
        'standar_id',
        'unit_kerja_id',
        'prodi_id',
        'auditor_id',
        'tanggal',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(AmiPeriode::class, 'periode_id');
    }

    public function instrumen(): BelongsTo
    {
        return $this->belongsTo(AmiInstrumen::class, 'instrumen_id');
    }

    public function standar(): BelongsTo
    {
        return $this->belongsTo(SpmiStandar::class, 'standar_id');
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public function auditor(): BelongsTo
    {
        return $this->belongsTo(AmiAuditor::class, 'auditor_id');
    }

    public function tindakan(): HasMany
    {
        return $this->hasMany(AmiTindakanKoreksi::class, 'temuan_id')->orderBy('id');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(AmiTemuanRiwayat::class, 'temuan_id')->orderByDesc('id');
    }

    /**
     * @return array<string, string>
     */
    public static function opsiKategori(): array
    {
        return MasterMutu::opsi('kategori_temuan', self::KATEGORI);
    }

    /**
     * @return array<string, string>
     */
    public static function opsiStatus(): array
    {
        return MasterMutu::opsi('status_temuan', self::STATUS);
    }

    public function getLabelKategoriAttribute(): string
    {
        return MasterMutu::label('kategori_temuan', $this->kategori, self::KATEGORI);
    }

    public function getLabelStatusAttribute(): string
    {
        return MasterMutu::label('status_temuan', $this->status, self::STATUS);
    }
}
