<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RepositoriKarya extends Model
{
    use HasFactory;

    protected $table = 'repositori_karya';

    protected $fillable = [
        'mahasiswa_id', 'skripsi_id', 'prodi_id', 'tahun_akademik_id', 'jenis_karya',
        'judul', 'abstrak', 'kata_kunci', 'bahasa', 'pembimbing1_id', 'pembimbing2_id',
        'tahun_terbit', 'sumber_file', 'file_penyimpanan', 'file_path', 'file_drive_id',
        'file_nama', 'file_mime', 'file_ukuran', 'link_url', 'link_file_id', 'link_jenis',
        'status', 'catatan_verifikasi', 'diunggah_oleh_id', 'diverifikasi_oleh_id',
        'diverifikasi_at', 'akses', 'embargo_sampai', 'token_verifikasi',
        'jumlah_dilihat', 'jumlah_unduhan',
    ];

    protected function casts(): array
    {
        return [
            'diverifikasi_at' => 'datetime',
            'embargo_sampai' => 'date',
            'jumlah_dilihat' => 'integer',
            'jumlah_unduhan' => 'integer',
            'file_ukuran' => 'integer',
            'tahun_terbit' => 'integer',
        ];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function skripsi(): BelongsTo
    {
        return $this->belongsTo(Skripsi::class);
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public function tahunAkademik(): BelongsTo
    {
        return $this->belongsTo(TahunAkademik::class);
    }

    public function pembimbing1(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'pembimbing1_id');
    }

    public function pembimbing2(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'pembimbing2_id');
    }

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diunggah_oleh_id');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh_id');
    }

    public function punyaBerkas(): bool
    {
        return $this->file_path !== null || $this->file_drive_id !== null;
    }

    public function sedangEmbargo(): bool
    {
        return $this->embargo_sampai !== null && now()->toDateString() < $this->embargo_sampai->toDateString();
    }

    public function bolehLihatPublik(): bool
    {
        return $this->status === 'terbit' && $this->akses === 'publik' && ! $this->sedangEmbargo();
    }
}
