<?php

namespace App\Models;

use App\Models\Concerns\PunyaStatusAkreditasi;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AkreditasiProdi extends Model
{
    use HasFactory;
    use PunyaStatusAkreditasi;

    public const PERINGKAT = [
        'Unggul',
        'Baik Sekali',
        'Baik',
        'A',
        'B',
        'C',
        'Terakreditasi',
        'Belum Terakreditasi',
    ];

    public const LEMBAGA = [
        'BAN-PT',
        'LAM-INFOKOM',
        'LAMEMBA',
        'LAMDIK',
        'LAM-PTKes',
        'LAM-EMBA',
    ];

    protected $table = 'akreditasi_prodi';

    public const STATUS = [
        'aktif' => 'Aktif',
        'riwayat' => 'Riwayat',
    ];

    protected $fillable = ['prodi_id', 'peringkat', 'lembaga', 'nomor_sk', 'tanggal_sk', 'masa_berlaku_akhir', 'file_sk', 'status', 'keterangan', 'dasar_hukum', 'file_sk_drive_id', 'file_sk_drive_url'];

    protected function casts(): array
    {
        return [
            'tanggal_sk' => 'date',
            'masa_berlaku_akhir' => 'date',
        ];
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public function spmiDokumen(): HasMany
    {
        return $this->hasMany(SpmiDokumen::class);
    }

    /**
     * @return array<string, string>
     */
    public static function opsiPeringkat(): array
    {
        $bawaan = array_combine(self::PERINGKAT, self::PERINGKAT);

        return MasterMutu::opsi('peringkat_akreditasi', $bawaan);
    }

    /**
     * @return array<string, string>
     */
    public static function opsiLembaga(): array
    {
        $bawaan = array_combine(self::LEMBAGA, self::LEMBAGA);

        return MasterMutu::opsi('lembaga_akreditasi', $bawaan);
    }

    /**
     * @return array<string, string>
     */
    public static function opsiStatus(): array
    {
        return MasterMutu::opsi('status_akreditasi', self::STATUS);
    }

    public function getLabelStatusAttribute(): string
    {
        return MasterMutu::label('status_akreditasi', $this->status, self::STATUS);
    }

    public function getUrlFileSkAttribute(): ?string
    {
        return $this->file_sk ? asset('uploads/'.$this->file_sk) : null;
    }

    public function amiAudit(): HasMany
    {
        return $this->hasMany(AmiAudit::class);
    }
}
