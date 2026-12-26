<?php

namespace App\Models;

use App\Models\Concerns\PunyaPencarian;
use App\Support\Tanggal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Mahasiswa extends Model
{
    use HasFactory;
    use PunyaPencarian;
    use SoftDeletes;

    public const STATUS = [
        'aktif' => 'Aktif',
        'cuti' => 'Cuti',
        'lulus' => 'Lulus',
        'doa' => 'Drop Out (DO)',
    ];

    public const JENIS_KELAMIN = [
        'L' => 'Laki-laki',
        'P' => 'Perempuan',
    ];

    protected $table = 'mahasiswa';

    protected $fillable = [
        'feeder_id',
        'nim',
        'nama',
        'nik',
        'nisn',
        'alamat',
        'prodi_id',
        'dosen_wali_id',
        'angkatan',
        'tanggal_masuk',
        'jenis_kelamin',
        'tanggal_lahir',
        'no_hp',
        'email',
        'status',
        'user_id',
        'blok_akademik_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'tanggal_masuk' => 'date',
            'angkatan' => 'integer',
        ];
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function catatanPerwalian(): HasMany
    {
        return $this->hasMany(CatatanPerwalian::class);
    }

    public function dosenWali(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_wali_id');
    }

    public function krs(): HasMany
    {
        return $this->hasMany(Krs::class);
    }

    public function tagihan(): HasMany
    {
        return $this->hasMany(Tagihan::class);
    }

    public function beasiswa(): BelongsToMany
    {
        return $this->belongsToMany(Beasiswa::class, 'beasiswa_mahasiswa')->withTimestamps();
    }

    public function blokirOverride(): HasOne
    {
        return $this->hasOne(BlokirKrsOverride::class);
    }

    public function pembayaran(): HasManyThrough
    {
        return $this->hasManyThrough(Pembayaran::class, Tagihan::class);
    }

    public function anggotaPerpustakaan(): HasOne
    {
        return $this->hasOne(AnggotaPerpustakaan::class);
    }

    public function surat(): HasMany
    {
        return $this->hasMany(Surat::class);
    }

    public function blokAkademik(): BelongsTo
    {
        return $this->belongsTo(BlokAkademik::class, 'blok_akademik_id');
    }

    public function mbkmPendaftar(): HasMany
    {
        return $this->hasMany(MbkmPendaftar::class);
    }

    public function rplPengajuan(): HasMany
    {
        return $this->hasMany(RplPengajuan::class);
    }

    protected static function booted(): void
    {
        static::updated(function (Mahasiswa $mahasiswa): void {
            if (! $mahasiswa->wasChanged('status')) {
                return;
            }

            RiwayatStatusMahasiswa::create([
                'mahasiswa_id' => $mahasiswa->id,
                'status' => $mahasiswa->status,
                'tanggal_mulai' => now()->toDateString(),
                'user_id' => auth()->id(),
            ]);
        });
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatusMahasiswa::class)->orderByDesc('tanggal_mulai')->orderByDesc('id');
    }

    public function cutiAkademik(): HasMany
    {
        return $this->hasMany(CutiAkademik::class)->orderByDesc('tanggal_mulai');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }

    public function getTanggalLahirIndonesiaAttribute(): string
    {
        return Tanggal::format($this->tanggal_lahir);
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }
}
