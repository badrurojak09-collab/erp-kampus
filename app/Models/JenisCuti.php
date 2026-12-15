<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisCuti extends Model
{
    use HasFactory;

    protected $table = 'jenis_cuti';

    protected $fillable = ['kode', 'nama', 'butuh_saldo'];

    protected function casts(): array
    {
        return ['butuh_saldo' => 'boolean'];
    }

    public function cuti(): HasMany
    {
        return $this->hasMany(Cuti::class);
    }
}
