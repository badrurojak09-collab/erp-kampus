<?php

namespace App\Console\Commands;

use App\Services\PdfAuditService;
use Illuminate\Console\Command;

class PdfAudit extends Command
{
    protected $signature = 'pdf:audit {--template=} {--json}';

    protected $description = 'Audit semua dokumen cetak PDF: jumlah halaman, footer ganda, dan baris jenis institusi pada kop.';

    public function handle(PdfAuditService $audit): int
    {
        $template = $this->option('template');
        $suratTemplates = $audit->templateSuratTersedia();
        $keuanganTemplates = $audit->templateKeuanganTersedia();

        if ($template !== null && $template !== '') {
            $suratTemplates = in_array($template, $suratTemplates, true) ? [$template] : $suratTemplates;
            $keuanganTemplates = in_array($template, $keuanganTemplates, true) ? [$template] : $keuanganTemplates;
        }

        $hasil = [];
        $gagal = false;

        foreach ($audit->targets() as $target) {
            $templates = $target['tipe_template'] === 'keuangan'
                ? $keuanganTemplates
                : ($target['tipe_template'] === 'label' ? [''] : $suratTemplates);

            foreach ($templates as $namaTemplate) {
                $suratTemplate = $target['tipe_template'] === 'keuangan' ? 'klasik_resmi' : ($namaTemplate ?: 'klasik_resmi');
                $keuanganTemplate = $target['tipe_template'] === 'keuangan' ? ($namaTemplate ?: 'klasik_kotak') : 'klasik_kotak';

                if ($target['tipe_template'] === 'label') {
                    $suratTemplate = 'klasik_resmi';
                    $keuanganTemplate = 'klasik_kotak';
                }

                $render = $audit->render($target['key'], $suratTemplate, $keuanganTemplate);
                $lulus = $render['halaman'] === 1
                    && $render['footer'] === $render['halaman']
                    && ! $render['kop_jenis'];

                if (! $lulus) {
                    $gagal = true;
                }

                $hasil[] = [
                    'modul' => $target['modul'],
                    'dokumen' => $target['nama'],
                    'template' => $namaTemplate ?: 'label',
                    'halaman' => $render['halaman'],
                    'footer' => $render['footer'],
                    'kop_jenis' => $render['kop_jenis'],
                    'status' => $lulus ? 'LULUS' : 'GAGAL',
                ];
            }
        }

        if ($this->option('json')) {
            $this->line(json_encode($hasil, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        } else {
            $this->table(
                ['Modul', 'Dokumen', 'Template', 'Hal', 'Footer', 'Kop Jenis', 'Status'],
                array_map(fn (array $baris) => [
                    $baris['modul'],
                    $baris['dokumen'],
                    $baris['template'],
                    $baris['halaman'],
                    $baris['footer'],
                    $baris['kop_jenis'] ? 'ya' : 'tidak',
                    $baris['status'],
                ], $hasil),
            );
        }

        return $gagal ? self::FAILURE : self::SUCCESS;
    }
}
