<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PengumpulanTugas extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'pengumpulan_tugas';

    protected $fillable = [
        'tugas_id',
        'mahasiswa_id',
        'catatan',
        'file_penyimpanan',
        'file_path',
        'file_drive_id',
        'file_nama',
        'file_mime',
        'file_ukuran',
        'submitted_at',
        'terlambat',
        'nilai',
        'umpan_balik',
        'dinilai_at',
        'dinilai_oleh_id',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'dinilai_at' => 'datetime',
            'terlambat' => 'boolean',
            'nilai' => 'integer',
            'file_ukuran' => 'integer',
        ];
    }

    public function tugas(): BelongsTo
    {
        return $this->belongsTo(Tugas::class);
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function penilai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dinilai_oleh_id');
    }

    public function punyaFile(): bool
    {
        return $this->file_path !== null || $this->file_drive_id !== null;
    }

    public function sudahDinilai(): bool
    {
        return $this->nilai !== null;
    }
}
