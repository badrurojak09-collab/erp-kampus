<?php

namespace App\Services;

use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExcelService
{
    /**
     * Ekspor tabel rapi ke XLSX: header tebal, lebar kolom, dan format angka.
     *
     * @param  array<int, string>  $header
     * @param  array<int, array<int, mixed>>  $baris
     * @param  array<int, float>  $lebarKolom  indeks kolom => lebar
     * @param  array<int, string>  $formatKolom  indeks kolom => format angka Excel
     */
    public function ekspor(
        string $namaBerkas,
        string $namaSheet,
        array $header,
        array $baris,
        array $lebarKolom = [],
        array $formatKolom = [],
    ): BinaryFileResponse {
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx-');
        $writer = new Writer(new Options);
        $writer->openToFile($tmp);

        $sheet = $writer->getCurrentSheet();
        $sheet->setName(mb_substr($namaSheet, 0, 31));

        foreach ($lebarKolom as $kolom => $lebar) {
            $sheet->setColumnWidth((float) $lebar, (int) $kolom);
        }

        $headerStyle = (new Style)
            ->setFontBold()
            ->setFontColor(Color::BLACK)
            ->setBackgroundColor(Color::toARGB('E2E8F0'))
            ->setCellAlignment(CellAlignment::CENTER);

        $writer->addRow(new Row(array_map(
            fn (string $teks) => new StringCell($teks, $headerStyle),
            $header,
        )));

        foreach ($baris as $data) {
            $cells = [];

            foreach (array_values($data) as $indeks => $nilai) {
                if (is_int($nilai) || is_float($nilai)) {
                    $style = isset($formatKolom[$indeks])
                        ? (new Style)->setFormat($formatKolom[$indeks])
                        : null;
                    $cells[] = new NumericCell($nilai, $style);
                } else {
                    $cells[] = new StringCell((string) ($nilai ?? ''), null);
                }
            }

            $writer->addRow(new Row($cells));
        }

        $writer->close();

        return response()->download($tmp, $namaBerkas, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
