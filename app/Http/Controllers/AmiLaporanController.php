<?php

namespace App\Http\Controllers;

use App\Models\AmiPeriode;
use App\Models\AmiTemuan;
use App\Services\ExcelService;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AmiLaporanController extends Controller
{
    public function index(Request $request): View
    {
        $this->pastikanStafMutu();

        return view('ami.laporan.index', [
            'rekap' => $this->dataRekap($request),
            'periode' => AmiPeriode::orderByDesc('tahun')->orderByDesc('id')->get(),
            'filter' => [
                'periode_id' => $request->query('periode_id'),
            ],
        ]);
    }

    public function pdf(Request $request, PdfService $pdf): Response
    {
        $this->pastikanStafMutu();

        return $pdf->render('ami.laporan.pdf', [
            'rekap' => $this->dataRekap($request),
            'rincian' => $this->rincianTemuan($request),
        ], 'laporan-ami.pdf');
    }

    public function csv(Request $request): StreamedResponse
    {
        $this->pastikanStafMutu();

        $baris = collect($this->dataRekap($request))->map(fn (array $item) => [
            $item['nama'],
            $item['tahun'],
            $item['periode_tanggal'],
            $item['status'],
            $item['tugas'],
            $item['instrumen'],
            $item['skor'],
            $item['temuan'],
            $item['mayor'],
            $item['minor'],
            $item['observasi'],
            $item['terbuka'],
            $item['dalam_perbaikan'],
            $item['selesai'],
            $item['tindakan'],
            $item['tindakan_diterima'],
        ])->all();

        return $this->unduhCsv(
            'laporan-ami.csv',
            ['Periode', 'Tahun', 'Tanggal', 'Status', 'Jumlah Tugas', 'Jumlah Instrumen', 'Skor Kesesuaian (%)', 'Total Temuan', 'Mayor', 'Minor', 'Observasi', 'Terbuka', 'Dalam Perbaikan', 'Selesai', 'Tindakan Koreksi', 'Tindakan Diterima'],
            $baris,
        );
    }

    public function xlsx(Request $request, ExcelService $excel): BinaryFileResponse
    {
        $this->pastikanStafMutu();

        $baris = collect($this->dataRekap($request))->map(fn (array $item) => [
            $item['nama'],
            (int) $item['tahun'],
            $item['periode_tanggal'],
            $item['status'],
            (int) $item['tugas'],
            (int) $item['instrumen'],
            (float) $item['skor'],
            (int) $item['temuan'],
            (int) $item['mayor'],
            (int) $item['minor'],
            (int) $item['observasi'],
            (int) $item['terbuka'],
            (int) $item['dalam_perbaikan'],
            (int) $item['selesai'],
            (int) $item['tindakan'],
            (int) $item['tindakan_diterima'],
        ])->all();

        return $excel->ekspor(
            'laporan-ami.xlsx',
            'Laporan AMI',
            ['Periode', 'Tahun', 'Tanggal', 'Status', 'Jumlah Tugas', 'Jumlah Instrumen', 'Skor Kesesuaian (%)', 'Total Temuan', 'Mayor', 'Minor', 'Observasi', 'Terbuka', 'Dalam Perbaikan', 'Selesai', 'Tindakan Koreksi', 'Tindakan Diterima'],
            $baris,
            [0 => 34, 1 => 8, 2 => 24, 3 => 14, 4 => 12, 5 => 15, 6 => 20, 7 => 12, 8 => 8, 9 => 8, 10 => 10, 11 => 10, 12 => 16, 13 => 10, 14 => 16, 15 => 18],
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function dataRekap(Request $request): array
    {
        return AmiPeriode::with(['instrumen', 'temuan.tindakan'])
            ->withCount('tugas')
            ->when($request->filled('periode_id'), fn ($query) => $query->whereKey($request->integer('periode_id')))
            ->orderByDesc('tahun')
            ->orderByDesc('id')
            ->get()
            ->map(function (AmiPeriode $periode) {
                $temuan = $periode->temuan;

                $tanggal = collect([
                    $periode->tanggal_mulai?->format('d/m/Y'),
                    $periode->tanggal_selesai?->format('d/m/Y'),
                ])->filter()->implode(' - ');

                return [
                    'nama' => $periode->nama,
                    'tahun' => $periode->tahun,
                    'periode_tanggal' => $tanggal !== '' ? $tanggal : '-',
                    'status' => $periode->label_status,
                    'tugas' => $periode->tugas_count ?? $periode->tugas->count(),
                    'instrumen' => $periode->instrumen->count(),
                    'skor' => $periode->skor_kesesuaian,
                    'temuan' => $temuan->count(),
                    'mayor' => $temuan->where('kategori', 'mayor')->count(),
                    'minor' => $temuan->where('kategori', 'minor')->count(),
                    'observasi' => $temuan->where('kategori', 'observasi')->count(),
                    'terbuka' => $temuan->where('status', 'terbuka')->count(),
                    'dalam_perbaikan' => $temuan->where('status', 'dalam_perbaikan')->count(),
                    'selesai' => $temuan->where('status', 'selesai')->count(),
                    'tindakan' => $temuan->sum(fn ($item) => $item->tindakan->count()),
                    'tindakan_diterima' => $temuan->sum(fn ($item) => $item->tindakan->where('status_verifikasi', 'diterima')->count()),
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
                'unit' => $temuan->prodi?->nama_lengkap ?? $temuan->unitKerja?->nama ?? 'Institusi',
                'status' => $temuan->label_status,
            ])
            ->all();
    }
}
