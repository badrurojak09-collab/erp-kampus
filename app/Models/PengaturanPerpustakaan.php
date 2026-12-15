<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PengaturanPerpustakaan extends Model
{
    use HasFactory;

    protected $table = 'pengaturan_perpustakaan';

    protected $fillable = ['denda_per_hari', 'maks_pinjam', 'lama_pinjam_hari'];

    protected function casts(): array
    {
        return [
            'denda_per_hari' => 'decimal:2',
            'maks_pinjam' => 'integer',
            'lama_pinjam_hari' => 'integer',
        ];
    }

    /**
     * Baris pengaturan aktif. Dibuat dari config saat pertama kali dipakai.
     */
    public static function aktif(): self
    {
        return static::query()->firstOrCreate(['id' => 1], [
            'denda_per_hari' => PengaturanSistem::aktif()->denda_perpustakaan ?? config('perpustakaan.denda_per_hari'),
            'maks_pinjam' => config('perpustakaan.maks_pinjam'),
            'lama_pinjam_hari' => config('perpustakaan.lama_pinjam_hari'),
        ]);
    }
}
