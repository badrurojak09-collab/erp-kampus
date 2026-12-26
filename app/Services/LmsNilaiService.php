<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\ForumBalasan;
use App\Models\ForumTopik;
use App\Models\Kelas;
use App\Models\KomponenNilai;
use App\Models\Kuis;
use App\Models\KuisPercobaan;
use App\Models\LmsBaca;
use App\Models\LmsNilaiPemetaan;
use App\Models\Mahasiswa;
use App\Models\MateriAjar;
use App\Models\Nilai;
use App\Models\PengumpulanTugas;
use App\Models\PresensiSesi;
use App\Models\Tugas;
use App\Models\User;

class LmsNilaiService
{
    public function nilaiTugas(Kelas $kelas, Mahasiswa $mahasiswa, array $tugasIds): array
    {
        $tugasIds = array_values(array_filter($tugasIds));
        if (empty($tugasIds)) {
            return ['nilai' => 0.0, 'ada_tanpa_nilai' => false];
        }

        $tugasList = Tugas::query()->whereIn('id', $tugasIds)->where('kelas_id', $kelas->id)->get();
        if ($tugasList->isEmpty()) {
            return ['nilai' => 0.0, 'ada_tanpa_nilai' => false];
        }

        $pengumpulan = PengumpulanTugas::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->whereIn('tugas_id', $tugasList->pluck('id'))
            ->get()
            ->keyBy('tugas_id');

        $total = 0.0;
        $tanpaNilai = false;

        foreach ($tugasList as $tugas) {
            $p = $pengumpulan->get($tugas->id);
            if ($p && $p->nilai !== null) {
                $total += (float) $p->nilai;
            } else {
                $tanpaNilai = true;
            }
        }

        $rata = $total / $tugasList->count();

        return ['nilai' => round($rata, 2), 'ada_tanpa_nilai' => $tanpaNilai];
    }

    public function nilaiKuis(Kelas $kelas, Mahasiswa $mahasiswa, array $kuisIds): array
    {
        $kuisIds = array_values(array_filter($kuisIds));
        if (empty($kuisIds)) {
            return ['nilai' => 0.0, 'ada_tanpa_nilai' => false];
        }

        $total = 0.0;
        $jumlah = 0;
        $tanpaNilai = false;

        foreach ($kuisIds as $kuisId) {
            $best = KuisPercobaan::query()
                ->where('kuis_id', $kuisId)
                ->where('mahasiswa_id', $mahasiswa->id)
                ->whereNotNull('selesai_at')
                ->max('nilai');

            if ($best === null) {
                $tanpaNilai = true;
                $total += 0.0;
            } else {
                $total += (float) $best;
            }
            $jumlah++;
        }

        $rata = $jumlah > 0 ? $total / $jumlah : 0.0;

        return ['nilai' => round($rata, 2), 'ada_tanpa_nilai' => $tanpaNilai];
    }

    public function nilaiKehadiran(Kelas $kelas, Mahasiswa $mahasiswa): float
    {
        $pertemuanIds = PresensiSesi::query()
            ->where('kelas_id', $kelas->id)
            ->distinct()
            ->pluck('pertemuan');

        if ($pertemuanIds->isEmpty()) {
            return 0.0;
        }

        $hadir = Absensi::query()
            ->where('kelas_id', $kelas->id)
            ->where('mahasiswa_id', $mahasiswa->id)
            ->whereIn('pertemuan', $pertemuanIds)
            ->where('status', 'hadir')
            ->count();

        return round($hadir / $pertemuanIds->count() * 100, 2);
    }

    public function hitungKomponen(Kelas $kelas, Mahasiswa $mahasiswa, LmsNilaiPemetaan $pemetaan): array
    {
        $tanpaNilai = false;

        if ($pemetaan->sumber === 'tugas') {
            $hasil = $this->nilaiTugas($kelas, $mahasiswa, $pemetaan->tugas_ids ?? []);
            $nilai = $hasil['nilai'];
            $tanpaNilai = $hasil['ada_tanpa_nilai'];
        } elseif ($pemetaan->sumber === 'kuis') {
            $hasil = $this->nilaiKuis($kelas, $mahasiswa, $pemetaan->kuis_ids ?? []);
            $nilai = $hasil['nilai'];
            $tanpaNilai = $hasil['ada_tanpa_nilai'];
        } elseif ($pemetaan->sumber === 'kehadiran') {
            $nilai = $this->nilaiKehadiran($kelas, $mahasiswa);
        } else {
            $tugas = $this->nilaiTugas($kelas, $mahasiswa, $pemetaan->tugas_ids ?? []);
            $kuis = $this->nilaiKuis($kelas, $mahasiswa, $pemetaan->kuis_ids ?? []);
            $bobotTugas = (int) ($pemetaan->bobot_tugas ?? 50);
            $bobotKuis = (int) ($pemetaan->bobot_kuis ?? 50);
            $nilai = ($tugas['nilai'] * $bobotTugas + $kuis['nilai'] * $bobotKuis) / 100;
            $tanpaNilai = $tugas['ada_tanpa_nilai'] || $kuis['ada_tanpa_nilai'];
        }

        return ['nilai' => round($nilai, 2), 'tanpa_nilai' => $tanpaNilai];
    }

