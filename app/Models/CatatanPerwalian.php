<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CatatanPerwalian extends Model
{
    use HasFactory;

    protected $table = 'catatan_perwalian';

    protected $fillable = [
        'mahasiswa_id',
        'dosen_wali_id',
        'tanggal',
        'jenis',
        'judul',
        'isi',
        'status_tindak_lanjut',
        'tindak_lanjut',
        'catatan_pihak_terkait',
        'is_pertemuan',
        'mahasiswa_hadir',
        'hasil_pertemuan',
        'dibuat_oleh_id',
        'dilihat_mahasiswa_at',
        'tanggapan_mahasiswa',
        'tanggapan_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'is_pertemuan' => 'boolean',
            'mahasiswa_hadir' => 'boolean',
            'dilihat_mahasiswa_at' => 'datetime',
            'tanggapan_at' => 'datetime',
        ];
    }

    public const JENIS = [
        'akademik' => 'Akademik',
        'kehadiran' => 'Kehadiran',
        'pribadi' => 'Kendala Pribadi',
        'karier' => 'Karier',
        'magang' => 'Magang/MBKM',
        'lain' => 'Lain-lain',
    ];

    public const STATUS = [
        'terbuka' => 'Terbuka',
        'proses' => 'Dalam Proses',
        'selesai' => 'Selesai',
    ];

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function dosenWali(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_wali_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh_id');
    }

    public function getLabelJenisAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status_tindak_lanjut] ?? $this->status_tindak_lanjut;
    }
}
