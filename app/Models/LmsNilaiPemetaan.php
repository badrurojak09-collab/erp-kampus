<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsNilaiPemetaan extends Model
{
    use HasFactory;

    protected $table = 'lms_nilai_pemetaan';

    protected $fillable = [
        'kelas_id',
        'komponen_nilai_id',
        'sumber',
        'tugas_ids',
        'kuis_ids',
        'bobot_tugas',
        'bobot_kuis',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tugas_ids' => 'array',
            'kuis_ids' => 'array',
            'bobot_tugas' => 'integer',
            'bobot_kuis' => 'integer',
        ];
    }

    public const SUMBER = [
        'tugas' => 'Rata-rata Tugas',
        'kuis' => 'Nilai Terbaik Kuis',
        'kehadiran' => 'Persentase Kehadiran',
        'kombinasi' => 'Kombinasi Tugas dan Kuis',
    ];

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function komponenNilai(): BelongsTo
    {
        return $this->belongsTo(KomponenNilai::class);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
