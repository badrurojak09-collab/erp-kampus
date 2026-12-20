<?php

namespace App\Services;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;

class QrCodeService
{
    /**
     * Render QR code sebagai SVG langsung dari matriks encoder, tanpa
     * bergantung pada ekstensi tambahan yang belum tentu aktif di shared hosting.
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

        return '<svg xmlns="http://www.w3.org/2000/svg" width="'.$ukuran.'" height="'.$ukuran.'"'
            .' viewBox="0 0 '.$total.' '.$total.'" shape-rendering="crispEdges">'
            .'<rect width="'.$total.'" height="'.$total.'" fill="#ffffff"/>'
            .'<path d="'.$path.'" fill="#000000"/>'
            .'</svg>';
    }

    /**
     * Data URI SVG; mengembalikan null bila QR gagal dibuat agar cetak/PDF tetap jalan.
     */
    public function dataUri(string $isi, int $ukuran = 220): ?string
    {
        try {
            return 'data:image/svg+xml;base64,'.base64_encode($this->svg($isi, $ukuran));
        } catch (\Throwable) {
            return null;
        }
    }
}
