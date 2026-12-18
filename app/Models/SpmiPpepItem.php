<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpmiPpepItem extends Model
{
    public const STATUS_PENGENDALIAN = [
        'belum' => 'Belum Ditindaklanjuti',
        'proses' => 'Dalam Proses',
        'selesai' => 'Selesai',
    ];

    protected $table = 'spmi_ppep_item';

    protected $fillable = [
        'siklus_id',
        'standar_id',
        'indikator_id',
        'pegawai_id',
        'unit_kerja_id',
        'target',
        'satuan',
        'jadwal_mulai',
        'jadwal_selesai',
        'realisasi',
        'catatan_pelaksanaan',
        'lampiran',
        'tercapai',
        'analisis_evaluasi',
        'rekomendasi_evaluasi',
        'tindakan_koreksi',
        'pengendalian_pegawai_id',
        'tenggat',
        'status_pengendalian',
        'tindak_lanjut',
        'verifikasi_catatan',
        'diverifikasi_oleh_id',
        'diverifikasi_at',
        'rencana_peningkatan',
    ];

    protected function casts(): array
    {
        return [
            'target' => 'decimal:2',
            'realisasi' => 'decimal:2',
            'tercapai' => 'boolean',
            'jadwal_mulai' => 'date',
            'jadwal_selesai' => 'date',
            'tenggat' => 'date',
            'diverifikasi_at' => 'datetime',
        ];
    }

    public function siklus(): BelongsTo
    {
        return $this->belongsTo(SpmiSiklus::class, 'siklus_id');
    }

    public function standar(): BelongsTo
    {
        return $this->belongsTo(SpmiStandar::class, 'standar_id');
    }

    public function indikator(): BelongsTo
    {
        return $this->belongsTo(SpmiStandarIndikator::class, 'indikator_id');
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function pengendalianPegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pengendalian_pegawai_id');
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    public function diverifikasiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh_id');
    }

    public function getPersentaseCapaianAttribute(): ?float
    {
        if ($this->realisasi === null || (float) $this->target <= 0) {
            return null;
        }

        return round((float) $this->realisasi / (float) $this->target * 100, 1);
    }

    public function getLabelStatusPengendalianAttribute(): string
    {
        return self::STATUS_PENGENDALIAN[$this->status_pengendalian] ?? $this->status_pengendalian;
    }

    public function getUrlLampiranAttribute(): ?string
    {
        return $this->lampiran ? asset('uploads/'.$this->lampiran) : null;
    }
}
