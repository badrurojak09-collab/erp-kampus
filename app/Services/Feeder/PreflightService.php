<?php

namespace App\Services\Feeder;

use App\Models\KrsItem;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Prodi;
use App\Services\PenilaianService;
use Illuminate\Support\Collection;

class PreflightService
{
    /**
     * @var array<string, string>
     */
    public const KATEGORI = [
        'nik' => 'NIK kosong atau bukan 15 digit',
        'nisn' => 'NISN kosong',
        'tanggal_lahir' => 'Tanggal lahir kosong',
        'jenis_kelamin' => 'Jenis kelamin kosong',
        'kontak' => 'Alamat atau telepon kosong',
        'prodi' => 'Prodi / jenjang kosong',
        'feeder_id' => 'Kode/ID Feeder prodi belum diisi',
        'nilai_belum_sah' => 'Nilai belum sah untuk KRS',
        'sks' => 'SKS mata kuliah tidak wajar',
        'status' => 'Mahasiswa aktif tanpa status',
    ];

    public function __construct(private readonly PenilaianService $penilaian) {}

    /**
     * Periksa data yang akan dikirim ke PDDIKTI Feeder.
     *
     * Setiap temuan berisi data (label), masalah (penjelasan), dan url
     * (tautan langsung ke halaman edit data terkait).
     *
     * @return array{
     *     total: int,
     *     jumlah_kategori: int,
     *     kategori: array<int, array{kunci:string, label:string, jumlah:int, terpotong:bool, temuan:array<int, array{data:string, masalah:string, url:string}>}>
     * }
     */
    public function periksa(): array
    {
        $kelompok = [];

        foreach (self::KATEGORI as $kunci => $label) {
            $kelompok[$kunci] = [
                'kunci' => $kunci,
                'label' => $label,
                'jumlah' => 0,
                'temuan' => [],
            ];
        }

        $tambah = function (string $kunci, string $data, string $masalah, string $url) use (&$kelompok): void {
            $kelompok[$kunci]['jumlah']++;
            $batas = (int) config('feeder.preflight.maks_temuan', 500);

            if (count($kelompok[$kunci]['temuan']) < $batas) {
                $kelompok[$kunci]['temuan'][] = [
                    'data' => $data,
                    'masalah' => $masalah,
                    'url' => $url,
                ];
            }
        };

        $panjangNik = (int) config('feeder.preflight.nik_panjang', 15);

        Mahasiswa::query()
            ->with('prodi')
            ->orderBy('nim')
            ->chunk(200, function (Collection $daftar) use ($tambah, $panjangNik): void {
                foreach ($daftar as $mahasiswa) {
                    $label = trim($mahasiswa->nim.' - '.$mahasiswa->nama);
                    $url = route('mahasiswa.edit', $mahasiswa);

                    $nik = trim((string) $mahasiswa->nik);
                    if ($nik === '') {
                        $tambah('nik', $label, 'NIK kosong.', $url);
                    } elseif (! preg_match('/^\d{'.$panjangNik.'}$/', $nik)) {
                        $tambah('nik', $label, 'NIK bukan '.$panjangNik.' digit: '.$nik.'.', $url);
                    }

                    if (trim((string) $mahasiswa->nisn) === '') {
                        $tambah('nisn', $label, 'NISN kosong.', $url);
                    }

                    if ($mahasiswa->tanggal_lahir === null) {
                        $tambah('tanggal_lahir', $label, 'Tanggal lahir kosong.', $url);
                    }

                    if (! in_array((string) $mahasiswa->jenis_kelamin, ['L', 'P'], true)) {
                        $tambah('jenis_kelamin', $label, 'Jenis kelamin kosong atau tidak valid.', $url);
                    }

                    $alamatKosong = trim((string) $mahasiswa->alamat) === '';
                    $teleponKosong = trim((string) $mahasiswa->no_hp) === '';
                    if ($alamatKosong || $teleponKosong) {
                        $bagian = [];
                        if ($alamatKosong) {
                            $bagian[] = 'alamat';
                        }
                        if ($teleponKosong) {
                            $bagian[] = 'telepon';
                        }
                        $tambah('kontak', $label, ucfirst(implode(' dan ', $bagian)).' kosong.', $url);
                    }

                    if ($mahasiswa->prodi === null || trim((string) $mahasiswa->prodi->jenjang) === '') {
                        $tambah('prodi', $label, 'Program studi atau jenjang kosong.', $url);
                    }

                    if ($mahasiswa->status === null || trim((string) $mahasiswa->status) === '') {
                        $tambah('status', $label, 'Mahasiswa aktif belum memiliki status yang valid.', $url);
                    }
                }
            });

        Prodi::query()->orderBy('kode_prodi')->chunk(100, function (Collection $daftar) use ($tambah): void {
            foreach ($daftar as $prodi) {
                if (trim((string) $prodi->feeder_id) === '') {
                    $tambah(
                        'feeder_id',
                        $prodi->kode_prodi.' - '.$prodi->nama,
                        'Kode/ID Feeder program studi belum diisi.',
                        route('prodi.edit', $prodi),
                    );
                }
            }
        });

        $sksMin = (int) config('feeder.preflight.sks_min', 1);
        $sksMax = (int) config('feeder.preflight.sks_max', 6);

        MataKuliah::query()->orderBy('kode')->chunk(200, function (Collection $daftar) use ($tambah, $sksMin, $sksMax): void {
            foreach ($daftar as $mataKuliah) {
                $sks = (int) $mataKuliah->sks;

                if ($sks < $sksMin || $sks > $sksMax) {
                    $tambah(
                        'sks',
                        $mataKuliah->kode.' - '.$mataKuliah->nama,
                        'SKS '.$sks.' di luar rentang wajar ('.$sksMin.'-'.$sksMax.' SKS).',
                        route('mata-kuliah.edit', $mataKuliah),
                    );
                }
            }
        });

        KrsItem::query()
            ->whereHas('krs', fn ($query) => $query->where('status', 'disetujui'))
            ->with(['krs.mahasiswa', 'kelas.mataKuliah', 'kelas.tahunAkademik'])
            ->orderBy('id')
            ->chunkById(200, function (Collection $daftar) use ($tambah): void {
                foreach ($daftar as $item) {
                    $kelas = $item->kelas;

                    if ($kelas === null || $this->penilaian->kelasSah($kelas)) {
                        continue;
                    }

                    $mahasiswa = $item->krs?->mahasiswa;
                    $mataKuliah = $kelas->mataKuliah;

                    $tambah(
                        'nilai_belum_sah',
                        ($mahasiswa?->nim ?? '-').' - '.($mataKuliah?->kode ?? 'MK').' '.($mataKuliah?->nama ?? '')
                            .' (kelas '.$kelas->kode_kelas.', '.($kelas->tahunAkademik?->label ?? '-').')',
                        'Nilai kelas belum disahkan atau belum masuk.',
                        route('nilai.edit', $kelas),
                    );
                }
            });

        $kategori = array_values(array_map(fn (array $item) => array_merge($item, [
            'terpotong' => $item['jumlah'] > count($item['temuan']),
        ]), $kelompok));

        $total = (int) collect($kategori)->sum('jumlah');

        return [
            'total' => $total,
            'jumlah_kategori' => (int) collect($kategori)->filter(fn (array $item) => $item['jumlah'] > 0)->count(),
            'kategori' => $kategori,
        ];
    }

    /**
     * Baris datar temuan untuk ekspor XLSX.
     *
     * @param  array<string, mixed>  $hasil
     * @return array<int, array<int, mixed>>
     */
    public function barisEkspor(array $hasil): array
    {
        $baris = [];

        foreach ($hasil['kategori'] ?? [] as $kategori) {
            foreach ($kategori['temuan'] ?? [] as $temuan) {
                $baris[] = [
                    $kategori['label'],
                    $temuan['data'],
                    $temuan['masalah'],
                    $temuan['url'],
                ];
            }
        }

        return $baris;
    }
}
