<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BatasNilai extends Model
{
    use HasFactory;

    protected $table = 'batas_nilai';

    protected $fillable = ['huruf', 'batas_bawah', 'bobot_ipk'];

    protected function casts(): array
    {
        return [
            'batas_bawah' => 'float',
            'bobot_ipk' => 'float',
        ];
    }

    public function lulus(): bool
    {
        return $this->bobot_ipk > 0;
    }
}
