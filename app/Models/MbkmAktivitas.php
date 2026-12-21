<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MbkmAktivitas extends Model
{
    protected $table = 'mbkm_aktivitas';

    protected $fillable = ['pendaftar_id', 'tanggal', 'judul', 'deskripsi', 'file_bukti', 'catatan_dosen'];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function pendaftar(): BelongsTo
    {
        return $this->belongsTo(MbkmPendaftar::class, 'pendaftar_id');
    }
}
