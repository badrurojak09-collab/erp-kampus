<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pengumuman extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const TARGET = [
        'semua' => 'Semua Pengguna',
        'peran' => 'Peran Tertentu',
        'prodi' => 'Program Studi Tertentu',
    ];

    public const STATUS = [
        'draf' => 'Draf',
        'terbit' => 'Terbit',
    ];

    protected $table = 'pengumuman';

    protected $fillable = [
        'judul',
        'isi',
        'target',
        'target_peran',
        'target_prodi_id',
        'tanggal_mulai',
        'tanggal_berakhir',
        'status',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_berakhir' => 'date',
        ];
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'target_prodi_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeAktif(Builder $query, ?CarbonInterface $tanggal = null): Builder
    {
        $tanggal ??= now();

        return $query->where('status', 'terbit')
            ->whereDate('tanggal_mulai', '<=', $tanggal->toDateString())
            ->whereDate('tanggal_berakhir', '>=', $tanggal->toDateString());
    }

    /**
     * Pengumuman aktif yang targetnya cocok untuk pengguna.
     */
    public function scopeUntukPengguna(Builder $query, User $pengguna): Builder
    {
        $prodiId = $pengguna->prodiEfektifId();

        return $query->aktif()->where(function (Builder $sub) use ($pengguna, $prodiId) {
            $sub->where('target', 'semua')
                ->orWhere(fn (Builder $peran) => $peran
                    ->where('target', 'peran')
                    ->whereIn('target_peran', $pengguna->getRoleNames()->all()))
                ->orWhere(function (Builder $prodi) use ($prodiId) {
                    if ($prodiId === null) {
                        $prodi->whereRaw('1 = 0');

                        return;
                    }

                    $prodi->where('target', 'prodi')->where('target_prodi_id', $prodiId);
                });
        });
    }

    public function getLabelTargetAttribute(): string
    {
        return match ($this->target) {
            'peran' => 'Peran: '.(User::LABEL_PERAN[$this->target_peran] ?? $this->target_peran),
            'prodi' => 'Prodi: '.($this->prodi?->nama ?? '-'),
            default => 'Semua Pengguna',
        };
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }
}
