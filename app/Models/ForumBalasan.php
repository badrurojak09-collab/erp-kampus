<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ForumBalasan extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'forum_balasan';

    protected $fillable = [
        'topik_id',
        'user_id',
        'isi',
        'file_penyimpanan',
        'file_path',
        'file_drive_id',
        'file_nama',
        'file_mime',
        'file_ukuran',
    ];

    public function topik(): BelongsTo
    {
        return $this->belongsTo(ForumTopik::class, 'topik_id');
    }

    public function penulis(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function punyaFile(): bool
    {
        return ! empty($this->file_path) || ! empty($this->file_drive_id);
    }
}
