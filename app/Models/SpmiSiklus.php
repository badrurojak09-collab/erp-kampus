<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpmiSiklus extends Model
{
    public const STATUS = [
        'direncanakan' => 'Direncanakan',
        'berjalan' => 'Berjalan',
        'dievaluasi' => 'Dievaluasi',
        'selesai' => 'Selesai',
    ];

    public const TAHAP = [
        'penetapan' => 'Penetapan',
        'pelaksanaan' => 'Pelaksanaan',
        'evaluasi' => 'Evaluasi',
        'pengendalian' => 'Pengendalian',
        'peningkatan' => 'Peningkatan',
    ];

    protected $table = 'spmi_siklus';

    protected $fillable = [
        'nama',
        'tahun_akademik_id',
        'periode',
        'status',
        'tanggal_mulai',
        'tanggal_selesai',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    public function tahunAkademik(): BelongsTo
    {
        return $this->belongsTo(TahunAkademik::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SpmiPpepItem::class, 'siklus_id')->orderBy('id');
    }

    public function getLabelStatusAttribute(): string
    {
        return MasterMutu::label('status_siklus', $this->status, self::STATUS);
    }

    public function getPersentaseProgresAttribute(): int
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();

        if ($items->isEmpty()) {
            return 0;
        }

        $total = 0;

        foreach ($items as $item) {
            $tahap = 1;

            if ($item->realisasi !== null) {
                $tahap++;
            }
            if ($item->tercapai !== null) {
                $tahap++;
            }
            if (filled($item->tindakan_koreksi)) {
                $tahap++;
            }
            if (filled($item->rencana_peningkatan)) {
                $tahap++;
            }

            $total += $tahap;
        }

        return (int) round($total / ($items->count() * 5) * 100);
    }
}
