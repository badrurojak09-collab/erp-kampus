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

    protected $fillable = ['prodi_id', 'peringkat', 'lembaga', 'nomor_sk', 'tanggal_sk', 'masa_berlaku_akhir'];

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

    public function amiAudit(): HasMany
    {
        return $this->hasMany(AmiAudit::class);
    }
}
