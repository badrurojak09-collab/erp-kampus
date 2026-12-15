<?php

namespace App\Models;

use App\Models\Concerns\PunyaPencarian;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Fakultas extends Model
{
    use HasFactory;
    use PunyaPencarian;
    use SoftDeletes;

    protected $table = 'fakultas';

    /**
     * Apakah institusi sudah punya data fakultas. Dipakai untuk menyembunyikan
     * menu dan istilah fakultas pada perguruan tinggi tanpa fakultas.
     */
    public static function ada(): bool
    {
        return static::query()->exists();
    }

    protected $fillable = ['kode', 'nama', 'dekan'];

    public function prodi(): HasMany
    {
        return $this->hasMany(Prodi::class);
    }
}
