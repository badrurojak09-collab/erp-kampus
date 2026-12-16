<?php

namespace App\Models;

use App\Models\Concerns\PunyaPencarian;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Surat extends Model
{
    use HasFactory;
    use PunyaPencarian;
    use SoftDeletes;

    public const JENIS = [
        'masuk' => 'Surat Masuk',
        'keluar' => 'Surat Keluar',
    ];

    public const SIFAT = [
        'biasa' => 'Biasa',
        'penting' => 'Penting',
        'rahasia' => 'Rahasia',
    ];

    public const STATUS = [
        'baru' => 'Baru',
        'diproses' => 'Diproses',
        'selesai' => 'Selesai',
    ];

    public const KODE_SURAT = [
        'UND' => 'Undangan',
        'SK' => 'Surat Keputusan',
        'SRT' => 'Surat Tugas',
        'KET' => 'Surat Keterangan',
        'PMH' => 'Permohonan',
    ];

    public const PENGAJUAN_STATUS = [
        'menunggu' => 'Menunggu Verifikasi',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
        'dibatalkan' => 'Dibatalkan',
    ];

    public const JENIS_SURAT_MAHASISWA = [
        'aktif_kuliah' => 'Surat Keterangan Aktif Kuliah',
        'lulus' => 'Surat Keterangan Lulus',
    ];

    protected $table = 'surat';

    protected $fillable = [
        'jenis',
        'kode_surat',
        'nomor_urut',
        'nomor_surat',
        'tahun',
        'tanggal',
        'pengirim',
        'tujuan',
        'perihal',
        'sifat',
        'lampiran',
        'file_scan',
        'status',
        'user_id',
        'sumber',
        'mahasiswa_id',
        'jenis_surat',
        'pengajuan_status',
        'catatan_verifikasi',
        'diverifikasi_oleh_id',
        'diverifikasi_at',
        'token_verifikasi',
        'versi',
        'diterbitkan_at',
        'dokumen_pendukung',
        'penyimpanan',
        'file_scan_penyimpanan',
        'file_scan_drive_id',
        'file_scan_drive_url',
        'dokumen_pendukung_penyimpanan',
        'dokumen_pendukung_drive_id',
        'dokumen_pendukung_drive_url',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'tahun' => 'integer',
            'nomor_urut' => 'integer',
            'diverifikasi_at' => 'datetime',
            'diterbitkan_at' => 'datetime',
            'versi' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function diverifikasiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh_id');
    }

    public function revisi(): HasMany
    {
        return $this->hasMany(SuratRevisi::class)->orderByDesc('versi');
    }

    public function auditLog(): HasMany
    {
        return $this->hasMany(SuratAuditLog::class)->orderByDesc('id');
    }

    public function adalahPengajuanMahasiswa(): bool
    {
        return $this->sumber === 'mahasiswa';
    }

    public function sudahTerbit(): bool
    {
        return $this->diterbitkan_at !== null
            || $this->pengajuan_status === 'disetujui'
            || ($this->jenis === 'keluar' && $this->sumber === 'admin' && ! empty($this->nomor_surat));
    }

    public function statusVerifikasi(): string
    {
        if ($this->trashed() || in_array($this->pengajuan_status, ['ditolak', 'dibatalkan'], true)) {
            return 'tidak_berlaku';
        }

        return $this->sudahTerbit() ? 'valid' : 'tidak_berlaku';
    }

    public function getLabelPengajuanStatusAttribute(): string
    {
        return self::PENGAJUAN_STATUS[$this->pengajuan_status] ?? ($this->pengajuan_status ?? '-');
    }

    public function getLabelJenisSuratAttribute(): string
    {
        return self::JENIS_SURAT_MAHASISWA[$this->jenis_surat] ?? ($this->jenis_surat ?? '-');
    }

    public function getLabelJenisAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }

    public function getLabelSifatAttribute(): string
    {
        return self::SIFAT[$this->sifat] ?? $this->sifat;
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function catatAudit(string $aksi, ?User $pengguna = null, ?string $keterangan = null, array $data = []): SuratAuditLog
    {
        return $this->auditLog()->create([
            'user_id' => $pengguna?->id,
            'aksi' => $aksi,
            'keterangan' => $keterangan,
            'data' => $data ?: null,
        ]);
    }
}
