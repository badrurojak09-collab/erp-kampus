<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tugas extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'tugas';

    protected $fillable = [
        'kelas_id',
        'judul',
        'deskripsi',
        'tenggat_at',
        'file_penyimpanan',
        'file_path',
        'file_drive_id',
        'file_nama',
        'file_mime',
        'file_ukuran',
        'nilai_maksimal',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tenggat_at' => 'datetime',
            'nilai_maksimal' => 'integer',
            'file_ukuran' => 'integer',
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

    public function pengumpulan(): HasMany
    {
        return $this->hasMany(PengumpulanTugas::class);
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function punyaFile(): bool
    {
        return $this->file_path !== null || $this->file_drive_id !== null;
    }

    public function terlambatUntuk(?\DateTimeInterface $waktu = null): bool
    {
        if ($this->tenggat_at === null) {
            return false;
        }

        $waktu = $waktu ?? now();

        return $waktu->getTimestamp() > $this->tenggat_at->getTimestamp();
    }
}
