<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ObeRps extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'obe_rps';

    protected $fillable = ['kelas_id', 'mata_kuliah_id', 'tahun_akademik_id', 'dosen_id', 'judul', 'deskripsi', 'referensi', 'created_by'];

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class);
    }

    public function tahunAkademik(): BelongsTo
    {
        return $this->belongsTo(TahunAkademik::class);
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function pertemuan(): HasMany
    {
        return $this->hasMany(ObeRpsPertemuan::class, 'rps_id')->orderBy('minggu')->orderBy('urutan');
    }
}
