<?php

namespace App\Services;

use App\Models\AkreditasiBorang;
use App\Models\AmiChecklistButir;
use App\Models\MasterMutu;
use App\Models\SpmiStandar;
use App\Models\SpmiTemplat;
use Illuminate\Support\Facades\DB;

class TemplatMutuService
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function bawaan(): array
    {
        $snp = [
            ['kode' => 'SNP-1', 'nama' => 'Standar Kompetensi Lulusan', 'kategori' => 'snp-1', 'pernyataan' => 'Lulusan memiliki kompetensi sikap, pengetahuan, dan keterampilan sesuai profil lulusan.', 'indikator' => ['Tracer study lulusan tersedia dan diperbarui setiap tahun.', 'Data masa tunggu kerja lulusan terdokumentasi.']],
            ['kode' => 'SNP-2', 'nama' => 'Standar Isi Pembelajaran', 'kategori' => 'snp-2', 'pernyataan' => 'Kurikulum dan RPS memuat capaian pembelajaran yang terukur dan relevan.', 'indikator' => ['Kurikulum ditinjau bersama pemangku kepentingan.', 'RPS seluruh mata kuliah memuat capaian pembelajaran.']],
            ['kode' => 'SNP-3', 'nama' => 'Standar Proses Pembelajaran', 'kategori' => 'snp-3', 'pernyataan' => 'Pembelajaran dilaksanakan secara interaktif, kolaboratif, dan didukung sumber belajar memadai.', 'indikator' => ['Seluruh kelas menggunakan LMS untuk materi dan penilaian.', 'Dosen melaksanakan pembelajaran sesuai RPS.']],
            ['kode' => 'SNP-4', 'nama' => 'Standar Penilaian Pendidikan', 'kategori' => 'snp-4', 'pernyataan' => 'Penilaian bersifat objektif, transparan, dan sesuai capaian pembelajaran.', 'indikator' => ['Soal ujian divalidasi sebelum digunakan.', 'Rubrik penilaian tersedia untuk seluruh mata kuliah.']],
            ['kode' => 'SNP-5', 'nama' => 'Standar Dosen dan Tenaga Kependidikan', 'kategori' => 'snp-5', 'pernyataan' => 'Dosen dan tenaga kependidikan memenuhi kualifikasi serta menjalankan tugas profesional.', 'indikator' => ['Data kualifikasi dan sertifikat dosen diperbarui.', 'Evaluasi kinerja dosen dan tendik dilaksanakan berkala.']],
            ['kode' => 'SNP-6', 'nama' => 'Standar Penelitian', 'kategori' => 'snp-6', 'pernyataan' => 'Dosen melaksanakan penelitian bermutu dan terpublikasi.', 'indikator' => ['Roadmap penelitian tersedia dan selaras dengan renstra.', 'Luaran penelitian terdokumentasi setiap tahun.']],
            ['kode' => 'SNP-7', 'nama' => 'Standar Pengabdian kepada Masyarakat', 'kategori' => 'snp-7', 'pernyataan' => 'Dosen melaksanakan pengabdian kepada masyarakat yang memberi manfaat nyata.', 'indikator' => ['Program pengabdian berbasis kebutuhan mitra.', 'Laporan dan bukti dampak pengabdian tersedia.']],
            ['kode' => 'SNP-8', 'nama' => 'Standar Tata Kelola dan Pembiayaan', 'kategori' => 'snp-8', 'pernyataan' => 'Tata kelola dan pembiayaan transparan, akuntabel, dan mendukung visi institusi.', 'indikator' => ['Renstra memuat target mutu yang terukur.', 'Laporan keuangan dan tata kelola diaudit berkala.']],
        ];

        $standar = array_map(fn (array $item, int $i) => [
            'kode' => $item['kode'],
            'nomor_urut' => $i + 1,
            'nama' => $item['nama'],
            'kategori' => $item['kategori'],
            'pernyataan' => $item['pernyataan'],
            'dasar_hukum' => 'Permendiktisaintek 39/2025; Pedoman SPMI 2026',
            'indikator' => array_map(fn (string $pernyataan, int $j) => [
                'kode' => str_replace('-', '', $item['kode']).'-I'.($j + 1),
                'pernyataan' => $pernyataan,
                'target' => '100',
                'satuan' => '%',
                'dasar_hukum' => 'Permendiktisaintek 39/2025',
            ], $item['indikator'], array_keys($item['indikator'])),
        ], $snp, array_keys($snp));

        $checklist = [
            ['kode' => 'CK-1', 'standar_kode' => 'SNP-1', 'pertanyaan' => 'Apakah tracer study lulusan tersedia dan diperbarui setiap tahun?', 'jenis_jawaban' => 'pilihan', 'jawaban_kode' => 'sesuai', 'bobot' => 2, 'wajib_bukti' => true, 'urutan' => 1],
            ['kode' => 'CK-2', 'standar_kode' => 'SNP-2', 'pertanyaan' => 'Apakah RPS seluruh mata kuliah memuat capaian pembelajaran dan ditandatangani dosen?', 'jenis_jawaban' => 'pilihan', 'jawaban_kode' => 'sesuai', 'bobot' => 2, 'wajib_bukti' => true, 'urutan' => 2],
            ['kode' => 'CK-3', 'standar_kode' => 'SNP-3', 'pertanyaan' => 'Apakah seluruh kelas menggunakan LMS untuk materi dan penilaian?', 'jenis_jawaban' => 'pilihan', 'jawaban_kode' => 'sebagian', 'bobot' => 2, 'wajib_bukti' => true, 'urutan' => 3],
            ['kode' => 'CK-4', 'standar_kode' => 'SNP-4', 'pertanyaan' => 'Apakah soal ujian divalidasi oleh tim penjaminan mutu sebelum digunakan?', 'jenis_jawaban' => 'pilihan', 'jawaban_kode' => 'tidak_sesuai', 'bobot' => 1, 'wajib_bukti' => true, 'urutan' => 4],
            ['kode' => 'CK-5', 'standar_kode' => 'SNP-5', 'pertanyaan' => 'Berapa persen dosen memiliki sertifikat pendidik atau pelatihan pedagogik?', 'jenis_jawaban' => 'angka', 'satuan' => '%', 'bobot' => 1, 'wajib_bukti' => false, 'urutan' => 5],
        ];

        foreach ($checklist as &$item) {
            $item['dasar_hukum'] = 'Pedoman SPMI 2026';
        }
        unset($item);

        return [
            [
                'nama' => '8 SNP Dikti + Indikator Contoh',
                'jenis' => 'standar',
                'versi' => '2026.1',
                'tanggal_berlaku' => '2026-01-01',
                'catatan_aturan' => 'Mengacu Permendiktisaintek 39/2025 pengganti Permendikbudristek 53/2023 dan Pedoman SPMI 2026. Ringkas, sesuaikan dengan kebijakan kampus.',
                'sumber' => 'Kementerian Pendidikan Tinggi',
                'is_bawaan' => true,
                'data' => ['standar' => $standar],
            ],
            [
                'nama' => 'Checklist AMI Generik 2026',
                'jenis' => 'checklist',
                'versi' => '2026.1',
                'tanggal_berlaku' => '2026-01-01',
                'catatan_aturan' => 'Butir checklist generik untuk AMI. Dapat disalin ke periode AMI dan disesuaikan.',
                'sumber' => 'Lembaga Penjaminan Mutu',
                'is_bawaan' => true,
                'data' => ['butir' => $checklist],
            ],
            [
                'nama' => 'Kerangka Borang IAPS 5.1',
                'jenis' => 'borang',
                'versi' => '5.1',
                'tanggal_berlaku' => '2025-01-01',
                'catatan_aturan' => 'Kerangka ringkas, bukan salinan penuh instrumen IAPS 5.1. Lengkapi sesuai ketentuan LAM.',
                'sumber' => 'LAM-INFOKOM',
                'is_bawaan' => true,
                'data' => ['borang' => [
                    ['nama' => 'Borang Program Studi (IAPS 5.1)', 'jenis' => 'borang', 'keterangan' => 'Kerangka borang akreditasi program studi.', 'dasar_hukum' => 'IAPS 5.1'],
                    ['nama' => 'Laporan Evaluasi Diri (LED IAPS 5.1)', 'jenis' => 'led', 'keterangan' => 'Laporan evaluasi diri program studi.', 'dasar_hukum' => 'IAPS 5.1'],
                    ['nama' => 'Dokumen Pendukung IAPS 5.1', 'jenis' => 'dokumen', 'keterangan' => 'Bukti dan lampiran pendukung.', 'dasar_hukum' => 'IAPS 5.1'],
                ]],
            ],
            [
                'nama' => 'Kerangka Borang IAPT 4.1',
                'jenis' => 'borang',
                'versi' => '4.1',
                'tanggal_berlaku' => '2025-01-01',
                'catatan_aturan' => 'Kerangka ringkas, bukan salinan penuh instrumen IAPT 4.1. Lengkapi sesuai ketentuan LAM.',
                'sumber' => 'BAN-PT / LAM',
                'is_bawaan' => true,
                'data' => ['borang' => [
                    ['nama' => 'Borang Institusi (IAPT 4.1)', 'jenis' => 'borang', 'keterangan' => 'Kerangka borang akreditasi institusi.', 'dasar_hukum' => 'IAPT 4.1'],
                    ['nama' => 'Laporan Evaluasi Diri Institusi (IAPT 4.1)', 'jenis' => 'led', 'keterangan' => 'LED akreditasi institusi.', 'dasar_hukum' => 'IAPT 4.1'],
                    ['nama' => 'Dokumen Pendukung IAPT 4.1', 'jenis' => 'dokumen', 'keterangan' => 'Bukti dan lampiran pendukung institusi.', 'dasar_hukum' => 'IAPT 4.1'],
                ]],
            ],
            [
                'nama' => 'Peringkat Akreditasi Terbaru 2025',
                'jenis' => 'master',
                'versi' => '2025',
                'tanggal_berlaku' => '2025-01-01',
                'catatan_aturan' => 'Daftar peringkat mengikuti ketentuan BAN-PT terbaru. Dapat diubah mengikuti PerBAN-PT 20/2025 dan turunannya.',
                'sumber' => 'BAN-PT',
                'is_bawaan' => true,
                'data' => ['items' => array_map(fn (string $nama, int $i) => [
                    'jenis' => 'peringkat_akreditasi', 'kode' => $nama, 'nama' => $nama, 'urutan' => $i + 1, 'dasar_hukum' => 'PerBAN-PT 20/2025',
                ], ['Unggul', 'Baik Sekali', 'Baik', 'Terakreditasi', 'Belum Terakreditasi'], array_keys(['Unggul', 'Baik Sekali', 'Baik', 'Terakreditasi', 'Belum Terakreditasi']))],
            ],
            [
                'nama' => 'Lembaga Akreditasi BAN-PT + LAM Umum',
                'jenis' => 'master',
                'versi' => '2025',
                'tanggal_berlaku' => '2025-01-01',
                'catatan_aturan' => 'Daftar awal lembaga akreditasi. Tambah atau ubah sesuai aturan LAM masing-masing.',
                'sumber' => 'BAN-PT',
                'is_bawaan' => true,
                'data' => ['items' => array_map(fn (string $nama, int $i) => [
                    'jenis' => 'lembaga_akreditasi', 'kode' => $nama, 'nama' => $nama, 'urutan' => $i + 1, 'dasar_hukum' => 'PerBAN-PT 20/2025',
                ], ['BAN-PT', 'LAM-INFOKOM', 'LAMEMBA', 'LAMDIK', 'LAM-PTKes', 'LAM-EMBA', 'LAM-SAMA'], array_keys(['BAN-PT', 'LAM-INFOKOM', 'LAMEMBA', 'LAMDIK', 'LAM-PTKes', 'LAM-EMBA', 'LAM-SAMA']))],
            ],
        ];
    }

    public function pastikanBawaan(): int
    {
        $jumlah = 0;

        foreach (static::bawaan() as $item) {
            $templat = SpmiTemplat::firstOrCreate(
                ['nama' => $item['nama'], 'is_bawaan' => true],
                [
                    'jenis' => $item['jenis'],
                    'versi' => $item['versi'],
                    'tanggal_berlaku' => $item['tanggal_berlaku'],
                    'catatan_aturan' => $item['catatan_aturan'],
                    'sumber' => $item['sumber'],
                    'data' => $item['data'],
                ],
            );

            if ($templat->wasRecentlyCreated) {
                $jumlah++;
            }
        }

        return $jumlah;
    }

    /**
     * Muat templat ke data kampus tanpa menimpa data yang sudah ada.
     *
     * @return array{ditambah:int, dilewati:int, rincian:array<int, string>}
     */
    public function muat(SpmiTemplat $templat, ?int $periodeId = null, ?int $prodiId = null): array
    {
        $hasil = ['ditambah' => 0, 'dilewati' => 0, 'rincian' => []];
        $data = $templat->data ?? [];

        match ($templat->jenis) {
            'standar' => $this->muatStandar($data['standar'] ?? [], $hasil),
            'checklist' => $this->muatChecklist($data['butir'] ?? [], $periodeId, $hasil),
            'borang' => $this->muatBorang($data['borang'] ?? [], $prodiId, $hasil),
            'master' => $this->muatMaster($data['items'] ?? [], $hasil),
            default => null,
        };

        return $hasil;
    }

    /**
     * @param  array<int, array<string, mixed>>  $daftar
     * @param  array{ditambah:int, dilewati:int, rincian:array<int, string>}  $hasil
     */
    private function muatStandar(array $daftar, array &$hasil): void
    {
        DB::transaction(function () use ($daftar, &$hasil): void {
            foreach ($daftar as $item) {
                $kode = trim((string) ($item['kode'] ?? ''));
                $nama = trim((string) ($item['nama'] ?? ''));

                if ($kode === '' || $nama === '') {
                    $hasil['dilewati']++;
                    $hasil['rincian'][] = 'Standar tanpa kode/nama dilewati.';

                    continue;
                }

                $standar = SpmiStandar::where('kode', $kode)->first();

                if ($standar) {
                    $hasil['dilewati']++;
                    $hasil['rincian'][] = "Standar {$kode} sudah ada, dilewati.";
                } else {
                    $kategori = (string) ($item['kategori'] ?? 'lainnya');

                    if (! MasterMutu::where('jenis', 'kelompok_standar')->where('kode', $kategori)->exists()) {
                        $kategori = 'lainnya';
                    }

                    $standar = SpmiStandar::create([
                        'kode' => $kode,
                        'nomor_urut' => $item['nomor_urut'] ?? (SpmiStandar::max('nomor_urut') + 1),
                        'nama' => $nama,
                        'kategori' => $kategori,
                        'pernyataan' => $item['pernyataan'] ?? $nama,
                        'dasar_hukum' => $item['dasar_hukum'] ?? null,
                        'tahun_berlaku' => 2026,
                        'is_aktif' => true,
                    ]);
                    $hasil['ditambah']++;
                    $hasil['rincian'][] = "Standar {$kode} ditambahkan.";
                }

                foreach ($item['indikator'] ?? [] as $indikator) {
                    $pernyataan = trim((string) ($indikator['pernyataan'] ?? ''));

                    if ($pernyataan === '') {
                        continue;
                    }

                    $kodeIndikator = trim((string) ($indikator['kode'] ?? ''));
                    $query = $standar->indikator()->where('pernyataan', $pernyataan);

                    if ($kodeIndikator !== '') {
                        $query->orWhere('kode', $kodeIndikator);
                    }

                    if ($query->exists()) {
                        $hasil['dilewati']++;
                        $hasil['rincian'][] = "Indikator {$kodeIndikator} pada {$kode} sudah ada, dilewati.";

                        continue;
                    }

                    $standar->indikator()->create([
                        'kode' => $kodeIndikator !== '' ? $kodeIndikator : null,
                        'pernyataan' => $pernyataan,
                        'target' => $indikator['target'] ?? null,
                        'satuan' => $indikator['satuan'] ?? null,
                        'dasar_hukum' => $indikator['dasar_hukum'] ?? $standar->dasar_hukum,
                    ]);
                    $hasil['ditambah']++;
                    $hasil['rincian'][] = "Indikator {$kodeIndikator} pada {$kode} ditambahkan.";
                }
            }
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $daftar
     * @param  array{ditambah:int, dilewati:int, rincian:array<int, string>}  $hasil
     */
    private function muatChecklist(array $daftar, ?int $periodeId, array &$hasil): void
    {
        foreach ($daftar as $item) {
            $pertanyaan = trim((string) ($item['pertanyaan'] ?? ''));

            if ($pertanyaan === '') {
                $hasil['dilewati']++;

                continue;
            }

            if (AmiChecklistButir::where('periode_id', $periodeId)->where('pertanyaan', $pertanyaan)->exists()) {
                $hasil['dilewati']++;
                $hasil['rincian'][] = 'Butir checklist sudah ada, dilewati.';

                continue;
            }

            $standar = ! empty($item['standar_kode']) ? SpmiStandar::where('kode', $item['standar_kode'])->first() : null;
            $jawabanMaster = null;

            if (($item['jenis_jawaban'] ?? 'pilihan') === 'pilihan' && ! empty($item['jawaban_kode'])) {
                $jawabanMaster = MasterMutu::where('jenis', 'jawaban_ami')->where('kode', $item['jawaban_kode'])->first();
            }

            AmiChecklistButir::create([
                'periode_id' => $periodeId,
                'standar_id' => $standar?->id,
                'kode' => $item['kode'] ?? null,
                'pertanyaan' => $pertanyaan,
                'jenis_jawaban' => $item['jenis_jawaban'] ?? 'pilihan',
                'jawaban_master_id' => $jawabanMaster?->id,
                'skala_min' => $item['skala_min'] ?? null,
                'skala_max' => $item['skala_max'] ?? null,
                'satuan' => $item['satuan'] ?? null,
                'bobot' => $item['bobot'] ?? 1,
                'wajib_bukti' => (bool) ($item['wajib_bukti'] ?? false),
                'urutan' => $item['urutan'] ?? (AmiChecklistButir::where('periode_id', $periodeId)->max('urutan') + 1),
                'is_aktif' => (bool) ($item['is_aktif'] ?? true),
                'dasar_hukum' => $item['dasar_hukum'] ?? null,
            ]);
            $hasil['ditambah']++;
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $daftar
     * @param  array{ditambah:int, dilewati:int, rincian:array<int, string>}  $hasil
     */
    private function muatBorang(array $daftar, ?int $prodiId, array &$hasil): void
    {
        foreach ($daftar as $item) {
            $nama = trim((string) ($item['nama'] ?? ''));

            if ($nama === '') {
                $hasil['dilewati']++;

                continue;
            }

            if (AkreditasiBorang::where('prodi_id', $prodiId)->where('nama', $nama)->exists()) {
                $hasil['dilewati']++;
                $hasil['rincian'][] = "Borang {$nama} sudah ada, dilewati.";

                continue;
            }

            $jenis = (string) ($item['jenis'] ?? 'borang');

            if (! MasterMutu::where('jenis', 'jenis_borang')->where('kode', $jenis)->exists()) {
                $jenis = 'borang';
            }

            AkreditasiBorang::create([
                'prodi_id' => $prodiId,
                'nama' => $nama,
                'jenis' => $jenis,
                'keterangan' => $item['keterangan'] ?? null,
                'dasar_hukum' => $item['dasar_hukum'] ?? null,
            ]);
            $hasil['ditambah']++;
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $daftar
     * @param  array{ditambah:int, dilewati:int, rincian:array<int, string>}  $hasil
     */
    private function muatMaster(array $daftar, array &$hasil): void
    {
        foreach ($daftar as $item) {
            $jenis = (string) ($item['jenis'] ?? '');
            $kode = trim((string) ($item['kode'] ?? ''));
            $nama = trim((string) ($item['nama'] ?? ''));

            if (! isset(MasterMutu::JENIS[$jenis]) || $kode === '' || $nama === '') {
                $hasil['dilewati']++;

                continue;
            }

            if (MasterMutu::where('jenis', $jenis)->where('kode', $kode)->exists()) {
                $hasil['dilewati']++;
                $hasil['rincian'][] = "Master {$jenis}/{$kode} sudah ada, dilewati.";

                continue;
            }

            MasterMutu::create([
                'jenis' => $jenis,
                'kode' => $kode,
                'nama' => $nama,
                'nilai' => $item['nilai'] ?? null,
                'urutan' => $item['urutan'] ?? 99,
                'is_aktif' => true,
                'catatan' => $item['catatan'] ?? null,
                'dasar_hukum' => $item['dasar_hukum'] ?? null,
            ]);
            $hasil['ditambah']++;
        }
    }

    public function simpanDariStandar(array $atribut): SpmiTemplat
    {
        $standar = SpmiStandar::with('indikator')->orderBy('nomor_urut')->orderBy('kode')->get()
            ->map(fn (SpmiStandar $item) => [
                'kode' => $item->kode,
                'nomor_urut' => $item->nomor_urut,
                'nama' => $item->nama,
                'kategori' => $item->kategori,
                'pernyataan' => $item->pernyataan,
                'dasar_hukum' => $item->dasar_hukum,
                'indikator' => $item->indikator->map(fn ($ind) => [
                    'kode' => $ind->kode,
                    'pernyataan' => $ind->pernyataan,
                    'target' => $ind->target,
                    'satuan' => $ind->satuan,
                    'dasar_hukum' => $ind->dasar_hukum,
                ])->all(),
            ])->all();

        return SpmiTemplat::create(array_merge($atribut, [
            'jenis' => 'standar',
            'is_bawaan' => false,
            'data' => ['standar' => $standar],
        ]));
    }

    public function simpanDariChecklist(array $atribut): SpmiTemplat
    {
        $butir = AmiChecklistButir::with(['standar', 'indikator', 'jawabanMaster'])->orderBy('periode_id')->orderBy('urutan')->orderBy('id')->get()
            ->map(fn (AmiChecklistButir $item) => [
                'kode' => $item->kode,
                'standar_kode' => $item->standar?->kode,
                'indikator_kode' => $item->indikator?->kode,
                'pertanyaan' => $item->pertanyaan,
                'jenis_jawaban' => $item->jenis_jawaban,
                'jawaban_kode' => $item->jawabanMaster?->kode,
                'skala_min' => $item->skala_min,
                'skala_max' => $item->skala_max,
                'satuan' => $item->satuan,
                'bobot' => (float) $item->bobot,
                'wajib_bukti' => $item->wajib_bukti,
                'urutan' => $item->urutan,
                'is_aktif' => $item->is_aktif,
                'dasar_hukum' => $item->dasar_hukum,
            ])->all();

        return SpmiTemplat::create(array_merge($atribut, [
            'jenis' => 'checklist',
            'is_bawaan' => false,
            'data' => ['butir' => $butir],
        ]));
    }
}
