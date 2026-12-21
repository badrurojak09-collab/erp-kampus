<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AkunKeuangan extends Model
{
    public const TIPE = [
        'aset' => 'Aset',
        'kewajiban' => 'Kewajiban',
        'pendapatan' => 'Pendapatan',
        'beban' => 'Beban',
        'ekuitas' => 'Ekuitas',
    ];

    public const DASAR = [
        ['kode' => '1101', 'nama' => 'Kas/Bank QRIS', 'tipe' => 'aset'],
        ['kode' => '1201', 'nama' => 'Piutang Mahasiswa', 'tipe' => 'aset'],
        ['kode' => '4101', 'nama' => 'Pendapatan SPP', 'tipe' => 'pendapatan'],
        ['kode' => '4102', 'nama' => 'Pendapatan Daftar Ulang', 'tipe' => 'pendapatan'],
        ['kode' => '4103', 'nama' => 'Pendapatan Lain', 'tipe' => 'pendapatan'],
    ];

    protected $table = 'akun_keuangan';

    protected $fillable = ['kode', 'nama', 'tipe', 'is_aktif'];

    protected function casts(): array
    {
        return ['is_aktif' => 'boolean'];
    }

    public function detail(): HasMany
    {
        return $this->hasMany(JurnalDetail::class, 'akun_id');
    }

    public function getLabelTipeAttribute(): string
    {
        return self::TIPE[$this->tipe] ?? $this->tipe;
    }
}
