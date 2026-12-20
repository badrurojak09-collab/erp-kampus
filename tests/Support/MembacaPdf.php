<?php

namespace Tests\Support;

use Illuminate\Testing\TestResponse;

trait MembacaPdf
{
    protected function assertBerkasPdf(TestResponse $respons, bool $unduh = false): string
    {
        $respons->assertOk();
        $this->assertSame('application/pdf', $respons->headers->get('Content-Type'));

        $isi = (string) $respons->getContent();
        $this->assertStringStartsWith('%PDF', $isi);

        $disposisi = (string) $respons->headers->get('Content-Disposition');
        $this->assertStringStartsWith($unduh ? 'attachment;' : 'inline;', $disposisi);

        return $isi;
    }

    protected function teksPdf(string $isi): string
    {
        $teks = str_replace("\0", '', $isi);

        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $isi, $cocok)) {
            foreach ($cocok[1] as $stream) {
                $hasil = @gzuncompress($stream);
                if ($hasil !== false) {
                    $teks .= "\n".str_replace("\0", '', $hasil);
                }
            }
        }

        return $teks;
    }
}
