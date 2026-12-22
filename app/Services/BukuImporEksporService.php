<?php

namespace App\Services;

use App\Models\Buku;
use App\Models\EksemplarBuku;
use App\Models\KategoriBuku;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\CSV\Options as CsvReaderOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\CSV\Options as CsvWriterOptions;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BukuImporEksporService
{
    /**
     * @var array<int, string>
     */
    public const KOLOM = [
        'judul',
        'pengarang',
        'penerbit',
        'tahun',
        'isbn',
        'edisi',
        'bahasa',
        'kode_kategori',
        'kategori',
        'lokasi_rak',
        'jumlah_salinan',
        'sinopsis',
    ];

    /**
     * @var array<int, string>
     */
    public const HEADER = [
        'Judul',
        'Pengarang',
        'Penerbit',
        'Tahun',
        'ISBN',
        'Edisi',
        'Bahasa',
        'Kode Kategori',
        'Kategori',
        'Lokasi Rak',
        'Jumlah Salinan',
        'Sinopsis',
    ];

    /**
     * @return array<int, array<int, mixed>>
     */
    public function dataEkspor(?string $q = null, ?string $kategori = null): array
    {
        $daftar = Buku::query()
            ->with('kategoriBuku')
            ->cari($q, ['judul', 'pengarang', 'isbn'])
            ->when($kategori !== null && $kategori !== '', function ($query) use ($kategori): void {
                if (ctype_digit($kategori)) {
                    $query->where('kategori_buku_id', (int) $kategori);
                } else {
                    $query->where('kategori', $kategori);
                }
            })
            ->orderBy('judul')
            ->get();

        $baris = [];

        foreach ($daftar as $buku) {
            $baris[] = [
                $buku->judul,
                $buku->pengarang,
                $buku->penerbit ?? '',
                $buku->tahun ?? '',
                $buku->isbn ?? '',
                $buku->edisi ?? '',
                $buku->bahasa ?? 'Indonesia',
                $buku->kategoriBuku?->kode ?? '',
                $buku->kategoriBuku?->nama ?? ($buku->kategori ?? ''),
                $buku->lokasi_rak ?? '',
                $buku->jumlah_salinan,
                $buku->sinopsis ?? '',
            ];
        }

        return $baris;
    }

    public function eksporXlsx(ExcelService $excel, ?string $q = null, ?string $kategori = null): BinaryFileResponse
    {
        return $excel->ekspor(
            'koleksi-buku-'.now()->format('Ymd-His').'.xlsx',
            'Koleksi Buku',
            self::HEADER,
            $this->dataEkspor($q, $kategori),
            [1 => 34, 2 => 24, 3 => 20, 4 => 9, 5 => 20, 6 => 12, 7 => 14, 8 => 15, 9 => 20, 10 => 14, 11 => 14, 12 => 40],
        );
    }

    public function eksporCsv(?string $q = null, ?string $kategori = null): BinaryFileResponse
    {
        return $this->tulisCsv(
            'koleksi-buku-'.now()->format('Ymd-His').'.csv',
            self::KOLOM,
            $this->dataEkspor($q, $kategori),
        );
    }

    public function templatXlsx(ExcelService $excel): BinaryFileResponse
    {
        return $excel->ekspor(
            'templat-impor-buku.xlsx',
            'Templat Buku',
            self::KOLOM,
            [
                [
                    'Pemrograman PHP Modern',
                    'Budi Raharjo',
                    'Informatika',
                    2024,
                    '978-623-000-001-1',
                    'Edisi 2',
                    'Indonesia',
                    '005.133',
                    'Pemrograman Komputer',
                    'Rak A-01',
                    3,
                    'Panduan praktik pemrograman PHP untuk mahasiswa.',
                ],
            ],
            [1 => 30, 2 => 22, 3 => 18, 4 => 10, 5 => 20, 6 => 12, 7 => 14, 8 => 16, 9 => 22, 10 => 14, 11 => 14, 12 => 36],
        );
    }

    public function templatCsv(): BinaryFileResponse
    {
        return $this->tulisCsv(
            'templat-impor-buku.csv',
            self::KOLOM,
            [
                [
                    'Pemrograman PHP Modern',
                    'Budi Raharjo',
                    'Informatika',
                    2024,
                    '978-623-000-001-1',
                    'Edisi 2',
                    'Indonesia',
                    '005.133',
                    'Pemrograman Komputer',
                    'Rak A-01',
                    3,
                    'Panduan praktik pemrograman PHP untuk mahasiswa.',
                ],
            ],
        );
    }

    /**
     * Impor koleksi buku dari berkas XLSX atau CSV menggunakan OpenSpout.
     *
     * @return array{berhasil:int, diperbarui:int, gagal:int, galat:array<int, string>}
     */
    public function impor(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $barisList = match ($ext) {
            'xlsx' => $this->bacaXlsx($file),
            'csv', 'txt' => $this->bacaCsv($file),
            default => throw new RuntimeException('Format berkas harus XLSX atau CSV.'),
        };

        $berhasil = 0;
        $diperbarui = 0;
        $gagal = 0;
        $galat = [];

        foreach ($barisList as $indeks => $baris) {
            $nomorBaris = $indeks + 2;

            $validator = Validator::make($baris, [
                'judul' => ['required', 'string', 'max:200'],
                'pengarang' => ['required', 'string', 'max:150'],
                'penerbit' => ['nullable', 'string', 'max:150'],
                'tahun' => ['nullable', 'integer', 'min:1900', 'max:'.(now()->year + 1)],
                'isbn' => ['nullable', 'string', 'max:20'],
                'edisi' => ['nullable', 'string', 'max:60'],
                'bahasa' => ['nullable', 'string', 'max:40'],
                'kode_kategori' => ['nullable', 'string', 'max:30'],
                'kategori' => ['nullable', 'string', 'max:120'],
                'lokasi_rak' => ['nullable', 'string', 'max:80'],
                'jumlah_salinan' => ['nullable', 'integer', 'min:1', 'max:500'],
                'sinopsis' => ['nullable', 'string', 'max:2000'],
            ]);

            if ($validator->fails()) {
                $gagal++;
                $galat[] = 'Baris '.$nomorBaris.': '.implode(' ', $validator->errors()->all());

                continue;
            }

            $kodeKat = trim((string) ($baris['kode_kategori'] ?? ''));
            $namaKat = trim((string) ($baris['kategori'] ?? ''));
            $kategoriBuku = null;

            if ($kodeKat !== '') {
                $kategoriBuku = KategoriBuku::query()->firstOrCreate(
                    ['kode' => $kodeKat],
                    ['nama' => $namaKat !== '' ? $namaKat : $kodeKat],
                );
            } elseif ($namaKat !== '') {
                $kategoriBuku = KategoriBuku::query()->firstOrCreate(
                    ['nama' => $namaKat],
                    ['kode' => null],
                );
            }

            $isbn = trim((string) ($baris['isbn'] ?? ''));
            $isbn = $isbn !== '' ? $isbn : null;
            $jumlahSalinan = max(1, (int) ($baris['jumlah_salinan'] ?? 1));

            $atribut = [
                'judul' => trim((string) $baris['judul']),
                'pengarang' => trim((string) $baris['pengarang']),
                'penerbit' => $this->kosongKeNull($baris['penerbit'] ?? null),
                'tahun' => isset($baris['tahun']) && $baris['tahun'] !== '' ? (int) $baris['tahun'] : null,
                'isbn' => $isbn,
                'edisi' => $this->kosongKeNull($baris['edisi'] ?? null),
                'bahasa' => $this->kosongKeNull($baris['bahasa'] ?? null) ?? 'Indonesia',
                'kategori_buku_id' => $kategoriBuku?->id,
                'kategori' => $kategoriBuku?->nama ?? ($this->kosongKeNull($baris['kategori'] ?? null)),
                'lokasi_rak' => $this->kosongKeNull($baris['lokasi_rak'] ?? null),
                'sinopsis' => $this->kosongKeNull($baris['sinopsis'] ?? null),
            ];

            $bukuAda = $isbn !== null
                ? Buku::withTrashed()->where('isbn', $isbn)->first()
                : null;

            if ($bukuAda !== null) {
                if ($bukuAda->trashed()) {
                    $bukuAda->restore();
                }

                $bukuAda->update($atribut);
                $diperbarui++;

                continue;
            }

            $atribut['jumlah_salinan'] = $jumlahSalinan;
            $atribut['salinan_tersedia'] = $jumlahSalinan;

            $buku = Buku::create($atribut);
            EksemplarBuku::buatOtomatis($buku, $jumlahSalinan);
            $berhasil++;
        }

        return [
            'berhasil' => $berhasil,
            'diperbarui' => $diperbarui,
            'gagal' => $gagal,
            'galat' => $galat,
        ];
    }

    /**
     * @param  array<int, string>  $header
     * @param  array<int, array<int, mixed>>  $baris
     */
    private function tulisCsv(string $namaBerkas, array $header, array $baris): BinaryFileResponse
    {
        $tmp = tempnam(sys_get_temp_dir(), 'csv-');
        $options = new CsvWriterOptions;
        $options->FIELD_DELIMITER = ';';
        $options->SHOULD_ADD_BOM = true;

        $writer = new CsvWriter($options);
        $writer->openToFile($tmp);
        $writer->addRow(Row::fromValues($header));

        foreach ($baris as $data) {
            $cells = array_map(
                fn ($nilai) => new StringCell($this->amanUntukCsv($nilai), null),
                array_values($data),
            );
            $writer->addRow(new Row($cells));
        }

        $writer->close();

        return response()->download($tmp, $namaBerkas, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ])->deleteFileAfterSend(true);
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function bacaXlsx(UploadedFile $file): array
    {
        $reader = new XlsxReader;
        $reader->open($file->getRealPath());

        $hasil = [];
        $header = null;

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $nilai = array_map(fn ($cell) => trim((string) $cell->getValue()), $row->getCells());

                    if ($header === null) {
                        $header = $this->normalisasiHeader($nilai);

                        continue;
                    }

                    $baris = $this->petakanBaris($header, $nilai);
                    if ($baris !== null) {
                        $hasil[] = $baris;
                    }
                }

                break;
            }
        } finally {
            $reader->close();
        }

        return $hasil;
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function bacaCsv(UploadedFile $file): array
    {
        $isiAwal = (string) file_get_contents($file->getRealPath(), false, null, 0, 2048);
        $pemisah = substr_count($isiAwal, ';') >= substr_count($isiAwal, ',') ? ';' : ',';

        $options = new CsvReaderOptions;
        $options->FIELD_DELIMITER = $pemisah;

        $reader = new CsvReader($options);
        $reader->open($file->getRealPath());

        $hasil = [];
        $header = null;

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $nilai = array_map(fn ($cell) => trim((string) $cell->getValue()), $row->getCells());

                    if ($header === null) {
                        $header = $this->normalisasiHeader($nilai);

                        continue;
                    }

                    $baris = $this->petakanBaris($header, $nilai);
                    if ($baris !== null) {
                        $hasil[] = $baris;
                    }
                }

                break;
            }
        } finally {
            $reader->close();
        }

        return $hasil;
    }

    /**
     * @param  array<int, string>  $header
     * @return array<int, string>
     */
    private function normalisasiHeader(array $header): array
    {
        return array_map(function (string $kolom): string {
            $bersih = strtolower(trim($kolom, "\xEF\xBB\xBF \t\n\r\0\x0B"));

            return str_replace([' ', '-'], '_', $bersih);
        }, $header);
    }

    /**
     * @param  array<int, string>  $header
     * @param  array<int, string>  $nilai
     * @return array<string, string>|null
     */
    private function petakanBaris(array $header, array $nilai): ?array
    {
        if (implode('', array_map('trim', $nilai)) === '') {
            return null;
        }

        $item = [];

        foreach ($header as $i => $kolom) {
            if ($kolom !== '') {
                $item[$kolom] = trim($nilai[$i] ?? '');
            }
        }

        return $item;
    }

    private function kosongKeNull(mixed $nilai): ?string
    {
        $teks = trim((string) ($nilai ?? ''));

        return $teks !== '' ? $teks : null;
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
