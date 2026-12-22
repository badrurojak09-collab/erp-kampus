<?php

namespace App\Services;

use App\Models\Buku;
use App\Models\PembayaranDendaPerpustakaan;
use App\Models\Peminjaman;
use App\Models\PengaturanPerpustakaan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\CSV\Options as CsvWriterOptions;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Options as XlsxWriterOptions;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LaporanPerpustakaanService
{
    public const UKURAN_CHUNK = 200;

    /**
     * @var array<string, array{label:string, singkat:string, deskripsi:string, slug:string, sheet:string}>
     */
    public const JENIS_LAPORAN = [
        'koleksi' => [
            'label' => 'Daftar Koleksi',
            'singkat' => 'Koleksi',
            'deskripsi' => 'Kondisi stok terkini judul buku, kategori, jumlah eksemplar, tersedia, dan sedang dipinjam.',
            'slug' => 'koleksi',
            'sheet' => 'Daftar Koleksi',
        ],
        'populer' => [
            'label' => 'Buku Paling Banyak Dipinjam',
            'singkat' => 'Terpopuler',
            'deskripsi' => 'Peringkat judul buku berdasarkan jumlah transaksi peminjaman pada rentang tanggal.',
            'slug' => 'buku-terpopuler',
            'sheet' => 'Buku Terpopuler',
        ],
        'peminjaman_aktif' => [
            'label' => 'Daftar Peminjaman Aktif',
            'singkat' => 'Pinjaman Aktif',
            'deskripsi' => 'Buku yang sedang dipinjam anggota beserta jatuh tempo dan jumlah hari keterlambatan.',
            'slug' => 'peminjaman-aktif',
            'sheet' => 'Peminjaman Aktif',
        ],
        'keterlambatan' => [
            'label' => 'Daftar Keterlambatan',
            'singkat' => 'Keterlambatan',
            'deskripsi' => 'Peminjaman lewat jatuh tempo, estimasi denda berjalan, serta denda yang belum lunas.',
            'slug' => 'keterlambatan',
            'sheet' => 'Keterlambatan',
        ],
        'sirkulasi_bulanan' => [
            'label' => 'Rekap Sirkulasi per Bulan',
            'singkat' => 'Sirkulasi Bulanan',
            'deskripsi' => 'Ringkasan bulanan jumlah peminjaman, pengembalian, keterlambatan, dan perpanjangan.',
            'slug' => 'sirkulasi-bulanan',
            'sheet' => 'Sirkulasi Bulanan',
        ],
        'denda' => [
            'label' => 'Rekap Denda & Denda Terbayar',
            'singkat' => 'Rekap Denda',
            'deskripsi' => 'Ringkasan total denda, dibayar, dibebaskan, belum lunas, dan rincian pembayaran denda.',
            'slug' => 'denda',
            'sheet' => 'Rekap Denda',
        ],
    ];

    /**
     * @var array<int, string>
     */
    private const NAMA_BULAN = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public function __construct(private readonly PerpustakaanService $perpustakaanService) {}

    /**
     * @param  array<string, mixed>  $input
     * @return array{jenis:string, dari:string, sampai:string, kategori:string, status:string}
     */
    public function normalisasiFilter(array $input): array
    {
        $jenis = (string) ($input['jenis'] ?? 'koleksi');
        if (! array_key_exists($jenis, self::JENIS_LAPORAN)) {
            $jenis = 'koleksi';
        }

        $dari = ! empty($input['dari'])
            ? Carbon::parse((string) $input['dari'])->toDateString()
            : now()->startOfYear()->toDateString();

        $sampai = ! empty($input['sampai'])
            ? Carbon::parse((string) $input['sampai'])->toDateString()
            : now()->toDateString();

        if ($sampai < $dari) {
            $sampai = $dari;
        }

        return [
            'jenis' => $jenis,
            'dari' => $dari,
            'sampai' => $sampai,
            'kategori' => trim((string) ($input['kategori'] ?? '')),
            'status' => trim((string) ($input['status'] ?? '')),
        ];
    }

    /**
     * Opsi filter status yang relevan untuk tiap jenis laporan.
     *
     * @return array{label:string, opsi:array<string, string>}|null
     */
    public function opsiStatus(string $jenis): ?array
    {
        return match ($jenis) {
            'koleksi' => [
                'label' => 'Ketersediaan',
                'opsi' => [
                    'tersedia' => 'Stok Tersedia',
                    'habis' => 'Stok Habis',
                ],
            ],
            'peminjaman_aktif' => [
                'label' => 'Status Pinjam',
                'opsi' => [
                    'belum_jatuh_tempo' => 'Belum Jatuh Tempo',
                    'terlambat' => 'Terlambat',
                ],
            ],
            'keterlambatan' => [
                'label' => 'Status Keterlambatan',
                'opsi' => [
                    'aktif_terlambat' => 'Aktif Lewat Jatuh Tempo',
                    'belum_lunas' => 'Denda Belum Lunas',
                ],
            ],
            'denda' => [
                'label' => 'Metode Pembayaran',
                'opsi' => PembayaranDendaPerpustakaan::METODE,
            ],
            default => null,
        };
    }

    /**
     * Data lengkap untuk halaman indeks laporan perpustakaan.
     *
     * @param  array{jenis:string, dari:string, sampai:string, kategori:string, status:string}  $filter
     * @return array{ringkasan:array<int, array{label:string, nilai:string, aksen:string, keterangan?:string}>, data:LengthAwarePaginator|Collection<int, array<string, mixed>>, pengaturan:PengaturanPerpustakaan}
     */
    public function untukHalaman(array $filter): array
    {
        $pengaturan = PengaturanPerpustakaan::aktif();

        return match ($filter['jenis']) {
            'populer' => [
                'ringkasan' => $this->ringkasanPopuler($filter),
                'data' => $this->queryPopuler($filter)->paginate(20)->withQueryString(),
                'pengaturan' => $pengaturan,
            ],
            'peminjaman_aktif' => [
                'ringkasan' => $this->ringkasanPeminjamanAktif($filter, $pengaturan),
                'data' => $this->queryPeminjamanAktif($filter)->paginate(20)->withQueryString(),
                'pengaturan' => $pengaturan,
            ],
            'keterlambatan' => [
                'ringkasan' => $this->ringkasanKeterlambatan($filter, $pengaturan),
                'data' => $this->queryKeterlambatan($filter)->paginate(20)->withQueryString(),
                'pengaturan' => $pengaturan,
            ],
            'sirkulasi_bulanan' => $this->dataSirkulasiBulanan($filter),
            'denda' => [
                'ringkasan' => $this->ringkasanDendaKartu($filter),
                'data' => $this->queryPembayaranDenda($filter)->paginate(20)->withQueryString(),
                'pengaturan' => $pengaturan,
            ],
            default => [
                'ringkasan' => $this->ringkasanKoleksi($filter),
                'data' => $this->queryKoleksi($filter)->paginate(20)->withQueryString(),
                'pengaturan' => $pengaturan,
            ],
        };
    }

    /**
     * Hitung angka ringkasan denda (dipakai ulang tampilan & ekspor).
     *
     * @param  array{jenis:string, dari:string, sampai:string, kategori:string, status:string}  $filter
     * @return array{total_denda:float, dibayar:float, dibebaskan:float, belum_lunas:float, jumlah_transaksi_bayar:int}
     */
    public function hitungRekapDenda(array $filter): array
    {
        $queryPeminjaman = $this->queryPeminjamanBerdendaPeriode($filter);

        $totalDenda = (float) (clone $queryPeminjaman)->sum('denda');
        $dibebaskan = (float) (clone $queryPeminjaman)->where('denda_dibebaskan', true)->sum('denda');
        $belumLunas = (float) (clone $queryPeminjaman)
            ->where('denda_dibebaskan', false)
            ->selectRaw('COALESCE(SUM(CASE WHEN denda > denda_dibayar THEN denda - denda_dibayar ELSE 0 END), 0) as total')
            ->value('total');

        $queryBayar = $this->queryPembayaranDenda($filter);
        $dibayar = (float) (clone $queryBayar)->sum('jumlah');
        $jumlahTransaksiBayar = (int) (clone $queryBayar)->count();

        return [
            'total_denda' => round($totalDenda, 2),
            'dibayar' => round($dibayar, 2),
            'dibebaskan' => round($dibebaskan, 2),
            'belum_lunas' => round($belumLunas, 2),
            'jumlah_transaksi_bayar' => $jumlahTransaksiBayar,
        ];
    }

    /**
     * @param  array{jenis:string, dari:string, sampai:string, kategori:string, status:string}  $filter
     */
    public function eksporXlsx(array $filter): BinaryFileResponse
    {
        $jenis = $filter['jenis'];
        $meta = $this->metaEkspor($jenis);
        $namaBerkas = $this->namaBerkas($jenis, 'xlsx');

        $tmp = tempnam(sys_get_temp_dir(), 'xlsx-perpus-');
        $writer = new XlsxWriter(new XlsxWriterOptions);
        $writer->openToFile($tmp);

        $sheet = $writer->getCurrentSheet();
        $sheet->setName(mb_substr($meta['sheet'], 0, 31));

        foreach ($meta['lebar'] as $kolom => $lebar) {
            $sheet->setColumnWidth((float) $lebar, (int) $kolom);
        }

        $headerStyle = (new Style)
            ->setFontBold()
            ->setFontColor(Color::rgb(31, 42, 34))
            ->setBackgroundColor(Color::toARGB('E2ECE3'))
            ->setCellAlignment(CellAlignment::CENTER);

        $boldStyle = (new Style)->setFontBold();

        $writer->addRow(new Row(array_map(
            fn (string $teks) => new StringCell($teks, $headerStyle),
            $meta['header'],
        )));

        $formatKolom = $meta['format'];
        $styleFormatCache = [];

        $this->streamBarisEkspor($filter, function (array $baris, bool $tebal = false) use ($writer, $formatKolom, $boldStyle, &$styleFormatCache): void {
            $cells = [];

            foreach (array_values($baris) as $indeks => $nilai) {
                if (is_int($nilai) || is_float($nilai)) {
                    $style = null;
                    if (isset($formatKolom[$indeks])) {
                        $kunci = $formatKolom[$indeks].($tebal ? '_b' : '');
                        $styleFormatCache[$kunci] ??= (new Style)
                            ->setFormat($formatKolom[$indeks])
                            ->setFontBold($tebal);
                        $style = $styleFormatCache[$kunci];
                    } elseif ($tebal) {
                        $style = $boldStyle;
                    }
                    $cells[] = new NumericCell($nilai, $style);
                } else {
                    $cells[] = new StringCell((string) ($nilai ?? ''), $tebal ? $boldStyle : null);
                }
            }

            $writer->addRow(new Row($cells));
        });

        $writer->close();

        return response()->download($tmp, $namaBerkas, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * @param  array{jenis:string, dari:string, sampai:string, kategori:string, status:string}  $filter
     */
    public function eksporCsv(array $filter): BinaryFileResponse
    {
        $jenis = $filter['jenis'];
        $meta = $this->metaEkspor($jenis);
        $namaBerkas = $this->namaBerkas($jenis, 'csv');

        $tmp = tempnam(sys_get_temp_dir(), 'csv-perpus-');
        $options = new CsvWriterOptions;
        $options->FIELD_DELIMITER = ';';
        $options->SHOULD_ADD_BOM = true;

        $writer = new CsvWriter($options);
        $writer->openToFile($tmp);
        $writer->addRow(Row::fromValues($meta['header']));

        $this->streamBarisEkspor($filter, function (array $baris) use ($writer): void {
            $cells = array_map(
                fn ($nilai) => new StringCell($this->amanUntukCsv($nilai), null),
                array_values($baris),
            );
            $writer->addRow(new Row($cells));
        });

        $writer->close();

        return response()->download($tmp, $namaBerkas, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ])->deleteFileAfterSend(true);
    }

    public function namaBerkas(string $jenis, string $ekstensi): string
    {
        $slug = self::JENIS_LAPORAN[$jenis]['slug'] ?? 'koleksi';

        return 'laporan-'.$slug.'-perpustakaan-'.now()->format('Y-m-d').'.'.$ekstensi;
    }

    /**
     * Hitung angka eksemplar untuk satu baris buku (dipakai ulang tampilan & ekspor).
     *
     * @return array{jumlah:int, tersedia:int, dipinjam:int}
     */
    public function stokBuku(Buku $buku): array
    {
        $totalEksemplar = (int) ($buku->total_eksemplar ?? 0);

        if ($totalEksemplar > 0) {
            return [
                'jumlah' => (int) ($buku->jumlah_eksemplar_aktif ?? 0),
                'tersedia' => (int) ($buku->jumlah_eksemplar_tersedia ?? 0),
                'dipinjam' => (int) ($buku->jumlah_eksemplar_dipinjam ?? 0),
            ];
        }

        $jumlah = (int) $buku->jumlah_salinan;
        $tersedia = (int) $buku->salinan_tersedia;

        return [
            'jumlah' => $jumlah,
            'tersedia' => $tersedia,
            'dipinjam' => max(0, $jumlah - $tersedia),
        ];
    }

    /**
     * Hitung denda berjalan untuk peminjaman aktif yang lewat jatuh tempo.
     */
    public function hitungDendaBerjalan(Peminjaman $peminjaman, PengaturanPerpustakaan $pengaturan): float
    {
        if ($peminjaman->status !== 'dipinjam' || $peminjaman->jatuh_tempo === null) {
            return 0.0;
        }

        $hariIni = today();
        if ($hariIni->lte($peminjaman->jatuh_tempo)) {
            return 0.0;
        }

        return $this->perpustakaanService->hitungDenda(
            $peminjaman->jatuh_tempo,
            $hariIni,
            $pengaturan->denda_per_hari,
            $pengaturan->denda_maksimal_efektif,
        );
    }

    /**
     * @return array{sheet:string, header:array<int, string>, lebar:array<int, float>, format:array<int, string>}
     */
    private function metaEkspor(string $jenis): array
    {
        $sheet = self::JENIS_LAPORAN[$jenis]['sheet'] ?? 'Laporan';

        return match ($jenis) {
            'populer' => [
                'sheet' => $sheet,
                'header' => ['Peringkat', 'Judul', 'Kategori', 'Pengarang', 'Penerbit', 'Tahun', 'Jumlah Pinjam', 'Sedang Dipinjam'],
                'lebar' => [1 => 11, 2 => 36, 3 => 22, 4 => 24, 5 => 22, 6 => 9, 7 => 15, 8 => 16],
                'format' => [0 => '#,##0', 5 => '0', 6 => '#,##0', 7 => '#,##0'],
            ],
            'peminjaman_aktif' => [
                'sheet' => $sheet,
                'header' => ['Nomor Anggota', 'Nama Anggota', 'Judul', 'Kode Inventaris', 'Tanggal Pinjam', 'Jatuh Tempo', 'Terlambat (Hari)', 'Status'],
                'lebar' => [1 => 18, 2 => 26, 3 => 34, 4 => 18, 5 => 14, 6 => 14, 7 => 16, 8 => 14],
                'format' => [6 => '#,##0'],
            ],
            'keterlambatan' => [
                'sheet' => $sheet,
                'header' => ['Nomor Anggota', 'Nama Anggota', 'Judul', 'Kode Inventaris', 'Jatuh Tempo', 'Lewat (Hari)', 'Denda Berjalan', 'Denda Tercatat', 'Dibayar', 'Denda Belum Lunas', 'Status'],
                'lebar' => [1 => 18, 2 => 26, 3 => 32, 4 => 18, 5 => 14, 6 => 13, 7 => 16, 8 => 16, 9 => 15, 10 => 18, 11 => 20],
                'format' => [5 => '#,##0', 6 => '#,##0.00', 7 => '#,##0.00', 8 => '#,##0.00', 9 => '#,##0.00'],
            ],
            'sirkulasi_bulanan' => [
                'sheet' => $sheet,
                'header' => ['Periode', 'Bulan', 'Pinjam', 'Kembali', 'Terlambat', 'Perpanjangan'],
                'lebar' => [1 => 12, 2 => 20, 3 => 12, 4 => 12, 5 => 12, 6 => 14],
                'format' => [2 => '#,##0', 3 => '#,##0', 4 => '#,##0', 5 => '#,##0'],
            ],
            'denda' => [
                'sheet' => $sheet,
                'header' => ['Nomor Anggota', 'Nama Anggota', 'Judul Buku', 'Tanggal Bayar', 'Metode', 'Nominal', 'Petugas', 'Catatan'],
                'lebar' => [1 => 18, 2 => 26, 3 => 32, 4 => 14, 5 => 16, 6 => 16, 7 => 22, 8 => 28],
                'format' => [5 => '#,##0.00'],
            ],
            default => [
                'sheet' => $sheet,
                'header' => ['Judul', 'Kategori', 'Pengarang', 'Penerbit', 'Tahun', 'Jumlah Eksemplar', 'Tersedia', 'Dipinjam'],
                'lebar' => [1 => 36, 2 => 24, 3 => 24, 4 => 22, 5 => 9, 6 => 17, 7 => 12, 8 => 12],
                'format' => [4 => '0', 5 => '#,##0', 6 => '#,##0', 7 => '#,##0'],
            ],
        };
    }

    /**
     * Stream baris ekspor memakai chunk() / chunkById() agar hemat memori.
     *
     * @param  array{jenis:string, dari:string, sampai:string, kategori:string, status:string}  $filter
     * @param  callable(array<int, mixed>, bool=): void  $tulisBaris
     */
    private function streamBarisEkspor(array $filter, callable $tulisBaris): void
    {
        $pengaturan = PengaturanPerpustakaan::aktif();

        match ($filter['jenis']) {
            'koleksi' => $this->queryKoleksi($filter)
                ->chunk(self::UKURAN_CHUNK, function (Collection $daftar) use ($tulisBaris): void {
                    foreach ($daftar as $buku) {
                        $stok = $this->stokBuku($buku);
                        $tulisBaris([
                            $buku->judul,
                            $buku->label_kategori,
                            $buku->pengarang,
                            $buku->penerbit ?? '-',
                            $buku->tahun !== null ? (int) $buku->tahun : '-',
                            $stok['jumlah'],
                            $stok['tersedia'],
                            $stok['dipinjam'],
                        ]);
                    }
                }),
            'populer' => (function () use ($filter, $tulisBaris): void {
                $peringkat = 1;
                $this->queryPopuler($filter)
                    ->chunk(self::UKURAN_CHUNK, function (Collection $daftar) use ($tulisBaris, &$peringkat): void {
                        foreach ($daftar as $baris) {
                            $buku = $baris->buku;
                            $tulisBaris([
                                $peringkat++,
                                $buku?->judul ?? '-',
                                $buku?->label_kategori ?? '-',
                                $buku?->pengarang ?? '-',
                                $buku?->penerbit ?? '-',
                                $buku?->tahun !== null ? (int) $buku->tahun : '-',
                                (int) $baris->jumlah_pinjam,
                                (int) $baris->sedang_dipinjam,
                            ]);
                        }
                    });
            })(),
            'peminjaman_aktif' => $this->queryPeminjamanAktif($filter)
                ->chunk(self::UKURAN_CHUNK, function (Collection $daftar) use ($tulisBaris): void {
                    foreach ($daftar as $item) {
                        $tulisBaris([
                            $item->anggota?->nomor_anggota ?? '-',
                            $item->anggota?->nama ?? '-',
                            $item->buku?->judul ?? '-',
                            $item->eksemplar?->kode_inventaris ?? '-',
                            $item->tanggal_pinjam?->format('d/m/Y') ?? '-',
                            $item->jatuh_tempo?->format('d/m/Y') ?? '-',
                            (int) $item->hari_terlambat,
                            $item->label_status,
                        ]);
                    }
                }),
            'keterlambatan' => $this->queryKeterlambatan($filter)
                ->chunk(self::UKURAN_CHUNK, function (Collection $daftar) use ($tulisBaris, $pengaturan): void {
                    foreach ($daftar as $item) {
                        $dendaBerjalan = $this->hitungDendaBerjalan($item, $pengaturan);
                        $tulisBaris([
                            $item->anggota?->nomor_anggota ?? '-',
                            $item->anggota?->nama ?? '-',
                            $item->buku?->judul ?? '-',
                            $item->eksemplar?->kode_inventaris ?? '-',
                            $item->jatuh_tempo?->format('d/m/Y') ?? '-',
                            (int) $item->hari_terlambat,
                            $dendaBerjalan,
                            (float) $item->denda,
                            (float) $item->denda_dibayar,
                            $item->sisa_denda,
                            $item->status === 'dipinjam' ? 'Aktif Terlambat' : $item->label_status_denda,
                        ]);
                    }
                }),
            'sirkulasi_bulanan' => (function () use ($filter, $tulisBaris): void {
                $hasil = $this->hitungSirkulasiBulanan($filter);
                foreach ($hasil['baris'] as $baris) {
                    $tulisBaris([
                        $baris['periode'],
                        $baris['label'],
                        $baris['pinjam'],
                        $baris['kembali'],
                        $baris['terlambat'],
                        $baris['perpanjangan'],
                    ]);
                }
                $tulisBaris([
                    'TOTAL',
                    'Total Keseluruhan',
                    $hasil['total']['pinjam'],
                    $hasil['total']['kembali'],
                    $hasil['total']['terlambat'],
                    $hasil['total']['perpanjangan'],
                ], true);
            })(),
            'denda' => (function () use ($filter, $tulisBaris): void {
                $this->queryPembayaranDenda($filter)
                    ->chunk(self::UKURAN_CHUNK, function (Collection $daftar) use ($tulisBaris): void {
                        foreach ($daftar as $bayar) {
                            $tulisBaris([
                                $bayar->anggota?->nomor_anggota ?? '-',
                                $bayar->anggota?->nama ?? '-',
                                $bayar->peminjaman?->buku?->judul ?? '-',
                                $bayar->tanggal_bayar?->format('d/m/Y') ?? '-',
                                $bayar->label_metode,
                                (float) $bayar->jumlah,
                                $bayar->penerima?->name ?? '-',
                                $bayar->catatan ?? '-',
                            ]);
                        }
                    });

                $rekap = $this->hitungRekapDenda($filter);
                $tulisBaris(['', '', '', '', '', '', '', '']);
                $tulisBaris(['RINGKASAN', '', '', '', 'Total Denda', $rekap['total_denda'], '', ''], true);
                $tulisBaris(['', '', '', '', 'Dibayar', $rekap['dibayar'], '', ''], true);
                $tulisBaris(['', '', '', '', 'Dibebaskan', $rekap['dibebaskan'], '', ''], true);
                $tulisBaris(['', '', '', '', 'Belum Lunas', $rekap['belum_lunas'], '', ''], true);
            })(),
        };
    }

    /**
     * @param  array{jenis:string, dari:string, sampai:string, kategori:string, status:string}  $filter
     */
    private function queryKoleksi(array $filter): Builder
    {
        return Buku::query()
            ->with('kategoriBuku')
            ->withCount([
                'eksemplar as total_eksemplar',
                'eksemplar as jumlah_eksemplar_aktif' => fn (Builder $q) => $q->where('status', '!=', 'dihentikan'),
                'eksemplar as jumlah_eksemplar_tersedia' => fn (Builder $q) => $q->where('status', 'tersedia'),
                'eksemplar as jumlah_eksemplar_dipinjam' => fn (Builder $q) => $q->where('status', 'dipinjam'),
            ])
            ->when($filter['kategori'] !== '', fn (Builder $q) => $this->terapkanFilterKategoriBuku($q, $filter['kategori']))
            ->when($filter['status'] === 'tersedia', fn (Builder $q) => $q->tersedia())
            ->when($filter['status'] === 'habis', fn (Builder $q) => $q->habis())
            ->orderBy('judul')
            ->orderBy('id');
    }

    /**
     * @param  array{jenis:string, dari:string, sampai:string, kategori:string, status:string}  $filter
     * @return array<int, array{label:string, nilai:string, aksen:string, keterangan?:string}>
     */
    private function ringkasanKoleksi(array $filter): array
    {
        $totalJudul = 0;
        $totalEksemplar = 0;
        $totalTersedia = 0;
        $totalDipinjam = 0;

        $this->queryKoleksi($filter)
            ->reorder()
            ->setEagerLoads([])
            ->chunkById(500, function (Collection $daftar) use (&$totalJudul, &$totalEksemplar, &$totalTersedia, &$totalDipinjam): void {
                foreach ($daftar as $buku) {
                    $stok = $this->stokBuku($buku);
                    $totalJudul++;
                    $totalEksemplar += $stok['jumlah'];
                    $totalTersedia += $stok['tersedia'];
                    $totalDipinjam += $stok['dipinjam'];
                }
            });

        return [
            ['label' => 'Total Judul', 'nilai' => number_format($totalJudul, 0, ',', '.'), 'aksen' => 'indigo'],
            ['label' => 'Total Eksemplar', 'nilai' => number_format($totalEksemplar, 0, ',', '.'), 'aksen' => 'slate'],
            ['label' => 'Eksemplar Tersedia', 'nilai' => number_format($totalTersedia, 0, ',', '.'), 'aksen' => 'emerald'],
            ['label' => 'Sedang Dipinjam', 'nilai' => number_format($totalDipinjam, 0, ',', '.'), 'aksen' => 'amber'],
        ];
    }

    /**
     * @param  array{jenis:string, dari:string, sampai:string, kategori:string, status:string}  $filter
     */
    private function queryPopuler(array $filter): Builder
    {
        return Peminjaman::query()
            ->selectRaw('peminjaman.buku_id, COUNT(*) as jumlah_pinjam, SUM(CASE WHEN peminjaman.status = ? THEN 1 ELSE 0 END) as sedang_dipinjam', ['dipinjam'])
            ->join('buku', 'buku.id', '=', 'peminjaman.buku_id')
            ->whereNull('buku.deleted_at')
            ->whereDate('peminjaman.tanggal_pinjam', '>=', $filter['dari'])
            ->whereDate('peminjaman.tanggal_pinjam', '<=', $filter['sampai'])
            ->when($filter['kategori'] !== '', function (Builder $q) use ($filter): void {
                if (ctype_digit($filter['kategori'])) {
                    $q->where('buku.kategori_buku_id', (int) $filter['kategori']);
                } else {
                    $q->where('buku.kategori', $filter['kategori']);
                }
            })
            ->with('buku.kategoriBuku')
            ->groupBy('peminjaman.buku_id')
            ->orderByDesc('jumlah_pinjam')
            ->orderBy('peminjaman.buku_id');
    }

    /**
     * @param  array{jenis:string, dari:string, sampai:string, kategori:string, status:string}  $filter
     * @return array<int, array{label:string, nilai:string, aksen:string, keterangan?:string}>
     */
    private function ringkasanPopuler(array $filter): array
    {
        $dasar = Peminjaman::query()
            ->join('buku', 'buku.id', '=', 'peminjaman.buku_id')
            ->whereNull('buku.deleted_at')
            ->whereDate('peminjaman.tanggal_pinjam', '>=', $filter['dari'])
            ->whereDate('peminjaman.tanggal_pinjam', '<=', $filter['sampai'])
            ->when($filter['kategori'] !== '', function (Builder $q) use ($filter): void {
                if (ctype_digit($filter['kategori'])) {
                    $q->where('buku.kategori_buku_id', (int) $filter['kategori']);
                } else {
                    $q->where('buku.kategori', $filter['kategori']);
                }
            });

        $totalJudul = (int) (clone $dasar)->distinct('peminjaman.buku_id')->count('peminjaman.buku_id');
        $totalPinjam = (int) (clone $dasar)->count('peminjaman.id');
        $tertinggi = (int) ((clone $dasar)
            ->selectRaw('COUNT(*) as jumlah')
            ->groupBy('peminjaman.buku_id')
            ->orderByDesc('jumlah')
            ->value('jumlah') ?? 0);
        $rataRata = $totalJudul > 0 ? round($totalPinjam / $totalJudul, 1) : 0.0;

        return [
            ['label' => 'Judul Dipinjam', 'nilai' => number_format($totalJudul, 0, ',', '.'), 'aksen' => 'indigo'],
            ['label' => 'Total Transaksi Pinjam', 'nilai' => number_format($totalPinjam, 0, ',', '.'), 'aksen' => 'emerald'],
            ['label' => 'Pinjaman Tertinggi', 'nilai' => number_format($tertinggi, 0, ',', '.').'x', 'aksen' => 'amber'],
            ['label' => 'Rata-rata / Judul', 'nilai' => number_format($rataRata, 1, ',', '.').'x', 'aksen' => 'slate'],
        ];
    }

    /**
     * @param  array{jenis:string, dari:string, sampai:string, kategori:string, status:string}  $filter
     */
    private function queryPeminjamanAktif(array $filter): Builder
    {
        $hariIni = today()->toDateString();

        return Peminjaman::query()
            ->aktif()
            ->with([
                'buku.kategoriBuku',
                'eksemplar',
                'anggota.mahasiswa',
                'anggota.dosen',
                'anggota.pegawai',
            ])
            ->whereDate('tanggal_pinjam', '>=', $filter['dari'])
            ->whereDate('tanggal_pinjam', '<=', $filter['sampai'])
            ->when($filter['kategori'] !== '', fn (Builder $q) => $q->whereHas(
                'buku',
                fn (Builder $buku) => $this->terapkanFilterKategoriBuku($buku, $filter['kategori']),
            ))
            ->when($filter['status'] === 'terlambat', fn (Builder $q) => $q->whereDate('jatuh_tempo', '<', $hariIni))
            ->when($filter['status'] === 'belum_jatuh_tempo', fn (Builder $q) => $q->whereDate('jatuh_tempo', '>=', $hariIni))
            ->orderBy('jatuh_tempo')
            ->orderBy('id');
    }

    /**
     * @param  array{jenis:string, dari:string, sampai:string, kategori:string, status:string}  $filter
     * @return array<int, array{label:string, nilai:string, aksen:string, keterangan?:string}>
     */
    private function ringkasanPeminjamanAktif(array $filter, PengaturanPerpustakaan $pengaturan): array
    {
        $hariIni = today()->toDateString();
        $totalAktif = 0;
        $terlambat = 0;
        $estimasiDenda = 0.0;

        $this->queryPeminjamanAktif($filter)
            ->reorder()
            ->setEagerLoads([])
            ->chunkById(500, function (Collection $daftar) use ($hariIni, $pengaturan, &$totalAktif, &$terlambat, &$estimasiDenda): void {
                foreach ($daftar as $item) {
                    $totalAktif++;
                    if ($item->jatuh_tempo !== null && $item->jatuh_tempo->toDateString() < $hariIni) {
                        $terlambat++;
                        $estimasiDenda += $this->hitungDendaBerjalan($item, $pengaturan);
                    }
                }
            });

        $tepatWaktu = max(0, $totalAktif - $terlambat);

        return [
            ['label' => 'Total Pinjaman Aktif', 'nilai' => number_format($totalAktif, 0, ',', '.'), 'aksen' => 'indigo'],
            ['label' => 'Belum Jatuh Tempo', 'nilai' => number_format($tepatWaktu, 0, ',', '.'), 'aksen' => 'emerald'],
            ['label' => 'Sudah Terlambat', 'nilai' => number_format($terlambat, 0, ',', '.'), 'aksen' => 'rose'],
            ['label' => 'Estimasi Denda Berjalan', 'nilai' => 'Rp '.number_format($estimasiDenda, 0, ',', '.'), 'aksen' => 'amber'],
        ];
    }

    /**
     * @param  array{jenis:string, dari:string, sampai:string, kategori:string, status:string}  $filter
     */
    private function queryKeterlambatan(array $filter): Builder
    {
        $hariIni = today()->toDateString();

        return Peminjaman::query()
            ->with([
                'buku.kategoriBuku',
                'eksemplar',
                'anggota.mahasiswa',
                'anggota.dosen',
                'anggota.pegawai',
            ])
            ->whereDate('jatuh_tempo', '>=', $filter['dari'])
            ->whereDate('jatuh_tempo', '<=', $filter['sampai'])
            ->when($filter['kategori'] !== '', fn (Builder $q) => $q->whereHas(
                'buku',
                fn (Builder $buku) => $this->terapkanFilterKategoriBuku($buku, $filter['kategori']),
            ))
            ->when($filter['status'] === 'aktif_terlambat', function (Builder $q) use ($hariIni): void {
                $q->where('status', 'dipinjam')->whereDate('jatuh_tempo', '<', $hariIni);
            })
            ->when($filter['status'] === 'belum_lunas', function (Builder $q): void {
                $q->where('denda', '>', 0)
                    ->where('denda_dibebaskan', false)
                    ->whereColumn('denda_dibayar', '<', 'denda');
            })
            ->when(! in_array($filter['status'], ['aktif_terlambat', 'belum_lunas'], true), function (Builder $q) use ($hariIni): void {
                $q->where(function (Builder $sub) use ($hariIni): void {
                    $sub->where(function (Builder $aktif) use ($hariIni): void {
                        $aktif->where('status', 'dipinjam')->whereDate('jatuh_tempo', '<', $hariIni);
                    })->orWhere(function (Builder $denda): void {
                        $denda->where('denda', '>', 0)
                            ->where('denda_dibebaskan', false)
                            ->whereColumn('denda_dibayar', '<', 'denda');
                    });
                });
            })
            ->orderBy('jatuh_tempo')
            ->orderBy('id');
    }

    /**
     * @param  array{jenis:string, dari:string, sampai:string, kategori:string, status:string}  $filter
     * @return array<int, array{label:string, nilai:string, aksen:string, keterangan?:string}>
     */
    private function ringkasanKeterlambatan(array $filter, PengaturanPerpustakaan $pengaturan): array
    {
        $totalKasus = 0;
        $aktifTerlambat = 0;
        $totalDendaBerjalan = 0.0;
        $totalBelumLunas = 0.0;

        $this->queryKeterlambatan($filter)
            ->reorder()
            ->setEagerLoads([])
            ->chunkById(500, function (Collection $daftar) use ($pengaturan, &$totalKasus, &$aktifTerlambat, &$totalDendaBerjalan, &$totalBelumLunas): void {
                foreach ($daftar as $item) {
                    $totalKasus++;
                    if ($item->status === 'dipinjam') {
                        $aktifTerlambat++;
                        $totalDendaBerjalan += $this->hitungDendaBerjalan($item, $pengaturan);
                    }
                    $totalBelumLunas += $item->sisa_denda;
                }
            });

        return [
            ['label' => 'Total Keterlambatan', 'nilai' => number_format($totalKasus, 0, ',', '.'), 'aksen' => 'indigo'],
            ['label' => 'Aktif Lewat Jatuh Tempo', 'nilai' => number_format($aktifTerlambat, 0, ',', '.'), 'aksen' => 'amber'],
            ['label' => 'Total Denda Berjalan', 'nilai' => 'Rp '.number_format($totalDendaBerjalan, 0, ',', '.'), 'aksen' => 'rose'],
            ['label' => 'Total Denda Belum Lunas', 'nilai' => 'Rp '.number_format($totalBelumLunas, 0, ',', '.'), 'aksen' => 'rose'],
        ];
    }

    /**
     * @param  array{jenis:string, dari:string, sampai:string, kategori:string, status:string}  $filter
     * @return array{ringkasan:array<int, array{label:string, nilai:string, aksen:string}>, data:Collection<int, array{periode:string, label:string, pinjam:int, kembali:int, terlambat:int, perpanjangan:int}>, pengaturan:PengaturanPerpustakaan}
     */
    private function dataSirkulasiBulanan(array $filter): array
    {
        $hasil = $this->hitungSirkulasiBulanan($filter);

        return [
            'ringkasan' => [
                ['label' => 'Total Pinjam', 'nilai' => number_format($hasil['total']['pinjam'], 0, ',', '.'), 'aksen' => 'indigo'],
                ['label' => 'Total Kembali', 'nilai' => number_format($hasil['total']['kembali'], 0, ',', '.'), 'aksen' => 'emerald'],
                ['label' => 'Total Terlambat', 'nilai' => number_format($hasil['total']['terlambat'], 0, ',', '.'), 'aksen' => 'rose'],
                ['label' => 'Total Perpanjangan', 'nilai' => number_format($hasil['total']['perpanjangan'], 0, ',', '.'), 'aksen' => 'amber'],
            ],
            'data' => $hasil['baris'],
            'pengaturan' => PengaturanPerpustakaan::aktif(),
        ];
    }

    /**
     * Agregasi sirkulasi per bulan yang kompatibel dengan SQLite & MySQL/MariaDB menggunakan chunkById.
     *
     * @param  array{jenis:string, dari:string, sampai:string, kategori:string, status:string}  $filter
     * @return array{baris:Collection<int, array{periode:string, label:string, pinjam:int, kembali:int, terlambat:int, perpanjangan:int}>, total:array{pinjam:int, kembali:int, terlambat:int, perpanjangan:int}}
     */
    private function hitungSirkulasiBulanan(array $filter): array
    {
        $rekap = [];
        $tambahBulan = function (string $periode) use (&$rekap): void {
            if (! isset($rekap[$periode])) {
                $rekap[$periode] = [
                    'periode' => $periode,
                    'label' => $this->labelBulan($periode),
                    'pinjam' => 0,
                    'kembali' => 0,
                    'terlambat' => 0,
                    'perpanjangan' => 0,
                ];
            }
        };

        $dasar = fn (): Builder => Peminjaman::query()
            ->when($filter['kategori'] !== '', fn (Builder $q) => $q->whereHas(
                'buku',
                fn (Builder $buku) => $this->terapkanFilterKategoriBuku($buku, $filter['kategori']),
            ));

        // 1. Peminjaman berdasarkan tanggal_pinjam.
        $dasar()
            ->select(['id', 'tanggal_pinjam'])
            ->whereDate('tanggal_pinjam', '>=', $filter['dari'])
            ->whereDate('tanggal_pinjam', '<=', $filter['sampai'])
            ->chunkById(500, function (Collection $daftar) use (&$rekap, $tambahBulan): void {
                foreach ($daftar as $item) {
                    if ($item->tanggal_pinjam === null) {
                        continue;
                    }
                    $periode = $item->tanggal_pinjam->format('Y-m');
                    $tambahBulan($periode);
                    $rekap[$periode]['pinjam']++;
                }
            });

        // 2. Pengembalian dan keterlambatan pengembalian berdasarkan tanggal_kembali.
        $dasar()
            ->select(['id', 'tanggal_kembali', 'jatuh_tempo'])
            ->where('status', 'dikembalikan')
            ->whereNotNull('tanggal_kembali')
            ->whereDate('tanggal_kembali', '>=', $filter['dari'])
            ->whereDate('tanggal_kembali', '<=', $filter['sampai'])
            ->chunkById(500, function (Collection $daftar) use (&$rekap, $tambahBulan): void {
                foreach ($daftar as $item) {
                    if ($item->tanggal_kembali === null) {
                        continue;
                    }
                    $periode = $item->tanggal_kembali->format('Y-m');
                    $tambahBulan($periode);
                    $rekap[$periode]['kembali']++;

                    if ($item->jatuh_tempo !== null && $item->tanggal_kembali->gt($item->jatuh_tempo)) {
                        $rekap[$periode]['terlambat']++;
                    }
                }
            });

        // 3. Peminjaman aktif yang sudah lewat jatuh tempo pada periode ini.
        $hariIni = today()->toDateString();
        $dasar()
            ->select(['id', 'jatuh_tempo'])
            ->where('status', 'dipinjam')
            ->whereDate('jatuh_tempo', '<', $hariIni)
            ->whereDate('jatuh_tempo', '>=', $filter['dari'])
            ->whereDate('jatuh_tempo', '<=', $filter['sampai'])
            ->chunkById(500, function (Collection $daftar) use (&$rekap, $tambahBulan): void {
                foreach ($daftar as $item) {
                    if ($item->jatuh_tempo === null) {
                        continue;
                    }
                    $periode = $item->jatuh_tempo->format('Y-m');
                    $tambahBulan($periode);
                    $rekap[$periode]['terlambat']++;
                }
            });

        // 4. Perpanjangan berdasarkan tanggal_perpanjangan_terakhir (fallback tanggal_pinjam).
        $dasar()
            ->select(['id', 'jumlah_perpanjangan', 'tanggal_perpanjangan_terakhir', 'tanggal_pinjam'])
            ->where('jumlah_perpanjangan', '>', 0)
            ->where(function (Builder $q) use ($filter): void {
                $q->where(function (Builder $sub) use ($filter): void {
                    $sub->whereNotNull('tanggal_perpanjangan_terakhir')
                        ->whereDate('tanggal_perpanjangan_terakhir', '>=', $filter['dari'])
                        ->whereDate('tanggal_perpanjangan_terakhir', '<=', $filter['sampai']);
                })->orWhere(function (Builder $sub) use ($filter): void {
                    $sub->whereNull('tanggal_perpanjangan_terakhir')
                        ->whereDate('tanggal_pinjam', '>=', $filter['dari'])
                        ->whereDate('tanggal_pinjam', '<=', $filter['sampai']);
                });
            })
            ->chunkById(500, function (Collection $daftar) use (&$rekap, $tambahBulan): void {
                foreach ($daftar as $item) {
                    $tanggal = $item->tanggal_perpanjangan_terakhir ?? $item->tanggal_pinjam;
                    if ($tanggal === null) {
                        continue;
                    }
                    $periode = $tanggal->format('Y-m');
                    $tambahBulan($periode);
                    $rekap[$periode]['perpanjangan'] += (int) $item->jumlah_perpanjangan;
                }
            });

        ksort($rekap);

        $baris = collect(array_values($rekap));

        return [
            'baris' => $baris,
            'total' => [
                'pinjam' => (int) $baris->sum('pinjam'),
                'kembali' => (int) $baris->sum('kembali'),
                'terlambat' => (int) $baris->sum('terlambat'),
                'perpanjangan' => (int) $baris->sum('perpanjangan'),
            ],
        ];
    }

    /**
     * @param  array{jenis:string, dari:string, sampai:string, kategori:string, status:string}  $filter
     */
    private function queryPeminjamanBerdendaPeriode(array $filter): Builder
    {
        return Peminjaman::query()
            ->berdenda()
            ->where(function (Builder $q) use ($filter): void {
                $q->where(function (Builder $sub) use ($filter): void {
                    $sub->whereNotNull('tanggal_kembali')
                        ->whereDate('tanggal_kembali', '>=', $filter['dari'])
                        ->whereDate('tanggal_kembali', '<=', $filter['sampai']);
                })->orWhere(function (Builder $sub) use ($filter): void {
                    $sub->whereNull('tanggal_kembali')
                        ->whereDate('jatuh_tempo', '>=', $filter['dari'])
                        ->whereDate('jatuh_tempo', '<=', $filter['sampai']);
                });
            })
            ->when($filter['kategori'] !== '', fn (Builder $q) => $q->whereHas(
                'buku',
                fn (Builder $buku) => $this->terapkanFilterKategoriBuku($buku, $filter['kategori']),
            ));
    }

    /**
     * @param  array{jenis:string, dari:string, sampai:string, kategori:string, status:string}  $filter
     */
    private function queryPembayaranDenda(array $filter): Builder
    {
        $metodeValid = array_keys(PembayaranDendaPerpustakaan::METODE);

        return PembayaranDendaPerpustakaan::query()
            ->with([
                'anggota.mahasiswa',
                'anggota.dosen',
                'anggota.pegawai',
                'peminjaman.buku.kategoriBuku',
                'penerima',
            ])
            ->whereDate('tanggal_bayar', '>=', $filter['dari'])
            ->whereDate('tanggal_bayar', '<=', $filter['sampai'])
            ->when($filter['kategori'] !== '', fn (Builder $q) => $q->whereHas(
                'peminjaman.buku',
                fn (Builder $buku) => $this->terapkanFilterKategoriBuku($buku, $filter['kategori']),
            ))
            ->when(in_array($filter['status'], $metodeValid, true), fn (Builder $q) => $q->where('metode', $filter['status']))
            ->orderByDesc('tanggal_bayar')
            ->orderByDesc('id');
    }

    /**
     * @param  array{jenis:string, dari:string, sampai:string, kategori:string, status:string}  $filter
     * @return array<int, array{label:string, nilai:string, aksen:string, keterangan?:string}>
     */
    private function ringkasanDendaKartu(array $filter): array
    {
        $rekap = $this->hitungRekapDenda($filter);

        return [
            ['label' => 'Total Denda', 'nilai' => 'Rp '.number_format($rekap['total_denda'], 0, ',', '.'), 'aksen' => 'indigo'],
            ['label' => 'Denda Dibayar', 'nilai' => 'Rp '.number_format($rekap['dibayar'], 0, ',', '.'), 'aksen' => 'emerald', 'keterangan' => number_format($rekap['jumlah_transaksi_bayar'], 0, ',', '.').' transaksi'],
            ['label' => 'Denda Dibebaskan', 'nilai' => 'Rp '.number_format($rekap['dibebaskan'], 0, ',', '.'), 'aksen' => 'slate'],
            ['label' => 'Denda Belum Lunas', 'nilai' => 'Rp '.number_format($rekap['belum_lunas'], 0, ',', '.'), 'aksen' => 'rose'],
        ];
    }

    private function terapkanFilterKategoriBuku(Builder $query, string $kategori): void
    {
        if (ctype_digit($kategori)) {
            $query->where('kategori_buku_id', (int) $kategori);
        } else {
            $query->where('kategori', $kategori);
        }
    }

    private function labelBulan(string $periode): string
    {
        [$tahun, $bulan] = array_pad(explode('-', $periode), 2, '01');
        $nama = self::NAMA_BULAN[(int) $bulan] ?? $bulan;

        return $nama.' '.$tahun;
    }

    private function amanUntukCsv(mixed $nilai): string
    {
        $teks = (string) ($nilai ?? '');

        if ($teks !== '' && in_array($teks[0], ['=', '+', '-', '@'], true)) {
            return "'".$teks;
        }

        return $teks;
    }
}
