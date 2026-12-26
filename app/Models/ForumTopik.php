<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ForumTopik extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'forum_topik';

    protected $fillable = [
        'kelas_id',
        'user_id',
        'judul',
        'isi',
        'status',
        'is_pinned',
        'file_penyimpanan',
        'file_path',
        'file_drive_id',
        'file_nama',
        'file_mime',
        'file_ukuran',
    ];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
        ];
    }

    public const STATUS = [
        'buka' => 'Buka',
        'tutup' => 'Tutup',
    ];

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function penulis(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function balasan(): HasMany
    {
        return $this->hasMany(ForumBalasan::class, 'topik_id')->orderBy('created_at');
    }

    public function terbuka(): bool
    {
        return $this->status === 'buka';
    }

    public function punyaFile(): bool
    {
        return ! empty($this->file_path) || ! empty($this->file_drive_id);
    }
}
