<?php

namespace App\Models;

use App\Models\Concerns\PunyaStatusAkreditasi;
use Illuminate\Database\Eloquent\Model;

class AkreditasiInstitusi extends Model
{
    use PunyaStatusAkreditasi;

    protected $table = 'akreditasi_institusi';

    protected $fillable = ['peringkat', 'lembaga', 'nomor_sk', 'tanggal_sk', 'masa_berlaku_akhir'];

    protected function casts(): array
    {
        return [
            'tanggal_sk' => 'date',
            'masa_berlaku_akhir' => 'date',
        ];
    }

    public static function aktif(): self
    {
        return static::query()->firstOrCreate(['id' => 1]);
    }
}
