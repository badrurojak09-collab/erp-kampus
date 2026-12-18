<?php

namespace App\Models;

use App\Models\Concerns\PunyaPencarian;
use App\Services\AkunDosenService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Dosen extends Model
{
    use HasFactory;
    use PunyaPencarian;
    use SoftDeletes;

    public const PENDIDIKAN_TERAKHIR = ['S2', 'S3'];

    public const STATUS = [
        'aktif' => 'Aktif',
        'nonaktif' => 'Nonaktif',
    ];

    protected $table = 'dosen';

    protected $fillable = [
        'feeder_id',
        'nidn',
        'nama',
        'email',
        'tanggal_lahir',
        'prodi_id',
        'jabatan_akademik',
        'pendidikan_terakhir',
        'status',
        'user_id',
        'pegawai_id',
    ];

    protected function casts(): array
    {
        return ['tanggal_lahir' => 'date'];
    }

    protected static function booted(): void
    {
        static::created(function (Dosen $dosen): void {
            if ($dosen->user_id === null && $dosen->status === 'aktif') {
                app(AkunDosenService::class)->pastikanAkun($dosen);
            }
        });
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class);
    }

    public function mahasiswaWali(): HasMany
    {
        return $this->hasMany(Mahasiswa::class, 'dosen_wali_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }
}
