<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Services\ExcelService;
use App\Services\RekapPresensiService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RekapPresensiController extends Controller
{
    public function kelas(Request $request, Kelas $kelas, RekapPresensiService $service): View
    {
        $this->authorize('view', $kelas);

        $kelas->load(['mataKuliah.prodi', 'dosen', 'tahunAkademik']);

        return view('siakad.rekap-presensi.kelas', array_merge([
            'kelas' => $kelas,
            'labelStatusKehadiran' => fn (string $status) => $service->labelStatus($status),
        ], $service->rekapKelas($kelas)));
    }

    public function eksporCsv(Request $request, Kelas $kelas, RekapPresensiService $service): StreamedResponse
    {
        $this->authorize('view', $kelas);

        $kelas->load(['mataKuliah', 'tahunAkademik']);
        $rekap = $service->rekapKelas($kelas);

        $namaBerkas = 'rekap-presensi-'.$this->slugBerkas($kelas).'.csv';

        return response()->streamDownload(function () use ($rekap, $service): void {
            $keluaran = fopen('php://output', 'w');
            fwrite($keluaran, "\xEF\xBB\xBF");
            fputcsv($keluaran, ['NIM', 'Nama', 'Hadir', 'Izin', 'Sakit', 'Alfa', 'Total Pertemuan', 'Persentase Hadir', 'Status', 'Memenuhi Syarat Ujian'], ';');

            foreach ($rekap['baris'] as $baris) {
                $mhs = $baris['mahasiswa'];
                fputcsv($keluaran, [
                    $mhs->nim,
                    $mhs->nama,
                    $baris['hadir'],
                    $baris['izin'],
                    $baris['sakit'],
                    $baris['alfa'],
                    $baris['total'],
                    $baris['persentase'] === null ? '-' : number_format($baris['persentase'], 2, ',', '.'),
                    $service->labelStatus($baris['status']),
                    $baris['memenuhi'] === null ? '-' : ($baris['memenuhi'] ? 'Ya' : 'Tidak'),
                ], ';');
            }

            fclose($keluaran);
        }, $namaBerkas, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function eksporXlsx(Request $request, Kelas $kelas, RekapPresensiService $service, ExcelService $excel): BinaryFileResponse
    {
        $this->authorize('view', $kelas);

        $kelas->load(['mataKuliah', 'tahunAkademik']);
        $rekap = $service->rekapKelas($kelas);

        $baris = array_map(function (array $item) use ($service): array {
            return [
                $item['mahasiswa']->nim,
                $item['mahasiswa']->nama,
                (int) $item['hadir'],
                (int) $item['izin'],
                (int) $item['sakit'],
                (int) $item['alfa'],
                (int) $item['total'],
                $item['persentase'] === null ? '-' : (float) $item['persentase'],
                $service->labelStatus($item['status']),
                $item['memenuhi'] === null ? '-' : ($item['memenuhi'] ? 'Ya' : 'Tidak'),
            ];
        }, $rekap['baris']);

        $namaBerkas = 'rekap-presensi-'.$this->slugBerkas($kelas).'.xlsx';

        return $excel->ekspor(
            $namaBerkas,
            'Rekap Presensi',
            ['NIM', 'Nama', 'Hadir', 'Izin', 'Sakit', 'Alfa', 'Total Pertemuan', 'Persentase Hadir (%)', 'Status', 'Memenuhi Syarat Ujian'],
            $baris,
            [0 => 14, 1 => 30, 2 => 8, 3 => 8, 4 => 8, 5 => 8, 6 => 14, 7 => 16, 8 => 16, 9 => 20],
            [7 => '0.00'],
        );
    }

    private function slugBerkas(Kelas $kelas): string
    {
        $mentah = ($kelas->mataKuliah?->kode ?? 'kelas').'-'.$kelas->kode_kelas.'-'
            .str_replace('/', '-', $kelas->tahunAkademik?->tahun ?? 'ta');

        return trim((string) preg_replace('/[^A-Za-z0-9\-]+/', '-', $mentah), '-');
    }
}
