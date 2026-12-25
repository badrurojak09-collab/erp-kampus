<?php

namespace App\Models;

use App\Models\Concerns\PunyaPencarian;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Prodi extends Model
{
    use HasFactory;
    use PunyaPencarian;
    use SoftDeletes;

    public const JENJANG = ['D3', 'S1', 'S2'];

    protected $table = 'prodi';

    protected $fillable = [
        'feeder_id',
        'fakultas_id',
        'kode_prodi',
        'nama',
        'jenjang',
        'ketua_prodi_nama',
        'ketua_prodi_gelar',
        'ketua_prodi_nidn',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    public function scopeAktif($query)
    {
        return $query->where('aktif', true);
    }

    public function fakultas(): BelongsTo
    {
        return $this->belongsTo(Fakultas::class);
    }

    public function mahasiswa(): HasMany
    {
        return $this->hasMany(Mahasiswa::class);
    }

    public function dosen(): HasMany
    {
        return $this->hasMany(Dosen::class);
    }

    public function mataKuliah(): HasMany
    {
        return $this->hasMany(MataKuliah::class);
    }

    public function akreditasiProdi(): HasOne
    {
        return $this->hasOne(AkreditasiProdi::class);
    }

    public function akreditasiTerbaru(): HasOne
    {
        return $this->hasOne(AkreditasiProdi::class)->latestOfMany('masa_berlaku_akhir');
    }

    public function borangAkreditasi(): HasMany
    {
        return $this->hasMany(AkreditasiBorang::class)->orderBy('id');
    }

    public function butirAkreditasi(): HasMany
    {
        return $this->hasMany(AkreditasiButir::class)->orderBy('id');
    }

    public function kuotaPmb(): HasOne
    {
        return $this->hasOne(KuotaPmbProdi::class);
    }

    public function spmiDokumen(): HasMany
    {
        return $this->hasMany(SpmiDokumen::class);
    }

    public function amiAudit(): HasMany
    {
        return $this->hasMany(AmiAudit::class);
    }

    public function getNamaLengkapAttribute(): string
    {
        return $this->jenjang.' - '.$this->nama;
    }

    public function getKetuaProdiLengkapAttribute(): string
    {
        $nama = trim((string) $this->ketua_prodi_nama);

        if ($nama === '') {
            return '';
        }

        $gelar = trim(ltrim((string) $this->ketua_prodi_gelar, ', '));

        if ($gelar !== '' && ! str_ends_with(mb_strtolower($nama), mb_strtolower($gelar))) {
            $nama .= ', '.$gelar;
        }

        return $nama;
    }
}
