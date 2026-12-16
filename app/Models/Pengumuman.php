<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pengumuman extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const TARGET = [
        'semua' => 'Seluruh Institusi',
        'peran' => 'Peran Tertentu',
        'fakultas' => 'Fakultas Tertentu',
        'prodi' => 'Program Studi Tertentu',
        'kelas' => 'Kelas Tertentu',
    ];

    public const STATUS = [
        'draf' => 'Draf',
        'terbit' => 'Terbit',
    ];

    protected $table = 'pengumuman';

    protected $fillable = [
        'judul',
        'isi',
        'target',
        'target_peran',
        'target_prodi_id',
        'tanggal_mulai',
        'tanggal_berakhir',
        'status',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_berakhir' => 'date',
        ];
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'target_prodi_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function targets(): HasMany
    {
        return $this->hasMany(PengumumanTarget::class);
    }

    public function fakultasTujuan(): BelongsToMany
    {
        return $this->belongsToMany(Fakultas::class, 'pengumuman_target', 'pengumuman_id', 'target_id')
            ->wherePivot('jenis', 'fakultas');
    }

    public function prodiTujuan(): BelongsToMany
    {
        return $this->belongsToMany(Prodi::class, 'pengumuman_target', 'pengumuman_id', 'target_id')
            ->wherePivot('jenis', 'prodi');
    }

    public function kelasTujuan(): BelongsToMany
    {
        return $this->belongsToMany(Kelas::class, 'pengumuman_target', 'pengumuman_id', 'target_id')
            ->wherePivot('jenis', 'kelas');
    }

    public function scopeAktif(Builder $query, ?CarbonInterface $tanggal = null): Builder
    {
        $tanggal ??= now();

        return $query->where('status', 'terbit')
            ->whereDate('tanggal_mulai', '<=', $tanggal->toDateString())
            ->whereDate('tanggal_berakhir', '>=', $tanggal->toDateString());
    }

    /**
     * Pengumuman aktif yang ditujukan ke publik/instansi (tampil di landing).
     */
    public function scopePublik(Builder $query): Builder
    {
        return $query->aktif()->where('target', 'semua');
    }

    /**
     * Pengumuman aktif yang targetnya cocok untuk pengguna.
     */
    public function scopeUntukPengguna(Builder $query, User $pengguna): Builder
    {
        $prodiId = $pengguna->prodiEfektifId();
        $fakultasId = $prodiId !== null
            ? Prodi::whereKey($prodiId)->value('fakultas_id')
            : null;
        $kelasIds = $this->kelasPenggunaIds($pengguna);

        return $query->aktif()->where(function (Builder $sub) use ($pengguna, $prodiId, $fakultasId, $kelasIds) {
            $sub->where('target', 'semua')
                ->orWhere(fn (Builder $peran) => $peran
                    ->where('target', 'peran')
                    ->whereIn('target_peran', $pengguna->getRoleNames()->all()))
                ->orWhere(function (Builder $prodi) use ($prodiId) {
                    if ($prodiId === null) {
                        $prodi->whereRaw('1 = 0');

                        return;
                    }

                    $prodi->where('target', 'prodi')->where('target_prodi_id', $prodiId);
                })
                ->orWhereHas('prodiTujuan', function (Builder $prodi) use ($prodiId) {
                    if ($prodiId === null) {
                        $prodi->whereRaw('1 = 0');

                        return;
                    }

                    $prodi->where('prodi.id', $prodiId);
                })
                ->orWhereHas('fakultasTujuan', function (Builder $fakultas) use ($fakultasId) {
                    if ($fakultasId === null) {
                        $fakultas->whereRaw('1 = 0');

                        return;
                    }

                    $fakultas->where('fakultas.id', $fakultasId);
                })
                ->orWhereHas('kelasTujuan', function (Builder $kelas) use ($kelasIds) {
                    if ($kelasIds === []) {
                        $kelas->whereRaw('1 = 0');

                        return;
                    }

                    $kelas->whereIn('kelas.id', $kelasIds);
                });
        });
    }

    /**
     * Daftar id kelas yang diikuti mahasiswa atau diampu dosen.
     *
     * @return array<int, int>
     */
    private function kelasPenggunaIds(User $pengguna): array
    {
        if ($pengguna->isMahasiswa() && $pengguna->mahasiswa) {
            return KrsItem::query()
                ->whereHas('krs', fn (Builder $query) => $query
                    ->where('mahasiswa_id', $pengguna->mahasiswa->id)
                    ->whereIn('status', ['diajukan', 'disetujui']))
                ->pluck('kelas_id')
                ->unique()
                ->values()
                ->all();
        }

        if ($pengguna->isDosen() && $pengguna->dosen) {
            return Kelas::where('dosen_id', $pengguna->dosen->id)
                ->pluck('id')
                ->all();
        }

        return [];
    }

    public function getLabelTargetAttribute(): string
    {
        if ($this->target === 'semua') {
            return 'Seluruh Institusi';
        }

        if ($this->target === 'peran') {
            return 'Peran: '.(User::LABEL_PERAN[$this->target_peran] ?? $this->target_peran);
        }

        $bagian = [];

        $fakultas = $this->relationLoaded('fakultasTujuan')
            ? $this->fakultasTujuan
            : $this->fakultasTujuan()->get();

        if ($fakultas->isNotEmpty()) {
            $bagian[] = 'Fakultas: '.$fakultas->pluck('nama')->implode(', ');
        }

        $prodi = $this->relationLoaded('prodiTujuan')
            ? $this->prodiTujuan
            : $this->prodiTujuan()->get();

        if ($prodi->isNotEmpty()) {
            $bagian[] = 'Prodi: '.$prodi->pluck('nama')->implode(', ');
        } elseif ($this->target === 'prodi' && $this->target_prodi_id) {
            $nama = $this->prodi?->nama;
            if ($nama) {
                $bagian[] = 'Prodi: '.$nama;
            }
        }

        $kelas = $this->relationLoaded('kelasTujuan')
            ? $this->kelasTujuan
            : $this->kelasTujuan()->with('mataKuliah')->get();

        if ($kelas->isNotEmpty()) {
            $bagian[] = 'Kelas: '.$kelas->pluck('label_target')->implode(', ');
        }

        return $bagian === [] ? 'Target Khusus' : implode('; ', $bagian);
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }
}
