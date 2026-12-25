<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MahasiswaPindahan extends Model
{
    public const STATUS = [
        'draft' => 'Draft',
        'menunggu' => 'Menunggu Verifikasi',
        'diverifikasi' => 'Diverifikasi',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
    ];

    public const JENIS_KELAMIN = [
        'L' => 'Laki-laki',
        'P' => 'Perempuan',
    ];

    public const STATUS_FINAL = ['disetujui'];

    protected $table = 'mahasiswa_pindahan';

    protected $attributes = [
        'status' => 'draft',
    ];

    protected $fillable = [
        'nama',
        'nik',
        'nisn',
        'jenis_kelamin',
        'tanggal_lahir',
        'no_hp',
        'email',
        'alamat',
        'perguruan_tinggi_asal',
        'prodi_asal',
        'jenjang_asal',
        'nim_asal',
        'semester_asal',
        'ipk_asal',
        'akreditasi_prodi_asal',
        'prodi_id',
        'angkatan',
        'tahun_akademik_id',
        'alasan_pindah',
        'transkrip',
        'surat_pindah',
        'akreditasi',
        'transkrip_drive_id',
        'transkrip_penyimpanan',
        'surat_pindah_drive_id',
        'surat_pindah_penyimpanan',
        'akreditasi_drive_id',
        'akreditasi_penyimpanan',
        'status',
        'total_sks_diakui',
        'diajukan_at',
        'catatan_verifikasi',
        'alasan_penolakan',
        'nomor_sk',
        'tanggal_sk',
        'diajukan_oleh',
        'diverifikasi_oleh',
        'diproses_oleh',
        'mahasiswa_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'tanggal_sk' => 'date',
            'diajukan_at' => 'datetime',
            'semester_asal' => 'integer',
            'ipk_asal' => 'decimal:2',
            'angkatan' => 'integer',
            'total_sks_diakui' => 'integer',
        ];
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public function tahunAkademik(): BelongsTo
    {
        return $this->belongsTo(TahunAkademik::class);
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function pemroses(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function konversi(): HasMany
    {
        return $this->hasMany(PindahanKonversi::class, 'mahasiswa_pindahan_id');
    }

    public function bisaDikelolaKonversi(): bool
    {
        return in_array($this->status, ['draft', 'menunggu', 'diverifikasi'], true);
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? (string) $this->status;
    }

    public function bisaDiedit(): bool
    {
        return in_array($this->status, ['draft', 'ditolak'], true);
    }

    public function bisaDiajukan(): bool
    {
        return in_array($this->status, ['draft', 'ditolak'], true);
    }

    public function bisaDiverifikasi(): bool
    {
        return $this->status === 'menunggu';
    }

    public function bisaDisetujui(): bool
    {
        return in_array($this->status, ['menunggu', 'diverifikasi'], true);
    }

    public function bisaDitolak(): bool
    {
        return $this->bisaDisetujui();
    }

    public function bisaDihapus(): bool
    {
        return $this->status === 'draft';
    }
}
