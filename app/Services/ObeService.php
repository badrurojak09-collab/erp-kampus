<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\KomponenNilaiCpmk;
use App\Models\KrsItem;
use App\Models\Mahasiswa;
use App\Models\Nilai;
use App\Models\ObeCapaianCpmk;
use App\Models\ObeCpl;
use App\Models\ObeCpmk;
use App\Models\PengaturanSistem;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use Illuminate\Support\Collection;

class ObeService
{
    public function pengaturan(): PengaturanSistem
    {
        return PengaturanSistem::aktif();
    }

    public function ambang(): int
    {
        return (int) ($this->pengaturan()->obe_ambang_ketercapaian ?? 60);
    }

    public function skala(float $nilai): string
    {
        $p = $this->pengaturan();
        $a = (int) ($p->obe_nilai_a_min ?? 85);
        $b = (int) ($p->obe_nilai_b_min ?? 75);
        $c = (int) ($p->obe_nilai_c_min ?? 60);
        $d = (int) ($p->obe_nilai_d_min ?? 50);
        if ($nilai >= $a) {
            return 'A';
        }
        if ($nilai >= $b) {
            return 'B';
        }
        if ($nilai >= $c) {
            return 'C';
        }
        if ($nilai >= $d) {
            return 'D';
        }

        return 'E';
    }

    public function hitungKelas(Kelas $kelas): void
    {
        $kelas->load(['mataKuliah', 'komponenNilai']);
        $cpmkList = ObeCpmk::where('mata_kuliah_id', $kelas->mata_kuliah_id)->get();
        $mahasiswaIds = Nilai::whereIn('komponen_nilai_id', $kelas->komponenNilai->pluck('id'))
            ->pluck('mahasiswa_id')->unique()->values();
        $krsMahasiswa = KrsItem::where('kelas_id', $kelas->id)
            ->whereHas('krs', fn ($q) => $q->where('status', 'disetujui'))
            ->with('krs')->get()->pluck('krs.mahasiswa_id')->filter()->unique();
        $mahasiswaIds = $mahasiswaIds->merge($krsMahasiswa)->unique()->values();
        foreach ($mahasiswaIds as $mahasiswaId) {
            foreach ($cpmkList as $cpmk) {
                $nilai = $this->hitungNilaiCpmk($kelas, (int) $mahasiswaId, $cpmk);
                if ($nilai === null) {
                    continue;
                }
                ObeCapaianCpmk::updateOrCreate(
                    ['kelas_id' => $kelas->id, 'mahasiswa_id' => $mahasiswaId, 'cpmk_id' => $cpmk->id],
                    ['nilai' => $nilai, 'skala' => $this->skala($nilai)],
                );
            }
        }
    }

    protected function hitungNilaiCpmk(Kelas $kelas, int $mahasiswaId, ObeCpmk $cpmk): ?float
    {
        $totalBobot = 0.0;
        $tertimbang = 0.0;
        foreach ($kelas->komponenNilai as $komponen) {
            $nilaiRow = Nilai::where('komponen_nilai_id', $komponen->id)
                ->where('mahasiswa_id', $mahasiswaId)->first();
            $nilai = $nilaiRow?->nilai;
            if ($nilai === null) {
                continue;
            }
            $mappings = KomponenNilaiCpmk::where('komponen_nilai_id', $komponen->id)
                ->where('cpmk_id', $cpmk->id)->get();
            foreach ($mappings as $map) {
                $bobotKomponen = (float) ($komponen->bobot ?? 0);
                $bobotMap = (float) ($map->bobot ?? 100);
                $bobot = $bobotKomponen * $bobotMap / 100.0;
                $totalBobot += $bobot;
                $tertimbang += ((float) $nilai) * $bobot;
            }
        }
        if ($totalBobot <= 0) {
            return null;
        }

        return round($tertimbang / $totalBobot, 2);
    }

