<?php

namespace App\Services;

use App\Models\PengaturanSistem;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;

class PdfService
{
    /**
     * Render view cetak menjadi PDF A4 portrait dengan kop, templat aktif, dan nomor halaman.
     * Semua aset memakai font lokal Dompdf; tidak ada permintaan ke CDN.
     *
     * @param  array<string, mixed>  $data
     */
    public function render(string $view, array $data = [], string $namaBerkas = 'dokumen.pdf', bool $unduh = false): Response
    {
        $data['pdf'] = true;

        $sistem = PengaturanSistem::aktif();
        $dokumen = $data['dokumen'] ?? $sistem->dokumenConfig();
        $data['dokumen'] = $dokumen;

        $html = view($view, $data)->render();

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('chroot', [base_path(), public_path()]);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
        $warna = $this->warnaRgb((string) ($dokumen['gelap'] ?? '#153024'));
        $lebar = $canvas->get_width();
        $tinggi = $canvas->get_height();

        $kakiKiri = trim($sistem->nama_institusi.' · '.($dokumen['footer'] ?? ''));
        if (mb_strlen($kakiKiri) > 110) {
            $kakiKiri = mb_substr($kakiKiri, 0, 107).'...';
        }

        $canvas->page_text(34, $tinggi - 24, $kakiKiri, $font, 7.2, $warna);
        $canvas->page_text(
            $lebar - 130,
            $tinggi - 24,
            'Halaman {PAGE_NUM} dari {PAGE_COUNT}',
            $font,
            7.8,
            $warna,
        );

        $disposisi = $unduh ? 'attachment' : 'inline';

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposisi.'; filename="'.$namaBerkas.'"',
        ]);
    }

    /**
     * @return array{0: float, 1: float, 2: float}
     */
    private function warnaRgb(string $hex): array
    {
        $hex = ltrim(trim($hex), '#');

        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        if (strlen($hex) !== 6 || ! ctype_xdigit($hex)) {
            return [0.10, 0.18, 0.14];
        }

        return [
            hexdec(substr($hex, 0, 2)) / 255,
            hexdec(substr($hex, 2, 2)) / 255,
            hexdec(substr($hex, 4, 2)) / 255,
        ];
    }
}
