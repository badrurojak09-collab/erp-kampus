<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AmiTemuanRiwayat extends Model
{
    protected $table = 'ami_temuan_riwayat';

    protected $fillable = [
        'temuan_id',
        'tindakan_koreksi_id',
        'user_id',
        'aksi',
        'keterangan',
    ];

    public function temuan(): BelongsTo
    {
        return $this->belongsTo(AmiTemuan::class, 'temuan_id');
    }

    public function tindakan(): BelongsTo
    {
        return $this->belongsTo(AmiTindakanKoreksi::class, 'tindakan_koreksi_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
