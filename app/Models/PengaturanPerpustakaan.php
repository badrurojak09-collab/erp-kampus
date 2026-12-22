<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class PengaturanPerpustakaan extends Model
{
    use HasFactory;

    protected $table = 'pengaturan_perpustakaan';

    protected $fillable = [
        'denda_per_hari',
        'maks_pinjam',
        'lama_pinjam_hari',
        'maks_perpanjangan',
        'denda_maksimal',
        'blokir_denda_melebihi',
        'blokir_terlambat_hari',
    ];

    protected function casts(): array
    {
        return [
            'denda_per_hari' => 'decimal:2',
            'denda_maksimal' => 'decimal:2',
            'maks_pinjam' => 'integer',
            'lama_pinjam_hari' => 'integer',
            'maks_perpanjangan' => 'integer',
            'blokir_denda_melebihi' => 'decimal:2',
            'blokir_terlambat_hari' => 'integer',
        ];
    }

    /**
     * Baris pengaturan aktif. Dibuat dari pengaturan sistem/config saat pertama kali dipakai.
     */
    public static function aktif(): self
    {
        $sistem = PengaturanSistem::aktif()->perpustakaanConfig();
        $atribut = [
            'denda_per_hari' => $sistem['denda_per_hari'],
            'maks_pinjam' => $sistem['maks_eksemplar_per_anggota'],
            'lama_pinjam_hari' => $sistem['lama_pinjam_default'],
        ];

        $tabel = (new static)->getTable();
        $kolomOpsional = [
            'maks_perpanjangan' => $sistem['maks_perpanjangan_perpustakaan'],
            'denda_maksimal' => $sistem['denda_maksimal_perpustakaan'],
            'blokir_denda_melebihi' => $sistem['blokir_denda_melebihi'],
            'blokir_terlambat_hari' => $sistem['blokir_terlambat_hari'],
        ];

        foreach ($kolomOpsional as $kolom => $nilai) {
            if (Schema::hasColumn($tabel, $kolom)) {
                $atribut[$kolom] = $nilai;
            }
        }

        return static::query()->firstOrCreate(['id' => 1], $atribut);
    }

    public function getMaksPerpanjanganEfektifAttribute(): int
    {
        return (int) ($this->attributes['maks_perpanjangan'] ?? config('perpustakaan.maks_perpanjangan', 2));
    }

    public function getDendaMaksimalEfektifAttribute(): float
    {
        return (float) ($this->attributes['denda_maksimal'] ?? config('perpustakaan.denda_maksimal', 50000));
    }

    public function getBlokirDendaMelebihiEfektifAttribute(): float
    {
        return (float) ($this->attributes['blokir_denda_melebihi'] ?? config('perpustakaan.blokir_denda_melebihi', 50000));
    }

    public function getBlokirTerlambatHariEfektifAttribute(): int
    {
        return (int) ($this->attributes['blokir_terlambat_hari'] ?? config('perpustakaan.blokir_terlambat_hari', 14));
    }
}
