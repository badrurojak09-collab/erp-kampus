<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TahunAkademik extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const SEMESTER = ['ganjil', 'genap'];

    public const LABEL_SEMESTER = ['ganjil' => 'Ganjil', 'genap' => 'Genap'];

    protected $table = 'tahun_akademik';

    protected $fillable = ['feeder_id', 'tahun', 'semester', 'is_aktif', 'tanggal_mulai', 'tanggal_selesai', 'jumlah_pertemuan'];

    protected function casts(): array
    {
        return [
            'is_aktif' => 'boolean',
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'jumlah_pertemuan' => 'integer',
        ];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_aktif', true);
    }

    public function getLabelAttribute(): string
    {
        return $this->tahun.' - Semester '.(self::LABEL_SEMESTER[$this->semester] ?? $this->semester);
    }
}
