<?php

namespace App\Services;

use App\Models\BlokAkademik;
use App\Models\Mahasiswa;
use App\Models\PengaturanSistem;
use App\Models\TahunAkademik;
use Illuminate\Support\Carbon;

class BlokAkademikService
{
    public const MODE = [
        'tidak' => 'Tidak aktif (pakai kalender proses akademik)',
        'per_mata_kuliah' => 'Per mata kuliah (jadwal KRS mengikuti blok mahasiswa)',
        'blok_penuh' => 'Blok penuh (seluruh KRS mengikuti jadwal blok)',
    ];

    public function mode(): string
    {
        $mode = (string) PengaturanSistem::aktif()->mode_blok;

        return array_key_exists($mode, self::MODE) ? $mode : 'tidak';
    }

    public function modeAktif(): bool
    {
        return $this->mode() !== 'tidak';
    }

    /**
     * Blok milik mahasiswa pada tahun akademik tertentu. Null bila tidak ada,
     * sehingga KRS memakai kalender proses akademik seperti sebelumnya.
     */
    public function blokUntuk(Mahasiswa $mahasiswa, TahunAkademik $tahunAkademik): ?BlokAkademik
    {
        if (! $this->modeAktif()) {
            return null;
        }

        $mahasiswa->loadMissing('blokAkademik');

        $blok = $mahasiswa->blokAkademik;

        if ($blok === null || (int) $blok->tahun_akademik_id !== (int) $tahunAkademik->id) {
            return null;
        }

        return $blok;
    }

    /**
     * Blok yang periodenya berlaku pada tahun akademik ini (paling akhir).
     */
    public function blokBerlaku(TahunAkademik $tahunAkademik): ?BlokAkademik
    {
        if (! $this->modeAktif()) {
            return null;
        }

        $sekarang = Carbon::now();

        return BlokAkademik::query()
            ->where('tahun_akademik_id', $tahunAkademik->id)
            ->where(function ($query) use ($sekarang) {
                $query->whereNull('tanggal_krs_mulai')
                    ->orWhere('tanggal_krs_mulai', '<=', $sekarang);
            })
            ->where(function ($query) use ($sekarang) {
                $query->whereNull('tanggal_krs_selesai')
                    ->orWhere('tanggal_krs_selesai', '>=', $sekarang);
            })
            ->orderBy('urutan')
            ->orderBy('id')
            ->first();
    }

    public function dalamMasaKrs(BlokAkademik $blok, ?Carbon $waktu = null): bool
    {
        $waktu ??= Carbon::now();

        if ($blok->tanggal_krs_mulai !== null && $waktu->lt($blok->tanggal_krs_mulai)) {
            return false;
        }

        if ($blok->tanggal_krs_selesai !== null && $waktu->gt($blok->tanggal_krs_selesai)) {
            return false;
        }

        return true;
    }

    public function teksMasaKrs(BlokAkademik $blok): string
    {
        $kalender = app(KalenderProsesService::class);

        return 'Blok '.$blok->nama.': '.$kalender->teksRentang(
            $blok->tanggal_krs_mulai,
            $blok->tanggal_krs_selesai,
            'Masa KRS blok belum diatur.',
        );
    }
}
