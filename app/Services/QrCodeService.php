<?php

namespace App\Services;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;

class QrCodeService
{
    /**
     * Render QR code sebagai SVG langsung dari matriks encoder.
     *
     * Lebar/tinggi atribut disamakan dengan viewBox agar Dompdf tidak
     * menyusutkan QR menjadi kecil.
     */
    public function svg(string $isi, int $ukuran = 220): string
    {
        $matriks = Encoder::encode($isi, ErrorCorrectionLevel::L())->getMatrix();
        $lebar = $matriks->getWidth();
        $tinggi = $matriks->getHeight();
        $margin = 4;
        $total = max($lebar, $tinggi) + ($margin * 2);

        $path = '';

        for ($y = 0; $y < $tinggi; $y++) {
            for ($x = 0; $x < $lebar; $x++) {
                if ($matriks->get($x, $y) === 1) {
                    $path .= 'M'.($x + $margin).' '.($y + $margin).'h1v1h-1z';
                }
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" width="'.$total.'" height="'.$total.'"'
            .' viewBox="0 0 '.$total.' '.$total.'" shape-rendering="crispEdges">'
            .'<rect width="'.$total.'" height="'.$total.'" fill="#ffffff"/>'
            .'<path d="'.$path.'" fill="#000000"/>'
            .'</svg>';
    }

    /**
     * Data URI QR. Jika GD aktif, gunakan PNG agar Dompdf merender
     * ukuran cetak dengan benar. Jika tidak, gunakan SVG dengan
     * viewBox yang sama dengan atribut lebar/tingginya.
     */
    public function dataUri(string $isi, int $ukuran = 220): ?string
    {
        try {
            if (extension_loaded('gd')) {
                $renderer = new GDLibRenderer($ukuran, 4);
                $writer = new Writer($renderer);

                return 'data:image/png;base64,'.base64_encode($writer->writeString($isi));
            }

            return 'data:image/svg+xml;base64,'.base64_encode($this->svg($isi, $ukuran));
        } catch (\Throwable) {
            return null;
        }
    }
}
