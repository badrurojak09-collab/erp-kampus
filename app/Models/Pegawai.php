<?php

namespace App\Models;

use App\Models\Concerns\PunyaPencarian;
use App\Support\Tanggal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pegawai extends Model
{
    use HasFactory;
    use PunyaPencarian;
    use SoftDeletes;

    public const STATUS_KEPEGAWAIAN = [
        'tetap' => 'Tetap',
        'kontrak' => 'Kontrak',
        'honorer' => 'Honorer',
    ];

    public const JENIS_KELAMIN = [
        'L' => 'Laki-laki',
        'P' => 'Perempuan',
    ];

    protected $table = 'pegawai';

    protected $fillable = [
        'nip',
        'nama',
        'jenis_kelamin',
        'tanggal_lahir',
        'alamat',
        'telepon',
        'email',
        'status_kepegawaian',
        'tanggal_masuk',
        'unit_kerja_id',
        'jabatan_id',
        'prodi_id',
        'atasan_id',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'tanggal_masuk' => 'date',
        ];
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class);
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public function atasan(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'atasan_id');
    }

    public function bawahan(): HasMany
    {
        return $this->hasMany(Pegawai::class, 'atasan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function dosen(): HasOne
    {
        return $this->hasOne(Dosen::class);
    }

    public function riwayatJabatan(): HasMany
    {
        return $this->hasMany(RiwayatJabatan::class);
    }

    public function riwayatPendidikan(): HasMany
    {
        return $this->hasMany(RiwayatPendidikan::class);
    }

    public function presensi(): HasMany
    {
        return $this->hasMany(PresensiPegawai::class);
    }

    public function cuti(): HasMany
    {
        return $this->hasMany(Cuti::class);
    }

    public function saldoCuti(): HasMany
    {
        return $this->hasMany(SaldoCuti::class);
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query;
    }

    public function saldoCutiTahun(int $tahun): ?SaldoCuti
    {
        return $this->saldoCuti()->where('tahun', $tahun)->first();
    }

    public function getLabelStatusKepegawaianAttribute(): string
    {
        return self::STATUS_KEPEGAWAIAN[$this->status_kepegawaian] ?? $this->status_kepegawaian;
    }

    public function getTanggalLahirIndonesiaAttribute(): string
    {
        return Tanggal::format($this->tanggal_lahir);
    }
}
