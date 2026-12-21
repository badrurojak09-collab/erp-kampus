<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MbkmProgram extends Model
{
    public const JENIS = [
        'magang' => 'Magang',
        'pertukaran_mahasiswa' => 'Pertukaran Mahasiswa',
        'riset' => 'Riset',
        'kewirausahaan' => 'Kewirausahaan',
        'asistensi_mengajar' => 'Asistensi Mengajar',
        'proyek_kemanusiaan' => 'Proyek Kemanusiaan',
        'studi_independen' => 'Studi Independen',
        'lain' => 'Lain',
    ];

    public const STATUS = [
        'buka' => 'Buka',
        'tutup' => 'Tutup',
    ];

    protected $table = 'mbkm_program';

    protected $fillable = [
        'nama', 'jenis', 'mitra', 'deskripsi', 'tahun_akademik_id', 'semester',
        'sks_akui', 'kuota', 'tanggal_mulai', 'tanggal_selesai', 'status', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'sks_akui' => 'integer',
            'kuota' => 'integer',
        ];
    }

    public function tahunAkademik(): BelongsTo
    {
        return $this->belongsTo(TahunAkademik::class);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function pendaftar(): HasMany
    {
        return $this->hasMany(MbkmPendaftar::class, 'program_id');
    }

    public function scopeBuka(Builder $query): Builder
    {
        return $query->where('status', 'buka');
    }

    public function getLabelJenisAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function sisaKuota(): int
    {
        return max(0, (int) $this->kuota - $this->pendaftar()->whereNotIn('status', ['ditolak', 'batal'])->count());
    }
}
