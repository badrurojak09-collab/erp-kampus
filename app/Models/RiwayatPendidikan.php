<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatPendidikan extends Model
{
    use HasFactory;

    public const JENJANG = ['D3', 'S1', 'S2', 'S3'];

    protected $table = 'riwayat_pendidikan';

    protected $fillable = ['pegawai_id', 'jenjang', 'jurusan', 'institusi', 'tahun_lulus'];

    protected function casts(): array
    {
        return ['tahun_lulus' => 'integer'];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }
}
