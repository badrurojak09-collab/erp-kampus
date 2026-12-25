<?php

namespace App\Http\Controllers;

use App\Services\PdfAuditService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class GaleriCetakController extends Controller
{
    public function __construct(private PdfAuditService $audit) {}

    public function index(Request $request)
    {
        $filter = $request->query('template');
        $suratTemplates = $this->audit->templateSuratTersedia();
        $keuanganTemplates = $this->audit->templateKeuanganTersedia();

        $kartu = [];

        foreach ($this->audit->targets() as $target) {
            $templates = match ($target['tipe_template']) {
                'keuangan' => $keuanganTemplates,
                'label' => ['label'],
                default => $suratTemplates,
            };

            if ($filter && $filter !== '') {
                $templates = in_array($filter, $templates, true) ? [$filter] : [];
            }

            foreach ($templates as $template) {
                $suratTemplate = $target['tipe_template'] === 'keuangan' ? 'klasik_resmi' : ($template === 'label' ? 'klasik_resmi' : $template);
                $keuanganTemplate = $target['tipe_template'] === 'keuangan' ? $template : 'klasik_kotak';

                if ($template === 'label') {
                    $suratTemplate = 'klasik_resmi';
                    $keuanganTemplate = 'klasik_kotak';
                }

                $render = $this->audit->render($target['key'], $suratTemplate, $keuanganTemplate);

                $kartu[] = [
                    'modul' => $target['modul'],
                    'nama' => $target['nama'],
                    'template' => $template === 'label' ? 'label' : $template,
                    'halaman' => $render['halaman'],
                    'lulus' => $render['halaman'] === 1 && $render['footer'] === $render['halaman'] && ! $render['kop_jenis'],
                    'pratinjau' => route('galeri-cetak.pratinjau', ['dokumen' => $target['key'], 'template' => $template]),
                ];
            }
        }

        $grup = collect($kartu)->groupBy('modul');

        return view('galeri-cetak.index', [
            'grup' => $grup,
            'filter' => $filter,
            'templateSurat' => $suratTemplates,
            'templateKeuangan' => $keuanganTemplates,
        ]);
    }

    public function pratinjau(string $dokumen, Request $request): Response
    {
        $template = (string) $request->query('template', 'klasik_resmi');
        $target = collect($this->audit->targets())->firstWhere('key', $dokumen);
        abort_unless($target, 404);

        $suratTemplate = $target['tipe_template'] === 'keuangan' ? 'klasik_resmi' : ($template === 'label' ? 'klasik_resmi' : $template);
        $keuanganTemplate = $target['tipe_template'] === 'keuangan' ? $template : 'klasik_kotak';

        if ($template === 'label') {
            $suratTemplate = 'klasik_resmi';
            $keuanganTemplate = 'klasik_kotak';
        }

        $render = $this->audit->render($target['key'], $suratTemplate, $keuanganTemplate);

        return response($render['bytes'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="pratinjau.pdf"',
        ]);
    }
}
