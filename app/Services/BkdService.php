<?php

namespace App\Services;

use App\Models\BkdKegiatan;
use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class BkdService
{
    public function __construct(private readonly LaporanPengajarService $laporan) {}

    /**
     * Susun lembar BKD satu dosen untuk satu semester.
     *
     * @return array<string, mixed>
     */
    public function lembar(Dosen $dosen, ?int $tahunAkademikId): array
    {
        $dosen->loadMissing([
            'prodi',
            'pegawai.unitKerja',
            'pegawai.jabatan',
            'pegawai.riwayatJabatan.jabatan',
            'pegawai.riwayatJabatan.unitKerja',
        ]);

        $pengajaran = $this->laporan->laporanUntukDosen($dosen, $tahunAkademikId, 'pengajaran');
        $bimbingan = $this->laporan->laporanUntukDosen($dosen, $tahunAkademikId, 'bimbingan');
        $penguji = $this->laporan->laporanUntukDosen($dosen, $tahunAkademikId, 'penguji');
        $tugas = $this->laporan->laporanUntukDosen($dosen, $tahunAkademikId, 'tugas');

        $kegiatan = BkdKegiatan::query()
            ->where('dosen_id', $dosen->id)
            ->tahunAkademik($tahunAkademikId)
            ->with('tahunAkademik')
            ->orderBy('jenis')
            ->orderByDesc('id')
            ->get();

        $kegiatanPerJenis = collect(BkdKegiatan::JENIS)
            ->mapWithKeys(fn (string $label, string $jenis) => [$jenis => $kegiatan->where('jenis', $jenis)->values()]);

        $sksPengajaran = (float) ($pengajaran['ringkasan']['total_sks'] ?? 0);
        $sksJenis = [];
        foreach (array_keys(BkdKegiatan::JENIS) as $jenis) {
            $sksJenis[$jenis] = round((float) $kegiatan->where('jenis', $jenis)->sum('jumlah_sks'), 2);
        }

        $ringkasan = [
            'sks_pengajaran' => round($sksPengajaran, 2),
            'sks_penelitian' => $sksJenis['penelitian'],
            'sks_pengabdian' => $sksJenis['pengabdian'],
            'sks_penunjang' => $sksJenis['penunjang'],
            'total_sks' => round($sksPengajaran + array_sum($sksJenis), 2),
            'per_jenis' => array_merge(['pengajaran' => round($sksPengajaran, 2)], $sksJenis),
            'jumlah_kegiatan' => $kegiatan->count(),
            'bimbingan_aktif' => (int) ($bimbingan['ringkasan']['total_aktif'] ?? 0),
            'bimbingan_selesai' => (int) ($bimbingan['ringkasan']['total_selesai'] ?? 0),
            'sesi_bimbingan' => (int) ($bimbingan['ringkasan']['sesi_disetujui'] ?? 0),
            'sidang_penguji' => (int) ($penguji['ringkasan']['total_sidang'] ?? 0),
            'tugas_struktural_aktif' => (int) ($tugas['ringkasan']['jumlah_struktural_aktif'] ?? 0),
        ];

        $tahunAkademik = $tahunAkademikId !== null ? TahunAkademik::find($tahunAkademikId) : null;

        return [
            'dosen' => $dosen,
            'tahun_akademik' => $tahunAkademik,
            'pengajaran' => [
                'baris' => $pengajaran['baris'],
                'ringkasan' => $pengajaran['ringkasan'],
            ],
            'bimbingan' => [
                'baris' => $bimbingan['baris'],
                'ringkasan' => $bimbingan['ringkasan'],
            ],
            'penguji' => [
                'baris' => $penguji['baris'],
                'ringkasan' => $penguji['ringkasan'],
            ],
            'tugas' => [
                'baris' => $tugas['baris'],
                'ringkasan' => $tugas['ringkasan'],
            ],
            'kegiatan' => $kegiatan,
            'kegiatan_per_jenis' => $kegiatanPerJenis,
            'ringkasan' => $ringkasan,
            'unit_kerja' => $dosen->pegawai?->unitKerja?->nama ?? '-',
            'jabatan_struktural_aktif' => $tugas['ringkasan']['struktural_aktif'] ?? '-',
        ];
    }

    /**
     * Rekap total SKS BKD seluruh dosen sesuai filter.
     *
     * @param  array{prodi_id:int|null, tahun_akademik_id:int|null, dosen_id:int|null}  $filter
     * @return array{baris:Collection<int, array<string, mixed>>, ringkasan:array<string, int|float>}
     */
    public function rekap(array $filter): array
    {
        $daftarDosen = Dosen::query()
            ->with('prodi')
            ->when($filter['prodi_id'] !== null, fn ($query) => $query->where('prodi_id', $filter['prodi_id']))
            ->when($filter['dosen_id'] !== null, fn ($query) => $query->where('id', $filter['dosen_id']))
            ->orderBy('nama')
            ->get();

        $dosenIds = $daftarDosen->pluck('id');

        $sksPengajaran = $dosenIds->isEmpty()
            ? collect()
            : Kelas::query()
                ->with('mataKuliah')
                ->whereIn('dosen_id', $dosenIds)
                ->when($filter['tahun_akademik_id'] !== null, fn ($query) => $query->where('tahun_akademik_id', $filter['tahun_akademik_id']))
                ->get()
                ->groupBy('dosen_id')
                ->map(fn (Collection $kelas) => (int) $kelas->sum(fn (Kelas $item) => (int) ($item->mataKuliah?->sks ?? 0)));

        $kegiatan = $dosenIds->isEmpty()
            ? collect()
            : BkdKegiatan::query()
                ->whereIn('dosen_id', $dosenIds)
                ->tahunAkademik($filter['tahun_akademik_id'])
                ->get();

        $sksJenis = [];
        foreach ($kegiatan as $item) {
            $sksJenis[$item->dosen_id][$item->jenis] = ($sksJenis[$item->dosen_id][$item->jenis] ?? 0) + (float) $item->jumlah_sks;
        }

        $baris = $daftarDosen->map(function (Dosen $dosen) use ($sksPengajaran, $sksJenis): array {
            $pengajaran = (float) ($sksPengajaran[$dosen->id] ?? 0);
            $penelitian = round((float) ($sksJenis[$dosen->id]['penelitian'] ?? 0), 2);
            $pengabdian = round((float) ($sksJenis[$dosen->id]['pengabdian'] ?? 0), 2);
            $penunjang = round((float) ($sksJenis[$dosen->id]['penunjang'] ?? 0), 2);

            return [
                'dosen_id' => $dosen->id,
                'nidn' => $dosen->nidn,
                'nama' => $dosen->nama,
                'prodi' => $dosen->prodi?->nama ?? '-',
                'jabatan_akademik' => $dosen->jabatan_akademik ?? '-',
                'sks_pengajaran' => $pengajaran,
                'sks_penelitian' => $penelitian,
                'sks_pengabdian' => $pengabdian,
                'sks_penunjang' => $penunjang,
                'total_sks' => round($pengajaran + $penelitian + $pengabdian + $penunjang, 2),
            ];
        })->values();

        return [
            'baris' => $baris,
            'ringkasan' => [
                'total_dosen' => $baris->count(),
                'sks_pengajaran' => round((float) $baris->sum('sks_pengajaran'), 2),
                'sks_penelitian' => round((float) $baris->sum('sks_penelitian'), 2),
                'sks_pengabdian' => round((float) $baris->sum('sks_pengabdian'), 2),
                'sks_penunjang' => round((float) $baris->sum('sks_penunjang'), 2),
                'total_sks' => round((float) $baris->sum('total_sks'), 2),
            ],
        ];
    }

    /**
     * @param  array{prodi_id:int|null, tahun_akademik_id:int|null, dosen_id:int|null}  $filter
     */
    public function teksFilterRekap(array $filter): string
    {
        $bagian = [];

        if ($filter['tahun_akademik_id'] !== null) {
            $bagian[] = 'Tahun Akademik: '.(TahunAkademik::find($filter['tahun_akademik_id'])?->label ?? '-');
        } else {
            $bagian[] = 'Semua Tahun Akademik';
        }

        if ($filter['prodi_id'] !== null) {
            $bagian[] = 'Prodi: '.(Prodi::find($filter['prodi_id'])?->nama ?? '-');
        } else {
            $bagian[] = 'Semua Prodi';
        }

        return implode(' · ', $bagian);
    }

    public function namaBerkasLembar(string $ekstensi, Dosen $dosen, ?TahunAkademik $tahunAkademik): string
    {
        $slugDosen = Str::slug($dosen->nidn ?: $dosen->nama) ?: 'dosen';
        $slugTa = $tahunAkademik !== null ? '-'.Str::slug($tahunAkademik->tahun.'-'.$tahunAkademik->semester) : '';

        return 'lembar-bkd-'.$slugDosen.$slugTa.'-'.now()->format('Y-m-d').'.'.$ekstensi;
    }

    /**
     * @param  array{prodi_id:int|null, tahun_akademik_id:int|null, dosen_id:int|null}  $filter
     */
    public function namaBerkasRekap(string $ekstensi, array $filter): string
    {
        $slugTa = '';

        if ($filter['tahun_akademik_id'] !== null) {
            $ta = TahunAkademik::find($filter['tahun_akademik_id']);
            if ($ta !== null) {
                $slugTa = '-'.Str::slug($ta->tahun.'-'.$ta->semester);
            }
        }

        $slugProdi = '';
        if ($filter['prodi_id'] !== null) {
            $prodi = Prodi::find($filter['prodi_id']);
            if ($prodi !== null) {
                $slugProdi = '-'.Str::slug($prodi->nama);
            }
        }

        return 'rekap-bkd'.$slugTa.$slugProdi.'-'.now()->format('Y-m-d').'.'.$ekstensi;
    }
}
