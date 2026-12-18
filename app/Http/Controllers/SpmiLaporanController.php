<?php

namespace App\Http\Controllers;

use App\Models\AkreditasiInstitusi;
use App\Models\AmiPeriode;
use App\Models\AmiTemuan;
use App\Models\Prodi;
use App\Models\SpmiPpepItem;
use App\Models\SpmiSiklus;
use App\Models\TahunAkademik;
use App\Services\ExcelService;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SpmiLaporanController extends Controller
{
    public function index(Request $request): View
    {
        $this->pastikanStafMutu();

        return view('spmi.laporan.index', [
            'capaian' => $this->dataCapaian($request),
            'temuan' => $this->dataTemuan($request),
            'akreditasi' => $this->dataAkreditasi(),
            'tahunAkademik' => TahunAkademik::orderByDesc('tahun')->get(),
            'siklus' => SpmiSiklus::orderByDesc('id')->get(),
            'periode' => AmiPeriode::orderByDesc('tahun')->orderByDesc('id')->get(),
            'filter' => [
                'tahun_akademik_id' => $request->query('tahun_akademik_id'),
                'siklus_id' => $request->query('siklus_id'),
                'periode_id' => $request->query('periode_id'),
            ],
        ]);
    }

    public function capaianPdf(Request $request, PdfService $pdf): Response
    {
        $this->pastikanStafMutu();

        return $pdf->render('spmi.laporan.capaian-pdf', [
            'capaian' => $this->dataCapaian($request),
        ], 'laporan-capaian-mutu.pdf');
    }

    public function capaianCsv(Request $request): StreamedResponse
    {
        $this->pastikanStafMutu();

        $baris = collect($this->dataCapaian($request))->map(fn (array $item) => [
            $item['kode'],
            $item['nama'],
            $item['jumlah'],
            $item['total_target'],
            $item['total_realisasi'],
            $item['persentase'] ?? '-',
            $item['tercapai'],
            $item['belum'],
        ])->all();

        return $this->unduhCsv(
            'laporan-capaian-mutu.csv',
            ['Kode Standar', 'Standar', 'Jumlah Sasaran', 'Total Target', 'Total Realisasi', 'Persentase Capaian (%)', 'Tercapai', 'Belum Tercapai'],
            $baris,
        );
    }

    public function capaianXlsx(Request $request, ExcelService $excel): BinaryFileResponse
    {
        $this->pastikanStafMutu();

        $baris = collect($this->dataCapaian($request))->map(fn (array $item) => [
            $item['kode'],
            $item['nama'],
            (int) $item['jumlah'],
            (float) $item['total_target'],
            (float) $item['total_realisasi'],
            $item['persentase'] !== null ? (float) $item['persentase'] : '-',
            (int) $item['tercapai'],
            (int) $item['belum'],
        ])->all();

        return $excel->ekspor(
            'laporan-capaian-mutu.xlsx',
            'Capaian Mutu',
            ['Kode Standar', 'Standar', 'Jumlah Sasaran', 'Total Target', 'Total Realisasi', 'Persentase Capaian (%)', 'Tercapai', 'Belum Tercapai'],
            $baris,
            [0 => 14, 1 => 40, 2 => 16, 3 => 14, 4 => 16, 5 => 22, 6 => 12, 7 => 16],
        );
    }

    public function temuanPdf(Request $request, PdfService $pdf): Response
    {
        $this->pastikanStafMutu();

        return $pdf->render('spmi.laporan.temuan-pdf', [
            'temuan' => $this->dataTemuan($request),
            'rincian' => $this->rincianTemuan($request),
        ], 'laporan-temuan-ami.pdf');
    }

    public function temuanCsv(Request $request): StreamedResponse
    {
        $this->pastikanStafMutu();

        $baris = collect($this->dataTemuan($request))->map(fn (array $item) => [
            $item['nama'],
            $item['tahun'],
            $item['status'],
            $item['total_temuan'],
            $item['mayor'],
            $item['minor'],
            $item['observasi'],
            $item['terbuka'],
            $item['dalam_perbaikan'],
            $item['selesai'],
            $item['total_tindakan'],
            $item['tindakan_diterima'],
            $item['skor'],
        ])->all();

        return $this->unduhCsv(
            'laporan-temuan-ami.csv',
            ['Periode', 'Tahun', 'Status', 'Total Temuan', 'Mayor', 'Minor', 'Observasi', 'Terbuka', 'Dalam Perbaikan', 'Selesai', 'Total Tindakan', 'Tindakan Diterima', 'Skor Kesesuaian (%)'],
            $baris,
        );
    }

    public function temuanXlsx(Request $request, ExcelService $excel): BinaryFileResponse
    {
        $this->pastikanStafMutu();

        $baris = collect($this->dataTemuan($request))->map(fn (array $item) => [
            $item['nama'],
            (int) $item['tahun'],
            $item['status'],
            (int) $item['total_temuan'],
            (int) $item['mayor'],
            (int) $item['minor'],
            (int) $item['observasi'],
            (int) $item['terbuka'],
            (int) $item['dalam_perbaikan'],
            (int) $item['selesai'],
            (int) $item['total_tindakan'],
            (int) $item['tindakan_diterima'],
            (float) $item['skor'],
        ])->all();

        return $excel->ekspor(
            'laporan-temuan-ami.xlsx',
            'Temuan AMI',
            ['Periode', 'Tahun', 'Status', 'Total Temuan', 'Mayor', 'Minor', 'Observasi', 'Terbuka', 'Dalam Perbaikan', 'Selesai', 'Total Tindakan', 'Tindakan Diterima', 'Skor Kesesuaian (%)'],
            $baris,
            [0 => 32, 1 => 8, 2 => 14, 3 => 12, 4 => 8, 5 => 8, 6 => 10, 7 => 10, 8 => 16, 9 => 10, 10 => 14, 11 => 16, 12 => 20],
        );
    }

    public function akreditasiPdf(PdfService $pdf): Response
    {
        $this->pastikanStafMutu();

        return $pdf->render('spmi.laporan.akreditasi-pdf', [
            'akreditasi' => $this->dataAkreditasi(),
        ], 'laporan-rekap-akreditasi.pdf');
    }

    public function akreditasiCsv(): StreamedResponse
    {
        $this->pastikanStafMutu();

        $baris = collect($this->dataAkreditasi()['baris'])->map(fn (array $item) => [
            $item['unit'],
            $item['peringkat'],
            $item['lembaga'],
            $item['nomor_sk'],
            $item['tanggal_sk'],
            $item['masa_berlaku_akhir'],
            $item['label'],
            $item['sisa'],
        ])->all();

        return $this->unduhCsv(
            'laporan-rekap-akreditasi.csv',
            ['Unit', 'Peringkat', 'Lembaga', 'Nomor SK', 'Tanggal SK', 'Masa Berlaku Akhir', 'Status', 'Sisa Hari'],
            $baris,
        );
    }

    public function akreditasiXlsx(ExcelService $excel): BinaryFileResponse
    {
        $this->pastikanStafMutu();

        $baris = collect($this->dataAkreditasi()['baris'])->map(fn (array $item) => [
            $item['unit'],
            $item['peringkat'],
            $item['lembaga'],
            $item['nomor_sk'],
            $item['tanggal_sk'],
            $item['masa_berlaku_akhir'],
            $item['label'],
            $item['sisa'] !== null ? (int) $item['sisa'] : '-',
        ])->all();

        return $excel->ekspor(
            'laporan-rekap-akreditasi.xlsx',
            'Rekap Akreditasi',
            ['Unit', 'Peringkat', 'Lembaga', 'Nomor SK', 'Tanggal SK', 'Masa Berlaku Akhir', 'Status', 'Sisa Hari'],
            $baris,
            [0 => 36, 1 => 18, 2 => 18, 3 => 36, 4 => 14, 5 => 18, 6 => 30, 7 => 10],
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function dataCapaian(Request $request): array
    {
        $items = SpmiPpepItem::with(['standar', 'siklus'])
            ->when($request->filled('siklus_id'), fn ($query) => $query->where('siklus_id', $request->integer('siklus_id')))
            ->when($request->filled('tahun_akademik_id'), fn ($query) => $query->whereHas('siklus', fn ($sub) => $sub->where('tahun_akademik_id', $request->integer('tahun_akademik_id'))))
            ->get();

        return $items
            ->groupBy('standar_id')
            ->map(function ($grup) {
                $standar = $grup->first()->standar;
                $totalTarget = (float) $grup->sum(fn (SpmiPpepItem $item) => (float) $item->target);
                $totalRealisasi = (float) $grup->sum(fn (SpmiPpepItem $item) => (float) ($item->realisasi ?? 0));

                return [
                    'kode' => $standar?->kode ?? '-',
                    'nama' => $standar?->nama ?? '-',
                    'dasar_hukum' => $standar?->dasar_hukum ?? '-',
                    'jumlah' => $grup->count(),
                    'total_target' => $totalTarget,
                    'total_realisasi' => $totalRealisasi,
                    'persentase' => $totalTarget > 0 ? round($totalRealisasi / $totalTarget * 100, 1) : null,
                    'tercapai' => $grup->where('tercapai', true)->count(),
                    'belum' => $grup->where('tercapai', false)->count(),
                ];
            })
            ->sortBy('kode')
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function dataTemuan(Request $request): array
    {
        return AmiPeriode::with(['instrumen', 'temuan.tindakan'])
            ->when($request->filled('periode_id'), fn ($query) => $query->whereKey($request->integer('periode_id')))
            ->orderByDesc('tahun')
            ->orderByDesc('id')
            ->get()
            ->map(function (AmiPeriode $periode) {
                $temuan = $periode->temuan;

                return [
                    'nama' => $periode->nama,
                    'tahun' => $periode->tahun,
                    'status' => $periode->label_status,
                    'total_temuan' => $temuan->count(),
                    'mayor' => $temuan->where('kategori', 'mayor')->count(),
                    'minor' => $temuan->where('kategori', 'minor')->count(),
                    'observasi' => $temuan->where('kategori', 'observasi')->count(),
                    'terbuka' => $temuan->where('status', 'terbuka')->count(),
                    'dalam_perbaikan' => $temuan->where('status', 'dalam_perbaikan')->count(),
                    'selesai' => $temuan->where('status', 'selesai')->count(),
                    'total_tindakan' => $temuan->sum(fn ($item) => $item->tindakan->count()),
                    'tindakan_diterima' => $temuan->sum(fn ($item) => $item->tindakan->where('status_verifikasi', 'diterima')->count()),
                    'skor' => $periode->skor_kesesuaian,
                ];
            })
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function rincianTemuan(Request $request): array
    {
        return AmiTemuan::with(['periode', 'standar', 'unitKerja', 'prodi'])
            ->when($request->filled('periode_id'), fn ($query) => $query->where('periode_id', $request->integer('periode_id')))
            ->orderByDesc('tanggal')
            ->get()
            ->map(fn ($temuan) => [
                'periode' => $temuan->periode?->nama ?? '-',
                'uraian' => $temuan->uraian,
                'kategori' => $temuan->label_kategori,
                'standar' => $temuan->standar?->nama ?? '-',
                'unit' => $temuan->prodi?->nama_lengkap ?? $temuan->unitKerja?->nama ?? 'Institusi',
                'status' => $temuan->label_status,
                'tanggal' => $temuan->tanggal?->format('d/m/Y') ?? '-',
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function dataAkreditasi(): array
    {
        $prodi = Prodi::with('akreditasiTerbaru')->orderBy('nama')->get();
        $institusi = AkreditasiInstitusi::aktif();

        $baris = [];

        if ($institusi->peringkat) {
            $baris[] = [
                'unit' => 'Institusi',
                'peringkat' => $institusi->peringkat,
                'lembaga' => $institusi->lembaga ?? '-',
                'nomor_sk' => $institusi->nomor_sk ?? '-',
                'tanggal_sk' => $institusi->tanggal_sk?->format('d/m/Y') ?? '-',
                'masa_berlaku_akhir' => $institusi->masa_berlaku_akhir?->format('d/m/Y') ?? '-',
                'label' => $institusi->label_peringatan,
                'dasar_hukum' => $institusi->dasar_hukum ?? '-',
                'sisa' => $institusi->sisa_hari,
            ];
        }

        foreach ($prodi as $item) {
            $akreditasi = $item->akreditasiTerbaru;

            if (! $akreditasi) {
                $baris[] = [
                    'unit' => $item->nama_lengkap,
                    'peringkat' => 'Belum Ada Data',
                    'lembaga' => '-',
                    'nomor_sk' => '-',
                    'tanggal_sk' => '-',
                    'masa_berlaku_akhir' => '-',
                    'label' => 'Belum Ada Data',
                    'dasar_hukum' => '-',
                    'sisa' => null,
                ];

                continue;
            }

            $baris[] = [
                'unit' => $item->nama_lengkap,
                'peringkat' => $akreditasi->peringkat,
                'lembaga' => $akreditasi->lembaga,
                'nomor_sk' => $akreditasi->nomor_sk,
                'tanggal_sk' => $akreditasi->tanggal_sk?->format('d/m/Y') ?? '-',
                'masa_berlaku_akhir' => $akreditasi->masa_berlaku_akhir?->format('d/m/Y') ?? '-',
                'label' => $akreditasi->label_peringatan,
                'dasar_hukum' => $akreditasi->dasar_hukum ?? '-',
                'sisa' => $akreditasi->sisa_hari,
            ];
        }

        return [
            'baris' => $baris,
            'institusi' => $institusi,
        ];
    }
}
