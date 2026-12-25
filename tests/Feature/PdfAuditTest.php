<?php

namespace Tests\Feature;

use App\Services\PdfAuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PdfAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_semua_template_dan_dokumen_lulus_audit(): void
    {
        $audit = app(PdfAuditService::class);

        foreach ($audit->targets() as $target) {
            $templates = $target['tipe_template'] === 'keuangan'
                ? $audit->templateKeuanganTersedia()
                : $audit->templateSuratTersedia();

            if ($target['tipe_template'] === 'label') {
                $templates = ['label'];
            }

            foreach ($templates as $template) {
                $suratTemplate = $target['tipe_template'] === 'keuangan' ? 'klasik_resmi' : ($template === 'label' ? 'klasik_resmi' : $template);
                $keuanganTemplate = $target['tipe_template'] === 'keuangan' ? $template : 'klasik_kotak';

                if ($template === 'label') {
                    $suratTemplate = 'klasik_resmi';
                    $keuanganTemplate = 'klasik_kotak';
                }

                $render = $audit->render($target['key'], $suratTemplate, $keuanganTemplate);

                $this->assertSame(1, $render['halaman'], $target['nama'].' '.$template.' harus satu halaman.');
                $this->assertSame($render['halaman'], $render['footer'], $target['nama'].' '.$template.' footer harus satu kali.');
                $this->assertFalse($render['kop_jenis'], $target['nama'].' '.$template.' kop tidak boleh memuat baris jenis institusi.');

                if ($target['key'] === 'label_qr') {
                    $this->assertTrue($render['qr_cukup'], $target['nama'].' '.$template.' QR harus cukup besar.');
                    $this->assertGreaterThanOrEqual(70, $render['qr_pt'], $target['nama'].' '.$template.' QR tercetak harus minimal 25mm.');
                }

                $this->assertTrue($render['header_utuh'], $target['nama'].' '.$template.' judul tidak boleh terpotong.');
            }
        }
    }
}