    public function pratinjau(Kelas $kelas, KomponenNilai $komponen, LmsNilaiPemetaan $pemetaan): array
    {
        $mahasiswa = $kelas->mahasiswaTerdaftar();
        $baris = [];

        foreach ($mahasiswa as $mhs) {
            $lama = Nilai::query()
                ->where('komponen_nilai_id', $komponen->id)
                ->where('mahasiswa_id', $mhs->id)
                ->value('nilai');

            $hasil = $this->hitungKomponen($kelas, $mhs, $pemetaan);

            $baris[] = [
                'mahasiswa' => $mhs,
                'lama' => $lama,
                'baru' => $hasil['nilai'],
                'selisih' => $lama === null ? null : round($hasil['nilai'] - (float) $lama, 2),
                'tanpa_nilai' => $hasil['tanpa_nilai'],
            ];
        }

        return $baris;
    }

    public function rekapAktivitas(Kelas $kelas): array
    {
        $mahasiswa = $kelas->mahasiswaTerdaftar();
        $materiIds = MateriAjar::query()->where('kelas_id', $kelas->id)->pluck('id');
        $tugasList = Tugas::query()->where('kelas_id', $kelas->id)->get();
        $kuisList = Kuis::query()->where('kelas_id', $kelas->id)->get();
        $topikIds = ForumTopik::query()->where('kelas_id', $kelas->id)->pluck('id');
        $pertemuanSesi = PresensiSesi::query()->where('kelas_id', $kelas->id)->distinct()->pluck('pertemuan');

        $baris = [];

        foreach ($mahasiswa as $mhs) {
            $user = User::query()->where('mahasiswa_id', $mhs->id)->first();

            $materiDibaca = 0;
            if ($user) {
                $materiDibaca = LmsBaca::query()
                    ->where('user_id', $user->id)
                    ->where('jenis', 'materi')
                    ->whereIn('item_id', $materiIds)
                    ->count();
            }

            $tugasDikumpulkan = PengumpulanTugas::query()
                ->where('mahasiswa_id', $mhs->id)
                ->whereIn('tugas_id', $tugasList->pluck('id'))
                ->count();

            $nilaiTugas = $this->nilaiTugas($kelas, $mhs, $tugasList->pluck('id')->all())['nilai'];

            $kuisDikerjakan = 0;
            $kuisTerbaik = 0.0;
            foreach ($kuisList as $kuis) {
                $best = KuisPercobaan::query()
                    ->where('kuis_id', $kuis->id)
                    ->where('mahasiswa_id', $mhs->id)
                    ->whereNotNull('selesai_at')
                    ->max('nilai');
                if ($best !== null) {
                    $kuisDikerjakan++;
                    if ((float) $best > $kuisTerbaik) {
                        $kuisTerbaik = (float) $best;
                    }
                }
            }

            $balasanForum = 0;
            if ($topikIds->isNotEmpty() && $user) {
                $balasanForum = ForumBalasan::query()
                    ->whereIn('topik_id', $topikIds)
                    ->where('user_id', $user->id)
                    ->count();
            }

            $hadir = 0;
            if ($pertemuanSesi->isNotEmpty()) {
                $hadir = Absensi::query()
                    ->where('kelas_id', $kelas->id)
                    ->where('mahasiswa_id', $mhs->id)
                    ->whereIn('pertemuan', $pertemuanSesi)
                    ->where('status', 'hadir')
                    ->count();
            }
            $persentaseHadir = $pertemuanSesi->isNotEmpty()
                ? round($hadir / $pertemuanSesi->count() * 100, 2)
                : 0.0;

            $baris[] = [
                'mahasiswa' => $mhs,
                'materi_dibaca' => $materiDibaca,
                'total_materi' => $materiIds->count(),
                'tugas_dikumpulkan' => $tugasDikumpulkan,
                'total_tugas' => $tugasList->count(),
                'rata_tugas' => $nilaiTugas,
                'kuis_dikerjakan' => $kuisDikerjakan,
                'total_kuis' => $kuisList->count(),
                'kuis_terbaik' => $kuisTerbaik,
                'balasan_forum' => $balasanForum,
                'kehadiran' => $persentaseHadir,
            ];
        }

        return $baris;
    }

    public function nilaiLmsMahasiswa(Kelas $kelas, Mahasiswa $mahasiswa): array
    {
        $tugasList = Tugas::query()->where('kelas_id', $kelas->id)->get();
        $kuisList = Kuis::query()->where('kelas_id', $kelas->id)->get();

        return [
            'rata_tugas' => $this->nilaiTugas($kelas, $mahasiswa, $tugasList->pluck('id')->all())['nilai'],
            'kuis_terbaik' => $kuisList->isEmpty() ? 0.0 : $this->nilaiKuis($kelas, $mahasiswa, $kuisList->pluck('id')->all())['nilai'],
            'kehadiran' => $this->nilaiKehadiran($kelas, $mahasiswa),
        ];
    }
}
