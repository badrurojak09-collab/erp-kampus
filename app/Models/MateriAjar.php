<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MateriAjar extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'materi_ajar';

    protected $fillable = [
        'kelas_id',
        'pertemuan',
        'judul',
        'deskripsi',
        'file_penyimpanan',
        'file_path',
        'file_drive_id',
        'file_nama',
        'file_mime',
        'file_ukuran',
        'tautan',
        'status',
        'urutan',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'pertemuan' => 'integer',
            'file_ukuran' => 'integer',
            'urutan' => 'integer',
        ];
    }

    public const STATUS = [
        'draft' => 'Draft',
        'terbit' => 'Terbit',
    ];

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function punyaFile(): bool
    {
        return $this->file_path !== null || $this->file_drive_id !== null;
    }
}
