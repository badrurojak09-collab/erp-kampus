<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kelas extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const HARI = [
        'senin' => 'Senin',
        'selasa' => 'Selasa',
        'rabu' => 'Rabu',
        'kamis' => 'Kamis',
        'jumat' => 'Jumat',
        'sabtu' => 'Sabtu',
        'minggu' => 'Minggu',
    ];

    public const STATUS_NILAI = [
        'draft' => 'Draft',
        'diajukan' => 'Menunggu pengesahan',
        'disahkan' => 'Terkunci',
    ];

    public const KOMPONEN_NILAI_BAKU = [
        ['nama' => 'Tugas', 'bobot' => 30],
        ['nama' => 'UTS', 'bobot' => 30],
        ['nama' => 'UAS', 'bobot' => 30],
        ['nama' => 'Praktik', 'bobot' => 10],
    ];

    protected $table = 'kelas';

    protected $fillable = [
        'feeder_id',
        'mata_kuliah_id',
        'tahun_akademik_id',
        'dosen_id',
        'kode_kelas',
        'ruang',
        'hari',
        'jam_mulai',
        'jam_selesai',
        'kapasitas',
        'status_nilai',
        'nilai_diajukan_at',
        'nilai_disahkan_at',
        'nilai_disahkan_oleh_id',
    ];

    protected function casts(): array
    {
        return [
            'kapasitas' => 'integer',
            'nilai_diajukan_at' => 'datetime',
            'nilai_disahkan_at' => 'datetime',
        ];
    }

    public function disahkanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nilai_disahkan_oleh_id');
    }

    public function getLabelStatusNilaiAttribute(): string
    {
        return self::STATUS_NILAI[$this->status_nilai] ?? ($this->status_nilai ?? 'Draft');
    }

    protected static function booted(): void
    {
        static::created(function (Kelas $kelas): void {
            $kelas->pastikanKomponenNilaiBaku();
        });
    }

    /**
     * Buat komponen nilai baku bila belum ada.
     */
    public function pastikanKomponenNilaiBaku(): void
    {
        foreach (self::KOMPONEN_NILAI_BAKU as $komponen) {
            $this->komponenNilai()->firstOrCreate(
                ['nama' => $komponen['nama']],
                ['bobot' => $komponen['bobot']],
            );
        }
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

    public function krsItem(): HasMany
    {
        return $this->hasMany(KrsItem::class);
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class);
    }

    public function materiAjar(): HasMany
    {
        return $this->hasMany(MateriAjar::class);
    }

    public function pengumumanKelas(): HasMany
    {
        return $this->hasMany(PengumumanKelas::class);
    }

    public function tugas(): HasMany
    {
        return $this->hasMany(Tugas::class);
    }

    public function kuis(): HasMany
    {
        return $this->hasMany(Kuis::class);
    }

    public function forumTopik(): HasMany
    {
        return $this->hasMany(ForumTopik::class);
    }

    public function komponenNilai(): HasMany
    {
        return $this->hasMany(KomponenNilai::class);
    }

    public function nilai(): HasManyThrough
    {
        return $this->hasManyThrough(
            Nilai::class,
            KomponenNilai::class,
            'kelas_id',
            'komponen_nilai_id',
        );
    }

    public function scopeUntukPengguna(Builder $query, User $pengguna): Builder
    {
        if ($pengguna->hasRole('super_admin') || $pengguna->hasRole('admin_akademik')) {
            return $query;
        }

        if ($pengguna->hasRole('operator_prodi')) {
            return $query->whereHas('mataKuliah', fn (Builder $q) => $q->where('prodi_id', $pengguna->prodi_id));
        }

        if ($pengguna->hasRole('dosen')) {
            return $query->where('dosen_id', $pengguna->dosen?->id ?? 0);
        }

        return $query->whereRaw('1 = 0');
    }

    public function getLabelTargetAttribute(): string
    {
        $nama = $this->mataKuliah?->nama ?? 'Kelas';

        return $nama.' - '.$this->kode_kelas;
    }

    public function getJadwalAttribute(): string
    {
        $hari = self::HARI[$this->hari] ?? $this->hari;

        return $hari.', '.substr($this->jam_mulai, 0, 5).'–'.substr($this->jam_selesai, 0, 5);
    }

    /**
     * Mahasiswa dengan KRS disetujui pada kelas ini.
     *
     * @return Collection<int, Mahasiswa>
     */
    public function mahasiswaTerdaftar()
    {
        return Mahasiswa::query()
            ->whereHas('krs', fn (Builder $query) => $query
                ->where('status', 'disetujui')
                ->whereHas('items', fn (Builder $item) => $item->where('kelas_id', $this->id)))
            ->orderBy('nama')
            ->get();
    }

    public function jumlahPendaftar(): int
    {
        return $this->krsItem()
            ->whereHas('krs', fn (Builder $q) => $q->whereIn('status', ['diajukan', 'disetujui']))
            ->count();
    }

    public function sisaKuota(): int
    {
        return max(0, $this->kapasitas - $this->jumlahPendaftar());
    }
}
