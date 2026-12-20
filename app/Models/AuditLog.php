<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'audit_log';

    protected $fillable = [
        'user_id',
        'aksi',
        'model_type',
        'model_id',
        'data_lama',
        'data_baru',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'data_lama' => 'array',
            'data_baru' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function labelModel(): string
    {
        $kelas = class_basename((string) $this->model_type);

        return match ($kelas) {
            'User' => 'Pengguna',
            'RevisiNilai' => 'Revisi Nilai',
            'Nilai' => 'Nilai',
            'Kelas' => 'Kelas / Kunci Nilai',
            'Pembayaran' => 'Pembayaran',
            'Tagihan' => 'Tagihan',
            default => $kelas,
        };
    }
}
