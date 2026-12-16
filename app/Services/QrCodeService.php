<?php

namespace App\Services;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class QrCodeService
{
    public function svg(string $isi, int $ukuran = 220): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($ukuran, 1),
            new SvgImageBackEnd,
        );

        return (new Writer($renderer))->writeString($isi);
    }

    public function dataUri(string $isi, int $ukuran = 220): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($this->svg($isi, $ukuran));
    }
}
