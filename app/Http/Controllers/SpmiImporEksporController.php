<?php

namespace App\Http\Controllers;

use App\Models\AmiPeriode;
use App\Models\Prodi;
use App\Services\ExcelService;
use App\Services\SpmiImporService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SpmiImporEksporController extends Controller
{
    public function index(Request $request): View
    {
        $this->pastikanStafMutu();

        return view('spmi.impor.index', [
            'jenis' => SpmiImporService::JENIS,
            'kolom' => SpmiImporService::KOLOM,
            'periode' => AmiPeriode::orderByDesc('tahun')->orderByDesc('id')->get(),
            'prodi' => Prodi::orderBy('nama')->get(),
            'hasil' => $request->session()->get('hasil_impor'),
            'bisaKelola' => (bool) $request->user()?->isAdminSpmi(),
        ]);
    }

    public function ekspor(string $jenis, string $format, SpmiImporService $service, ExcelService $excel): BinaryFileResponse|StreamedResponse|JsonResponse
    {
        $this->pastikanStafMutu();
        abort_unless(isset(SpmiImporService::KOLOM[$jenis]) && in_array($format, ['xlsx', 'csv', 'json'], true), 404);

        ['header' => $header, 'baris' => $baris] = $service->dataEkspor($jenis);

        return $this->kirim($jenis, $format, $header, $baris, $excel);
    }

    public function templat(string $jenis, string $format, ExcelService $excel): BinaryFileResponse|StreamedResponse|JsonResponse
    {
        $this->pastikanStafMutu();
        abort_unless(isset(SpmiImporService::KOLOM[$jenis]) && in_array($format, ['xlsx', 'csv', 'json'], true), 404);

        return $this->kirim($jenis, $format, SpmiImporService::KOLOM[$jenis], [], $excel, 'templat-');
    }

    public function impor(Request $request, string $jenis, SpmiImporService $service): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        abort_unless(isset(SpmiImporService::KOLOM[$jenis]), 404);

        $data = $request->validate([
            'file' => ['required', 'file', 'max:8192', 'extensions:xlsx,xls,csv,txt,json'],
            'periode_id' => ['nullable', 'integer', 'exists:ami_periode,id'],
            'prodi_id' => ['nullable', 'integer', 'exists:prodi,id'],
        ], [], [
            'file' => 'berkas impor',
        ]);

        try {
            $hasil = $service->impor($jenis, $request->file('file'), $data['periode_id'] ?? null, $data['prodi_id'] ?? null);
        } catch (\Throwable $e) {
            return back()->with('gagal', 'Impor gagal: '.$e->getMessage());
        }

        return redirect()->route('spmi.impor.index')->with('hasil_impor', [
            'jenis' => $jenis,
            'berhasil' => $hasil['berhasil'],
            'gagal' => $hasil['gagal'],
            'rincian' => $hasil['rincian'],
        ])->with($hasil['gagal'] === 0 ? 'sukses' : 'gagal', sprintf(
            'Impor selesai: %d berhasil, %d gagal.',
            $hasil['berhasil'],
            $hasil['gagal'],
        ));
    }

    /**
     * @param  array<int, string>  $header
     * @param  array<int, mixed>  $baris
     */
    private function kirim(string $jenis, string $format, array $header, array $baris, ExcelService $excel, string $awalan = ''): BinaryFileResponse|StreamedResponse|JsonResponse
    {
        $nama = $awalan.$jenis.'-mutu';

        if ($format === 'xlsx') {
            $matriks = array_map(fn ($item) => array_values($item), $baris);

            return $excel->ekspor($nama.'.xlsx', 'Data '.$jenis, $header, $matriks, range(0, max(count($header) - 1, 0)) === [] ? [] : array_combine(range(0, count($header) - 1), array_fill(0, count($header), 22)));
        }

        if ($format === 'csv') {
            $matriks = array_map(fn ($item) => array_values($item), $baris);

            return $this->unduhCsv($nama.'.csv', $header, $matriks);
        }

        return response()->json([
            'jenis' => $jenis,
            'kolom' => $header,
            'data' => $baris,
        ], 200, [
            'Content-Disposition' => 'attachment; filename="'.$nama.'.json"',
        ]);
    }
}
