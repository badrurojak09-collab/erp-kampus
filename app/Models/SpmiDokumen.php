<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpmiDokumen extends Model
{
    public const JENIS = [
        'kebijakan' => 'Kebijakan',
        'manual' => 'Manual',
        'standar' => 'Standar',
        'formulir' => 'Formulir',
        'laporan' => 'Laporan',
    ];

    public const STATUS = [
        'draf' => 'Draf',
        'berlaku' => 'Berlaku',
        'arsip' => 'Arsip',
    ];

    protected $table = 'spmi_dokumen';

    protected $fillable = [
        'prodi_id',
        'akreditasi_prodi_id',
        'judul',
        'jenis',
        'tahun',
        'status',
        'keterangan',
        'file',
        'penyimpanan',
        'drive_file_id',
        'drive_url',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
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

    public function getLabelJenisAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function getUrlFileAttribute(): ?string
    {
        if ($this->drive_url) {
            return $this->drive_url;
        }

        return $this->file ? asset('uploads/'.$this->file) : null;
    }
}
