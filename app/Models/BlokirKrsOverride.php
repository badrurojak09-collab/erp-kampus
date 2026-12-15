<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlokirKrsOverride extends Model
{
    use HasFactory;

    protected $table = 'blokir_krs_override';

    protected $fillable = [
        'mahasiswa_id',
        'alasan',
        'oleh_id',
    ];

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function oleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'oleh_id');
    }
}
