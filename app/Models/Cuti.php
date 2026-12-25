<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cuti extends Model
{
    use HasFactory;

    public const STATUS = [
        'diajukan' => 'Diajukan',
        'direkomendasikan' => 'Direkomendasikan',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
    ];

    protected $table = 'cuti';

    protected $fillable = [
        'pegawai_id',
        'jenis_cuti_id',
        'tahun',
        'tanggal_mulai',
        'tanggal_selesai',
        'jumlah_hari',
        'alasan',
        'dokumen',
        'dokumen_drive_id',
        'dokumen_drive_url',
        'status',
        'direkomendasikan_oleh_id',
        'direkomendasikan_at',
        'catatan_rekomendasi',
        'disetujui_oleh_id',
        'disetujui_at',
        'alasan_penolakan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'jumlah_hari' => 'integer',
            'tahun' => 'integer',
            'direkomendasikan_at' => 'datetime',
            'disetujui_at' => 'datetime',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function jenisCuti(): BelongsTo
    {
        return $this->belongsTo(JenisCuti::class);
    }

    public function perekomendasi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'direkomendasikan_oleh_id');
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh_id');
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }
}
