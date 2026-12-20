<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Skripsi extends Model
{
    public const STATUS = [
        'diajukan' => 'Diajukan',
        'disetujui_judul' => 'Judul Disetujui',
        'bimbingan' => 'Bimbingan',
        'siap_sidang' => 'Siap Sidang',
        'sidang' => 'Sidang',
        'revisi' => 'Revisi',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak',
    ];

    protected $table = 'skripsi';

    protected $fillable = [
        'mahasiswa_id', 'tahun_akademik_id', 'judul', 'judul_en', 'bidang',
        'dosen_pembimbing1_id', 'dosen_pembimbing2_id',
        'dosen_penguji1_id', 'dosen_penguji2_id', 'dosen_penguji3_id',
        'status', 'tanggal_pengajuan', 'tanggal_acc_judul',
        'tanggal_sidang', 'jam_sidang', 'ruang_sidang',
        'nilai_akhir', 'nilai_huruf', 'catatan',
        'file_revisi_final', 'revisi_final_at', 'token_verifikasi', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pengajuan' => 'date',
            'tanggal_acc_judul' => 'date',
            'tanggal_sidang' => 'date',
            'nilai_akhir' => 'decimal:2',
            'revisi_final_at' => 'datetime',
        ];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function tahunAkademik(): BelongsTo
    {
        return $this->belongsTo(TahunAkademik::class);
    }

    public function pembimbing1(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_pembimbing1_id');
    }

    public function pembimbing2(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_pembimbing2_id');
    }

    public function penguji1(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_penguji1_id');
    }

    public function penguji2(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_penguji2_id');
    }

    public function penguji3(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_penguji3_id');
    }

    public function bimbingan(): HasMany
    {
        return $this->hasMany(SkripsiBimbingan::class)->orderByDesc('tanggal')->orderByDesc('id');
    }

    public function persyaratan(): HasMany
    {
        return $this->hasMany(SkripsiPersyaratan::class)->orderBy('id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return array<int, int>
     */
    public function idDosenTerlibat(): array
    {
        return array_values(array_filter([
            $this->dosen_pembimbing1_id,
            $this->dosen_pembimbing2_id,
            $this->dosen_penguji1_id,
            $this->dosen_penguji2_id,
            $this->dosen_penguji3_id,
        ]));
    }

    public function melibatkanDosen(int $dosenId): bool
    {
        return in_array($dosenId, $this->idDosenTerlibat(), true);
    }

    public function sudahDijadwalkan(): bool
    {
        return $this->tanggal_sidang !== null;
    }

    public function labelStatus(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function getLabelStatusAttribute(): string
    {
        return $this->labelStatus();
    }

    public function tanggalSidangTeks(): string
    {
        if (! $this->tanggal_sidang) {
            return '-';
        }

        $teks = $this->tanggal_sidang->locale('id')->translatedFormat('d F Y');

        if ($this->jam_sidang) {
            $teks .= ' '.$this->jam_sidang;
        }

        return $teks;
    }
}
