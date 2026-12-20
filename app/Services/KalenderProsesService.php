<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\Mahasiswa;
use App\Models\OverrideProsesAkademik;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Support\Carbon;

class KalenderProsesService
{
    /**
     * Bila kedua batas kosong, masa dianggap belum diatur dan tetap terbuka.
     */
    public function dalamRentang(?Carbon $mulai, ?Carbon $selesai, ?Carbon $waktu = null): bool
    {
        if ($mulai === null && $selesai === null) {
            return true;
        }

        $waktu ??= now();

        if ($mulai !== null && $waktu->lt($mulai)) {
            return false;
        }

        if ($selesai !== null && $waktu->gt($selesai)) {
            return false;
        }

        return true;
    }

    public function dalamMasaKrs(TahunAkademik $tahunAkademik, ?Carbon $waktu = null): bool
    {
        return $this->dalamRentang($tahunAkademik->krs_mulai_at, $tahunAkademik->krs_selesai_at, $waktu);
    }

    public function dalamMasaNilai(TahunAkademik $tahunAkademik, ?Carbon $waktu = null): bool
    {
        return $this->dalamRentang($tahunAkademik->nilai_mulai_at, $tahunAkademik->nilai_selesai_at, $waktu);
    }

    /**
     * Setelah tanggal pengesahan nilai lewat, nilai terkunci otomatis.
     */
    public function nilaiTerkunciOtomatis(TahunAkademik $tahunAkademik, ?Carbon $waktu = null): bool
    {
        if ($tahunAkademik->nilai_sah_at === null) {
            return false;
        }

        $waktu ??= now();

        return $waktu->gte($tahunAkademik->nilai_sah_at->copy()->startOfDay());
    }

    public function teksMasaKrs(TahunAkademik $tahunAkademik): string
    {
        return $this->teksRentang($tahunAkademik->krs_mulai_at, $tahunAkademik->krs_selesai_at, 'Masa KRS belum diatur.');
    }

    public function teksMasaNilai(TahunAkademik $tahunAkademik): string
    {
        return $this->teksRentang($tahunAkademik->nilai_mulai_at, $tahunAkademik->nilai_selesai_at, 'Masa input nilai belum diatur.');
    }

    public function teksRentang(?Carbon $mulai, ?Carbon $selesai, string $kosong = '-'): string
    {
        if ($mulai === null && $selesai === null) {
            return $kosong;
        }

        $awal = $mulai !== null ? $mulai->locale('id')->translatedFormat('d F Y H:i') : 'awal';
        $akhir = $selesai !== null ? $selesai->locale('id')->translatedFormat('d F Y H:i') : 'tanpa batas';

        return $awal.' s.d. '.$akhir;
    }

    public function adaOverrideKrs(Mahasiswa $mahasiswa, TahunAkademik $tahunAkademik): bool
    {
        return OverrideProsesAkademik::query()
            ->where('jenis', 'krs')
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('tahun_akademik_id', $tahunAkademik->id)
            ->exists();
    }

    public function catatOverride(
        User $aktor,
        string $jenis,
        string $alasan,
        ?Mahasiswa $mahasiswa = null,
        ?Kelas $kelas = null,
        ?TahunAkademik $tahunAkademik = null,
    ): OverrideProsesAkademik {
        return OverrideProsesAkademik::create([
            'jenis' => $jenis,
            'user_id' => $aktor->id,
            'mahasiswa_id' => $mahasiswa?->id,
            'kelas_id' => $kelas?->id,
            'tahun_akademik_id' => $tahunAkademik?->id ?? $kelas?->tahun_akademik_id,
            'alasan' => trim($alasan),
        ]);
    }
}
