<?php

namespace App\Models;

use App\Models\Concerns\PunyaPencarian;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PendaftaranPmb extends Model
{
    use HasFactory;
    use PunyaPencarian;

    protected $table = 'pendaftaran_pmb';

    public const STATUS = [
        'baru' => 'Baru',
        'terverifikasi' => 'Terverifikasi',
        'lulus' => 'Lulus',
        'cadangan' => 'Cadangan',
        'tidak_lulus' => 'Tidak Lulus',
        'daftar_ulang' => 'Daftar Ulang',
        'gugur' => 'Gugur',
    ];

    public const STATUS_PEMBAYARAN = [
        'belum' => 'Belum Lunas',
        'lunas' => 'Lunas',
    ];

    public const JENIS_KELAMIN = [
        'L' => 'Laki-laki',
        'P' => 'Perempuan',
    ];

    protected $fillable = [
        'nomor_pendaftaran',
        'nomor_urut',
        'gelombang_id',
        'jalur_id',
        'prodi_pilihan_1_id',
        'prodi_pilihan_2_id',
        'nama',
        'nik',
        'nisn',
        'jenis_kelamin',
        'tanggal_lahir',
        'asal_sekolah',
        'jurusan_sekolah',
        'kota',
        'nama_orang_tua',
        'kontak_orang_tua',
        'alamat',
        'email',
        'telepon',
        'berkas_ijazah',
        'berkas_rapor',
        'berkas_foto',
        'berkas_ijazah_drive_id',
        'berkas_ijazah_penyimpanan',
        'berkas_rapor_drive_id',
        'berkas_rapor_penyimpanan',
        'berkas_foto_drive_id',
        'berkas_foto_penyimpanan',
        'status',
        'kode_daftar_ulang',
        'skor_rapor',
        'skor_tes',
        'skor_akhir',
        'peringkat',
        'tanggal_daftar_ulang',
        'biaya_daftar_ulang',
        'status_pembayaran',
        'nim',
        'mahasiswa_id',
        'diverifikasi_oleh_id',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'skor_rapor' => 'decimal:2',
            'skor_tes' => 'decimal:2',
            'skor_akhir' => 'decimal:2',
            'peringkat' => 'integer',
            'tanggal_daftar_ulang' => 'date',
            'biaya_daftar_ulang' => 'decimal:2',
            'nomor_urut' => 'integer',
        ];
    }

    public function gelombang(): BelongsTo
    {
        return $this->belongsTo(GelombangPmb::class, 'gelombang_id');
    }

    public function jalur(): BelongsTo
    {
        return $this->belongsTo(JalurPmb::class, 'jalur_id');
    }

    public function prodiPilihan1(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_pilihan_1_id');
    }

    public function prodiPilihan2(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_pilihan_2_id');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function diverifikasiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh_id');
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function getLabelStatusPembayaranAttribute(): string
    {
        return self::STATUS_PEMBAYARAN[$this->status_pembayaran] ?? $this->status_pembayaran;
    }

    public function getLabelJenisKelaminAttribute(): string
    {
        return self::JENIS_KELAMIN[$this->jenis_kelamin] ?? $this->jenis_kelamin;
    }

    /**
     * Calon lulus yang memiliki kode unik daftar ulang.
     */
    public function punyaKodeDaftarUlang(): bool
    {
        return filled($this->kode_daftar_ulang);
    }

    /**
     * Calon lulus yang belum mengonfirmasi daftar ulang dan periode masih buka.
     */
    public function bisaKonfirmasiDaftarUlang(): bool
    {
        return $this->status === 'lulus'
            && $this->tanggal_daftar_ulang === null
            && PengaturanPmb::aktif()->dalamPeriodeDaftarUlang();
    }

    public function getBerkasAttribute(): array
    {
        return [
            'Ijazah' => $this->berkas_ijazah,
            'Rapor' => $this->berkas_rapor,
            'Foto' => $this->berkas_foto,
        ];
    }
}
