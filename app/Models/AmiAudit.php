<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AmiAudit extends Model
{
    public const STATUS = [
        'direncanakan' => 'Direncanakan',
        'berjalan' => 'Berjalan',
        'selesai' => 'Selesai',
    ];

    protected $table = 'ami_audit';

    protected $fillable = [
        'prodi_id',
        'akreditasi_prodi_id',
        'nama',
        'tahun',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
        'auditor',
        'temuan',
        'tindak_lanjut',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public function akreditasiProdi(): BelongsTo
    {
        return $this->belongsTo(AkreditasiProdi::class);
    }

    public function getLabelStatusAttribute(): string
    {
        return MasterMutu::label('status_audit', $this->status, self::STATUS);
    }
}
