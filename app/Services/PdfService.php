<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;

class PdfService
{
    /**
     * Render view cetak menjadi PDF dengan kop, CSS aplikasi, dan nomor halaman.
     *
     * @param  array<string, mixed>  $data
     */
    public function render(string $view, array $data = [], string $namaBerkas = 'dokumen.pdf', bool $unduh = false): Response
    {
        $data['pdf'] = true;

        $html = view($view, $data)->render();
        $css = $this->cssAplikasi();

        if ($css !== '') {
            $html = str_replace('</head>', '<style>'.$css.'</style></head>', $html);
        }

        $options = new Options;
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('chroot', [base_path(), public_path()]);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('Helvetica');
        $canvas->page_text(
            $canvas->get_width() - 150,
            $canvas->get_height() - 28,
            'Halaman {PAGE_NUM} dari {PAGE_COUNT}',
            $font,
            9,
            [0.35, 0.35, 0.35],
        );

        $disposisi = $unduh ? 'attachment' : 'inline';

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposisi.'; filename="'.$namaBerkas.'"',
        ]);
    }

    private function cssAplikasi(): string
    {
        $manifestPath = public_path('build/manifest.json');

        if (! is_file($manifestPath)) {
            return '';
        }

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $berkas = $manifest['resources/css/app.css']['file'] ?? null;

        if (! is_string($berkas)) {
            return '';
        }

        $path = public_path('build/'.$berkas);

        return is_file($path) ? (string) file_get_contents($path) : '';
    }
}
