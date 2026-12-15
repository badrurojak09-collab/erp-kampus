<?php

namespace App\Models;

use App\Models\Concerns\PunyaPencarian;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Surat extends Model
{
    use HasFactory;
    use PunyaPencarian;
    use SoftDeletes;

    public const JENIS = [
        'masuk' => 'Surat Masuk',
        'keluar' => 'Surat Keluar',
    ];

    public const SIFAT = [
        'biasa' => 'Biasa',
        'penting' => 'Penting',
        'rahasia' => 'Rahasia',
    ];

    public const STATUS = [
        'baru' => 'Baru',
        'diproses' => 'Diproses',
        'selesai' => 'Selesai',
    ];

    public const KODE_SURAT = [
        'UND' => 'Undangan',
        'SK' => 'Surat Keputusan',
        'SRT' => 'Surat Tugas',
        'KET' => 'Surat Keterangan',
        'PMH' => 'Permohonan',
    ];

    protected $table = 'surat';

    protected $fillable = [
        'jenis',
        'kode_surat',
        'nomor_urut',
        'nomor_surat',
        'tahun',
        'tanggal',
        'pengirim',
        'tujuan',
        'perihal',
        'sifat',
        'lampiran',
        'file_scan',
        'status',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'tahun' => 'integer',
            'nomor_urut' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getLabelJenisAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }

    public function getLabelSifatAttribute(): string
    {
        return self::SIFAT[$this->sifat] ?? $this->sifat;
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }
}
