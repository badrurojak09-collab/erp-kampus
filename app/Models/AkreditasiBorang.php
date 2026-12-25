<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AkreditasiBorang extends Model
{
    public const JENIS = [
        'borang' => 'Borang',
        'led' => 'LED',
        'dokumen' => 'Dokumen Pendukung',
    ];

    protected $table = 'akreditasi_borang';

    protected $fillable = ['prodi_id', 'nama', 'jenis', 'file', 'keterangan', 'dasar_hukum', 'file_drive_id', 'file_drive_url'];

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    /**
     * @return array<string, string>
     */
    public static function opsiJenis(): array
    {
        return MasterMutu::opsi('jenis_borang', self::JENIS);
    }

    public function getLabelJenisAttribute(): string
    {
        return MasterMutu::label('jenis_borang', $this->jenis, self::JENIS);
    }

    public function getUrlFileAttribute(): ?string
    {
        return $this->file ? asset('uploads/'.$this->file) : null;
    }
}
