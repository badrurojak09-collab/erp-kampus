<?php

namespace App\Models;

use App\Models\Concerns\PunyaStatusAkreditasi;
use Illuminate\Database\Eloquent\Model;

class AkreditasiInstitusi extends Model
{
    use PunyaStatusAkreditasi;

    protected $table = 'akreditasi_institusi';

    protected $fillable = ['peringkat', 'lembaga', 'nomor_sk', 'tanggal_sk', 'masa_berlaku_akhir', 'file_sk', 'status', 'keterangan', 'dasar_hukum', 'file_sk_drive_id', 'file_sk_drive_url'];

    protected function casts(): array
    {
        return [
            'tanggal_sk' => 'date',
            'masa_berlaku_akhir' => 'date',
        ];
    }

    public static function aktif(): self
    {
        $terbaru = static::query()
            ->orderByDesc('masa_berlaku_akhir')
            ->orderByDesc('id')
            ->first();

        return $terbaru ?? static::query()->create(['status' => 'aktif']);
    }

    public function getLabelStatusAttribute(): string
    {
        return MasterMutu::label('status_akreditasi', $this->status, AkreditasiProdi::STATUS);
    }

    public function getUrlFileSkAttribute(): ?string
    {
        return $this->file_sk ? asset('uploads/'.$this->file_sk) : null;
    }
}