    public function dataKelas(Kelas $kelas): array
    {
        $this->hitungKelas($kelas);
        $cpmkList = ObeCpmk::where('mata_kuliah_id', $kelas->mata_kuliah_id)->orderBy('urutan')->get();
        $capaian = ObeCapaianCpmk::where('kelas_id', $kelas->id)->get()->groupBy('mahasiswa_id');
        $mahasiswaIds = $capaian->keys();
        // include KRS mahasiswa even if no nilai
        $krsMhs = KrsItem::where('kelas_id', $kelas->id)
            ->whereHas('krs', fn ($q) => $q->where('status', 'disetujui'))
            ->with('krs.mahasiswa')->get()->pluck('krs.mahasiswa')->filter()->unique('id');
        $mahasiswaList = $krsMhs->isNotEmpty() ? $krsMhs : Mahasiswa::whereIn('id', $mahasiswaIds)->get();
        $matriks = [];
        foreach ($mahasiswaList as $mhs) {
            $baris = ['mahasiswa' => $mhs, 'nilai' => []];
            foreach ($cpmkList as $cpmk) {
                $item = $capaian->get($mhs->id)?->firstWhere('cpmk_id', $cpmk->id);
                $baris['nilai'][$cpmk->id] = $item;
            }
            $matriks[] = $baris;
        }
        $statistik = [];
        foreach ($cpmkList as $cpmk) {
            $nilaiList = collect($matriks)->map(fn ($b) => $b['nilai'][$cpmk->id]?->nilai)->filter();
            $lulus = $nilaiList->filter(fn ($n) => (float) $n >= $this->ambang())->count();
            $statistik[$cpmk->id] = [
                'rata' => $nilaiList->isNotEmpty() ? round($nilaiList->avg(), 2) : null,
                'persen_lulus' => $nilaiList->isNotEmpty() ? round($lulus / $nilaiList->count() * 100, 1) : null,
            ];
        }

        return ['cpmkList' => $cpmkList, 'matriks' => $matriks, 'statistik' => $statistik];
    }

    public function capaianCplMahasiswa(Mahasiswa $mahasiswa): Collection
    {
        // aggregate per CPL across all capaian of student
        $capaian = ObeCapaianCpmk::where('mahasiswa_id', $mahasiswa->id)->with('cpmk.cpl')->get();
        $hasil = collect();
        foreach (ObeCpl::where('prodi_id', $mahasiswa->prodi_id)->get() as $cpl) {
            $cpmks = $cpl->cpmk;
            if ($cpmks->isEmpty()) {
                $hasil->push(['cpl' => $cpl, 'nilai' => null]);

                continue;
            }
            $totalBobot = 0.0;
            $tertimbang = 0.0;
            foreach ($cpmks as $cpmk) {
                $item = $capaian->firstWhere('cpmk_id', $cpmk->id);
                if (! $item) {
                    continue;
                }
                $bobot = (float) ($cpmk->pivot->bobot ?? 1);
                $totalBobot += $bobot;
                $tertimbang += (float) $item->nilai * $bobot;
            }
            $nilai = $totalBobot > 0 ? round($tertimbang / $totalBobot, 2) : null;
            $hasil->push(['cpl' => $cpl, 'nilai' => $nilai, 'skala' => $nilai !== null ? $this->skala($nilai) : null]);
        }

        return $hasil;
    }

    public function dataProdi(Prodi $prodi, ?TahunAkademik $tahun): array
    {
        $kelasList = Kelas::whereHas('mataKuliah', fn ($q) => $q->where('prodi_id', $prodi->id))
            ->when($tahun, fn ($q) => $q->where('tahun_akademik_id', $tahun->id))
            ->with('mataKuliah')->get();
        foreach ($kelasList as $kelas) {
            $this->hitungKelas($kelas);
        }
        // CPL aggregation
        $cplList = ObeCpl::where('prodi_id', $prodi->id)->orderBy('urutan')->get();
        $cplNilai = [];
        foreach ($cplList as $cpl) {
            $cpmkIds = $cpl->cpmk->pluck('id');
            $capaian = ObeCapaianCpmk::whereIn('cpmk_id', $cpmkIds)
                ->whereIn('kelas_id', $kelasList->pluck('id'))->get();
            $nilaiList = $capaian->pluck('nilai')->map(fn ($n) => (float) $n);
            $cplNilai[$cpl->id] = $nilaiList->isNotEmpty() ? round($nilaiList->avg(), 2) : null;
        }

        return ['kelasList' => $kelasList, 'cplList' => $cplList, 'cplNilai' => $cplNilai];
    }
}
