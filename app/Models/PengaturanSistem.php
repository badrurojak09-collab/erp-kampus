<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanSistem extends Model
{
    protected $table = 'pengaturan_sistem';

    protected $fillable = [
        'nama_institusi',
        'jenis_perguruan_tinggi',
        'alamat',
        'telepon',
        'email',
        'logo',
        'format_nim',
        'tahun_akademik_id',
        'denda_perpustakaan',
    ];

    protected function casts(): array
    {
        return [
            'denda_perpustakaan' => 'decimal:2',
        ];
    }

    public static function aktif(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            [
                'nama_institusi' => config('sistem.nama_institusi', 'ERP Kampus'),
                'jenis_perguruan_tinggi' => config('sistem.jenis_perguruan_tinggi', 'universitas'),
                'alamat' => config('sistem.alamat'),
                'telepon' => config('sistem.telepon'),
                'email' => config('sistem.email'),
                'format_nim' => config('sistem.format_nim', '{tahun}{kode_prodi}{urut}'),
                'denda_perpustakaan' => config('sistem.denda_perpustakaan', 1000),
            ],
        );
    }

    public function getLabelJenisAttribute(): string
    {
        return config('sistem.jenis.'.$this->jenis_perguruan_tinggi, $this->jenis_perguruan_tinggi);
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo ? asset('uploads/'.$this->logo) : null;
    }

    public function getKontakAttribute(): string
    {
        return collect([
            $this->alamat,
            $this->telepon ? 'Telp. '.$this->telepon : null,
            $this->email,
        ])->filter()->implode(' · ');
    }
}
