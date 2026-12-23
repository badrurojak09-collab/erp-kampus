<?php

namespace App\Services;

use App\Models\MahasiswaPindahan;
use App\Models\PindahanKonversi;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use App\Models\User;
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

class PindahanLaporanService
{
    /**
     * @var array<int, string>
     */
    private const HEADER_REKAP = [
        'No',
        'Nama',
        'NIM Baru',
        'Program Studi',
        'Kampus Asal',
        'Program Studi Asal',
        'Status',
        'Tanggal SK',
        'Nomor SK',
        'Jumlah Baris Konversi',
        'Total SKS Diakui',
        'Tahun Akademik Masuk',
    ];

    /**
     * @var array<int, string>
     */
    private const HEADER_KONVERSI = [
        'No',
        'Kode MK Asal',
        'Mata Kuliah Asal',
        'SKS Asal',
        'Nilai Asal',
        'Nilai Angka Asal',
        'Kode MK Tujuan',
        'Mata Kuliah Tujuan',
        'SKS Diakui',
        'Nilai Huruf',
        'Nilai Angka',
        'Status',
        'Keterangan',
        'Catatan Penolakan',
    ];

    /**
     * @param  array<string, mixed>  $input
     * @return array{tahun_akademik_id:int|null, prodi_id:int|null, status:string|null, tanggal_sk_dari:string|null, tanggal_sk_sampai:string|null}
     */
    public function normalisasiFilter(array $input, User $pengguna): array
    {
        $nilaiTa = $input['tahun_akademik_id'] ?? null;
        $tahunAkademikId = ($nilaiTa !== null && $nilaiTa !== '' && (int) $nilaiTa > 0)
            ? (int) $nilaiTa
            : null;

        if ($pengguna->isOperatorProdi() && ! $pengguna->isAdminAkademik()) {
            $prodiId = $pengguna->prodi_id ?? 0;
        } else {
            $nilaiProdi = $input['prodi_id'] ?? null;
            $prodiId = ($nilaiProdi !== null && $nilaiProdi !== '' && (int) $nilaiProdi > 0)
                ? (int) $nilaiProdi
                : null;
        }

        $status = $input['status'] ?? null;
        $status = is_string($status) && array_key_exists($status, MahasiswaPindahan::STATUS)
            ? $status
            : null;

        return [
            'tahun_akademik_id' => $tahunAkademikId,
            'prodi_id' => $prodiId,
            'status' => $status,
            'tanggal_sk_dari' => $this->normalisasiTanggal($input['tanggal_sk_dari'] ?? null),
            'tanggal_sk_sampai' => $this->normalisasiTanggal($input['tanggal_sk_sampai'] ?? null),
        ];
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return Builder<MahasiswaPindahan>
     */
    public function query(array $filter): Builder
    {
        return MahasiswaPindahan::query()
            ->with(['prodi', 'mahasiswa', 'tahunAkademik'])
            ->withCount('konversi')
            ->when($filter['tahun_akademik_id'] !== null, fn (Builder $query) => $query->where('tahun_akademik_id', $filter['tahun_akademik_id']))
            ->when($filter['prodi_id'] !== null, fn (Builder $query) => $query->where('prodi_id', $filter['prodi_id']))
            ->when($filter['status'] !== null, fn (Builder $query) => $query->where('status', $filter['status']))
            ->when($filter['tanggal_sk_dari'] !== null, fn (Builder $query) => $query->whereDate('tanggal_sk', '>=', $filter['tanggal_sk_dari']))
            ->when($filter['tanggal_sk_sampai'] !== null, fn (Builder $query) => $query->whereDate('tanggal_sk', '<=', $filter['tanggal_sk_sampai']))
            ->orderByDesc('tanggal_sk')
            ->orderByDesc('id');
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return array{pengajuan:Collection<int, MahasiswaPindahan>, ringkasan:array<string, mixed>}
     */
    public function susunLaporan(array $filter): array
    {
        $pengajuan = $this->query($filter)->get();

        $perStatus = [];
        foreach (array_keys(MahasiswaPindahan::STATUS) as $status) {
            $perStatus[$status] = $pengajuan->where('status', $status)->count();
        }

        return [
            'pengajuan' => $pengajuan,
            'ringkasan' => [
                'total_pengajuan' => $pengajuan->count(),
                'per_status' => $perStatus,
                'jumlah_mahasiswa_disetujui' => $pengajuan
                    ->where('status', 'disetujui')
                    ->whereNotNull('mahasiswa_id')
                    ->count(),
                'total_sks_diakui' => (int) $pengajuan->sum('total_sks_diakui'),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filter
     */
    public function teksFilter(array $filter): string
    {
        $bagian = [];

        if ($filter['tahun_akademik_id'] !== null) {
            $tahun = TahunAkademik::query()->find($filter['tahun_akademik_id']);
            $bagian[] = 'Tahun Akademik: '.($tahun?->label ?? $filter['tahun_akademik_id']);
        }

        if ($filter['prodi_id'] !== null) {
            $prodi = Prodi::query()->find($filter['prodi_id']);
            $bagian[] = 'Prodi: '.($prodi?->nama ?? $filter['prodi_id']);
        }

        if ($filter['status'] !== null) {
            $bagian[] = 'Status: '.(MahasiswaPindahan::STATUS[$filter['status']] ?? $filter['status']);
        }

        if ($filter['tanggal_sk_dari'] !== null || $filter['tanggal_sk_sampai'] !== null) {
            $bagian[] = 'Tanggal SK: '.($filter['tanggal_sk_dari'] ?? 'awal').' s.d. '.($filter['tanggal_sk_sampai'] ?? 'akhir');
        }

        return $bagian !== [] ? implode(' · ', $bagian) : 'Semua data pengajuan mahasiswa pindahan.';
    }

    public function namaBerkasRekap(string $ekstensi): string
    {
        return 'rekap-pindahan-'.now()->format('Ymd').'.'.$ekstensi;
    }

    public function namaBerkasKonversi(MahasiswaPindahan $pindahan, string $ekstensi): string
    {
        $nim = preg_replace('/[^A-Za-z0-9_-]+/', '-', trim((string) $pindahan->nim_asal));
        $nim = trim((string) $nim, '-');
        $nim = $nim !== '' ? $nim : 'pengajuan-'.$pindahan->id;

        return 'konversi-'.$nim.'-'.now()->format('Ymd').'.'.$ekstensi;
    }

    /**
     * @param  array<string, mixed>  $filter
     */
    public function eksporRekapXlsx(array $filter): BinaryFileResponse
    {
        $hasil = $this->susunLaporan($filter);
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx-pindahan-');
        $writer = new XlsxWriter(new XlsxWriterOptions);
        $writer->openToFile($tmp);
        $writer->getCurrentSheet()->setName('Rekap Pindahan');

        foreach ([1 => 6, 2 => 28, 3 => 18, 4 => 26, 5 => 30, 6 => 24, 7 => 16, 8 => 14, 9 => 24, 10 => 12, 11 => 14, 12 => 22] as $kolom => $lebar) {
            $writer->getCurrentSheet()->setColumnWidth((float) $lebar, $kolom);
        }

        $headerStyle = (new Style)
            ->setFontBold()
            ->setFontColor(Color::rgb(31, 42, 34))
            ->setBackgroundColor(Color::toARGB('E2ECE3'))
            ->setCellAlignment(CellAlignment::CENTER);

        $writer->addRow(new Row(array_map(
            fn (string $teks) => new StringCell($teks, $headerStyle),
            self::HEADER_REKAP,
        )));

        foreach ($hasil['pengajuan'] as $indeks => $pindahan) {
            $writer->addRow($this->barisRekap($indeks + 1, $pindahan));
        }

        $writer->close();

        return response()->download($tmp, $this->namaBerkasRekap('xlsx'), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * @param  array<string, mixed>  $filter
     */
    public function eksporRekapCsv(array $filter): BinaryFileResponse
    {
        $hasil = $this->susunLaporan($filter);
        $tmp = tempnam(sys_get_temp_dir(), 'csv-pindahan-');
        $options = new CsvWriterOptions;
        $options->FIELD_DELIMITER = ';';
        $options->SHOULD_ADD_BOM = true;

        $writer = new CsvWriter($options);
        $writer->openToFile($tmp);
        $writer->addRow(Row::fromValues(self::HEADER_REKAP));

        foreach ($hasil['pengajuan'] as $indeks => $pindahan) {
            $writer->addRow($this->barisRekapCsv($indeks + 1, $pindahan));
        }

        $writer->close();

        return response()->download($tmp, $this->namaBerkasRekap('csv'), [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ])->deleteFileAfterSend(true);
    }

    public function eksporKonversiXlsx(MahasiswaPindahan $pindahan): BinaryFileResponse
    {
        $daftar = $pindahan->konversi()->with('mataKuliah')->orderBy('id')->get();
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx-konversi-');
        $writer = new XlsxWriter(new XlsxWriterOptions);
        $writer->openToFile($tmp);
        $writer->getCurrentSheet()->setName('Konversi Pindahan');

        foreach ([1 => 6, 2 => 14, 3 => 30, 4 => 10, 5 => 10, 6 => 12, 7 => 14, 8 => 30, 9 => 11, 10 => 10, 11 => 10, 12 => 14, 13 => 28, 14 => 28] as $kolom => $lebar) {
            $writer->getCurrentSheet()->setColumnWidth((float) $lebar, $kolom);
        }

        $headerStyle = (new Style)
            ->setFontBold()
            ->setFontColor(Color::rgb(31, 42, 34))
            ->setBackgroundColor(Color::toARGB('E2ECE3'))
            ->setCellAlignment(CellAlignment::CENTER);

        $writer->addRow(new Row(array_map(
            fn (string $teks) => new StringCell($teks, $headerStyle),
            self::HEADER_KONVERSI,
        )));

        foreach ($daftar as $indeks => $konversi) {
            $writer->addRow($this->barisKonversi($indeks + 1, $konversi));
        }

        $writer->close();

        return response()->download($tmp, $this->namaBerkasKonversi($pindahan, 'xlsx'), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function eksporKonversiCsv(MahasiswaPindahan $pindahan): BinaryFileResponse
    {
        $daftar = $pindahan->konversi()->with('mataKuliah')->orderBy('id')->get();
        $tmp = tempnam(sys_get_temp_dir(), 'csv-konversi-');
        $options = new CsvWriterOptions;
        $options->FIELD_DELIMITER = ';';
        $options->SHOULD_ADD_BOM = true;

        $writer = new CsvWriter($options);
        $writer->openToFile($tmp);
        $writer->addRow(Row::fromValues(self::HEADER_KONVERSI));

        foreach ($daftar as $indeks => $konversi) {
            $writer->addRow($this->barisKonversiCsv($indeks + 1, $konversi));
        }

        $writer->close();

        return response()->download($tmp, $this->namaBerkasKonversi($pindahan, 'csv'), [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ])->deleteFileAfterSend(true);
    }

    private function barisRekap(int $nomor, MahasiswaPindahan $pindahan): Row
    {
        return new Row([
            new NumericCell($nomor, null),
            new StringCell((string) $pindahan->nama, null),
            new StringCell((string) ($pindahan->mahasiswa?->nim ?? '-'), null),
            new StringCell((string) ($pindahan->prodi?->nama ?? '-'), null),
            new StringCell((string) $pindahan->perguruan_tinggi_asal, null),
            new StringCell((string) $pindahan->prodi_asal, null),
            new StringCell($pindahan->label_status, null),
            new StringCell($pindahan->tanggal_sk?->format('d/m/Y') ?? '-', null),
            new StringCell((string) ($pindahan->nomor_sk ?: '-'), null),
            new NumericCell((int) ($pindahan->konversi_count ?? 0), null),
            new NumericCell((int) $pindahan->total_sks_diakui, null),
            new StringCell((string) ($pindahan->tahunAkademik?->label ?? '-'), null),
        ]);
    }

    private function barisRekapCsv(int $nomor, MahasiswaPindahan $pindahan): Row
    {
        return Row::fromValues(array_map(fn ($nilai) => $this->amanCsv($nilai), [
            $nomor,
            $pindahan->nama,
            $pindahan->mahasiswa?->nim ?? '-',
            $pindahan->prodi?->nama ?? '-',
            $pindahan->perguruan_tinggi_asal,
            $pindahan->prodi_asal,
            $pindahan->label_status,
            $pindahan->tanggal_sk?->format('d/m/Y') ?? '-',
            $pindahan->nomor_sk ?: '-',
            (int) ($pindahan->konversi_count ?? 0),
            (int) $pindahan->total_sks_diakui,
            $pindahan->tahunAkademik?->label ?? '-',
        ]));
    }

    private function barisKonversi(int $nomor, PindahanKonversi $konversi): Row
    {
        return new Row([
            new NumericCell($nomor, null),
            new StringCell((string) ($konversi->kode_mk_asal ?? '-'), null),
            new StringCell((string) $konversi->mata_kuliah_asal, null),
            new NumericCell((int) $konversi->sks_asal, null),
            new StringCell((string) ($konversi->nilai_asal ?? '-'), null),
            $konversi->nilai_angka_asal !== null ? new NumericCell((float) $konversi->nilai_angka_asal, null) : new StringCell('-', null),
            new StringCell((string) ($konversi->mataKuliah?->kode ?? '-'), null),
            new StringCell((string) ($konversi->mataKuliah?->nama ?? 'Belum dipetakan'), null),
            new NumericCell((int) $konversi->sks_diakui, null),
            new StringCell((string) ($konversi->nilai_huruf ?? '-'), null),
            $konversi->nilai_angka !== null ? new NumericCell((float) $konversi->nilai_angka, null) : new StringCell('-', null),
            new StringCell($konversi->label_status, null),
            new StringCell((string) ($konversi->keterangan ?? '-'), null),
            new StringCell((string) ($konversi->catatan_penolakan ?? '-'), null),
        ]);
    }

    private function barisKonversiCsv(int $nomor, PindahanKonversi $konversi): Row
    {
        return Row::fromValues(array_map(fn ($nilai) => $this->amanCsv($nilai), [
            $nomor,
            $konversi->kode_mk_asal ?? '-',
            $konversi->mata_kuliah_asal,
            (int) $konversi->sks_asal,
            $konversi->nilai_asal ?? '-',
            $konversi->nilai_angka_asal ?? '-',
            $konversi->mataKuliah?->kode ?? '-',
            $konversi->mataKuliah?->nama ?? 'Belum dipetakan',
            (int) $konversi->sks_diakui,
            $konversi->nilai_huruf ?? '-',
            $konversi->nilai_angka ?? '-',
            $konversi->label_status,
            $konversi->keterangan ?? '-',
            $konversi->catatan_penolakan ?? '-',
        ]));
    }

    private function amanCsv(mixed $nilai): string
    {
        $teks = (string) ($nilai ?? '');

        if ($teks !== '' && in_array($teks[0], ['=', '+', '-', '@'], true)) {
            return "'".$teks;
        }

        return $teks;
    }

    private function normalisasiTanggal(mixed $nilai): ?string
    {
        if ($nilai === null || trim((string) $nilai) === '') {
            return null;
        }

        try {
            return Carbon::parse((string) $nilai)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
