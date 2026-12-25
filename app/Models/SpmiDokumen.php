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
        'sop' => 'SOP',
        'renstra' => 'Renstra',
        'laporan' => 'Laporan',
        'lainnya' => 'Lainnya',
    ];

    public const STATUS = [
        'draf' => 'Draf',
        'berlaku' => 'Berlaku',
        'revisi' => 'Revisi',
        'kadaluarsa' => 'Kadaluarsa',
        'arsip' => 'Arsip',
    ];

    protected $table = 'spmi_dokumen';

    protected $fillable = [
        'prodi_id',
        'akreditasi_prodi_id',
        'unit_kerja_id',
        'judul',
        'kode',
        'jenis',
        'versi',
        'tahun',
        'tanggal_terbit',
        'status',
        'pemilik',
        'ringkasan',
        'dasar_hukum',
        'keterangan',
        'file',
        'penyimpanan',
        'file_drive_id',
        'file_drive_url',
        'drive_file_id',
        'drive_url',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'tanggal_terbit' => 'date',
        ];
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function akreditasiProdi(): BelongsTo
    {
        return $this->belongsTo(AkreditasiProdi::class);
    }

    /**
     * @return array<string, string>
     */
    public static function opsiJenis(): array
    {
        return MasterMutu::opsi('jenis_dokumen', self::JENIS);
    }

    /**
     * @return array<string, string>
     */
    public static function opsiStatus(): array
    {
        return MasterMutu::opsi('status_dokumen', self::STATUS);
    }

    public function getLabelJenisAttribute(): string
    {
        return MasterMutu::label('jenis_dokumen', $this->jenis, self::JENIS);
    }

    public function getLabelStatusAttribute(): string
    {
        return MasterMutu::label('status_dokumen', $this->status, self::STATUS);
    }

    public function getUrlFileAttribute(): ?string
    {
        if ($this->drive_url) {
            return $this->drive_url;
        }

        return $this->file ? asset('uploads/'.$this->file) : null;
    }
}
