<?php

namespace App\Models;

use App\Models\Concerns\PunyaPencarian;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class JalurPmb extends Model
{
    use HasFactory;
    use PunyaPencarian;
    use SoftDeletes;

    protected $table = 'jalur_pmb';

    protected $fillable = ['kode', 'nama', 'biaya_pendaftaran', 'keterangan', 'is_aktif'];

    protected function casts(): array
    {
        return [
            'biaya_pendaftaran' => 'decimal:2',
            'is_aktif' => 'boolean',
        ];
    }

    public function pendaftaran(): HasMany
    {
        return $this->hasMany(PendaftaranPmb::class, 'jalur_id');
    }
}
