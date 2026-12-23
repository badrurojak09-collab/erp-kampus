<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CmsStatistik extends Model
{
    public const SUMBER = [
        'manual' => 'Manual (Isi Sendiri)',
        'mahasiswa_aktif' => 'Otomatis: Mahasiswa Aktif',
        'dosen_aktif' => 'Otomatis: Dosen Aktif',
        'prodi_aktif' => 'Otomatis: Program Studi',
        'fakultas_aktif' => 'Otomatis: Fakultas',
        'akreditasi_institusi' => 'Otomatis: Akreditasi Institusi',
    ];

    protected $table = 'cms_statistik';

    protected $fillable = [
        'label',
        'nilai',
        'suffix',
        'keterangan',
        'sumber',
        'urutan',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'is_aktif' => 'boolean',
        ];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_aktif', true)->orderBy('urutan')->orderBy('id');
    }

    public function getLabelSumberAttribute(): string
    {
        return self::SUMBER[$this->sumber] ?? $this->sumber;
    }

    /**
     * Hitung nilai tampil menggunakan sumber master DB bila dipilih.
     *
     * @param  array<string, string|int|null>  $ringkasanDb
     */
    public function nilaiTampil(array $ringkasanDb = []): string
    {
        $manual = trim((string) ($this->nilai ?? ''));

        if ($this->sumber !== 'manual' && array_key_exists($this->sumber, $ringkasanDb)) {
            $nilaiDb = $ringkasanDb[$this->sumber];

            if (is_int($nilaiDb)) {
                if ($nilaiDb > 0 || $manual === '') {
                    return number_format($nilaiDb, 0, ',', '.');
                }
            } elseif (is_string($nilaiDb) && trim($nilaiDb) !== '') {
                return trim($nilaiDb);
            }
        }

        return $manual !== '' ? $manual : '0';
    }
}
