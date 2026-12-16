<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class PengaturanPmb extends Model
{
    public const MODE_KUOTA = [
        'standar' => 'Standar (rasio dosen:mahasiswa)',
        'manual' => 'Manual / Fleksibel',
    ];

    protected $table = 'pengaturan_pmb';

    protected $fillable = [
        'bobot_rapor',
        'bobot_tes',
        'mode_kuota',
        'rasio_dosen_mahasiswa',
        'persen_cadangan',
        'daftar_ulang_mulai',
        'daftar_ulang_selesai',
        'biaya_daftar_ulang',
    ];

    protected function casts(): array
    {
        return [
            'bobot_rapor' => 'decimal:2',
            'bobot_tes' => 'decimal:2',
            'rasio_dosen_mahasiswa' => 'integer',
            'persen_cadangan' => 'integer',
            'daftar_ulang_mulai' => 'date',
            'daftar_ulang_selesai' => 'date',
            'biaya_daftar_ulang' => 'decimal:2',
        ];
    }

    public static function aktif(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            [
                'bobot_rapor' => config('pmb.bobot_rapor', 40),
                'bobot_tes' => config('pmb.bobot_tes', 60),
                'mode_kuota' => config('pmb.mode_kuota', 'standar'),
                'rasio_dosen_mahasiswa' => config('pmb.rasio_dosen_mahasiswa', 30),
                'persen_cadangan' => config('pmb.cadangan_persen', 20),
                'biaya_daftar_ulang' => 0,
            ],
        );
    }

    public function dalamPeriodeDaftarUlang(?Carbon $tanggal = null): bool
    {
        if (! $this->daftar_ulang_mulai || ! $this->daftar_ulang_selesai) {
            return false;
        }

        $tanggal = ($tanggal ?? today())->copy()->startOfDay();

        return $tanggal->gte($this->daftar_ulang_mulai)
            && $tanggal->lte($this->daftar_ulang_selesai);
    }

    public function getLabelPeriodeDaftarUlangAttribute(): string
    {
        if (! $this->daftar_ulang_mulai || ! $this->daftar_ulang_selesai) {
            return 'Belum diatur';
        }

        return $this->daftar_ulang_mulai->format('d/m/Y').' s.d. '.$this->daftar_ulang_selesai->format('d/m/Y');
    }

    public function getLabelModeKuotaAttribute(): string
    {
        return self::MODE_KUOTA[$this->mode_kuota] ?? $this->mode_kuota;
    }
}
