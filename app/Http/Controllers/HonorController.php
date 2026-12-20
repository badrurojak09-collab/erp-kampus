<?php

namespace App\Http\Controllers;

use App\Http\Requests\TarifHonorRequest;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use App\Models\TarifHonor;
use App\Services\ExcelService;
use App\Services\HonorService;
use App\Services\PdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HonorController extends Controller
{
    public function index(Request $request, HonorService $service): View
    {
        $this->authorize('viewAny', TarifHonor::class);

        $data = $this->data($request, $service);

        return view('sdm.honor.index', $data);
    }

    public function perProdi(Request $request, HonorService $service): View
    {
        $this->authorize('viewAny', TarifHonor::class);

        $data = $this->data($request, $service);
        $data['rekapProdi'] = $data['tahunAkademik']
            ? $service->rekapPerProdi($data['tahunAkademik'], $data['prodiId'], $data['dosenId'])
            : collect();

        return view('sdm.honor.per-prodi', $data);
    }

    public function bulanan(Request $request, HonorService $service): View
    {
        $this->authorize('viewAny', TarifHonor::class);

        $data = $this->data($request, $service);
        $data['rekapBulanan'] = $data['tahunAkademik']
            ? $service->rekapBulanan($data['tahunAkademik'], $data['prodiId'], $data['dosenId'])
            : collect();

        return view('sdm.honor.bulanan', $data);
    }

    public function eksporCsv(Request $request, HonorService $service): StreamedResponse
    {
        $this->authorize('viewAny', TarifHonor::class);

        $data = $this->data($request, $service);
        $suffix = $data['prodiId'] ? '-prodi-'.$data['prodiId'] : '';
        $tahunLabel = str_replace('/', '-', (string) ($data['tahunAkademik']?->tahun ?? 'semua'));
        $namaBerkas = 'honor-'.$tahunLabel.$suffix.'.csv';

        return response()->streamDownload(function () use ($data, $service) {
            $keluaran = fopen('php://output', 'w');
            fwrite($keluaran, "\xEF\xBB\xBF");
            fputcsv($keluaran, ['NIDN', 'Nama', 'Prodi', 'Jumlah Kelas', 'SKS', 'Jam/Minggu', 'Jam/Semester', 'Honor/Semester', 'Honor/Bulan'], ';');

            foreach ($data['rekap'] as $baris) {
                fputcsv($keluaran, [
                    $service->amanCsv($baris['dosen']->nidn),
                    $service->amanCsv($baris['dosen']->nama),
                    $service->amanCsv($baris['dosen']->prodi?->nama ?? '-'),
                    $baris['jumlah_kelas'],
                    $baris['total_sks'],
                    number_format((float) $baris['jam_minggu'], 2, ',', '.'),
                    number_format((float) $baris['jam_semester'], 2, ',', '.'),
                    number_format((float) $baris['honor_semester'], 2, ',', '.'),
                    number_format((float) $baris['honor_bulanan'], 2, ',', '.'),
                ], ';');
            }

            fclose($keluaran);
        }, $namaBerkas, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function eksporCsvPerProdi(Request $request, HonorService $service): StreamedResponse
    {
        $this->authorize('viewAny', TarifHonor::class);

        $data = $this->data($request, $service);
        $rekapProdi = $data['tahunAkademik']
            ? $service->rekapPerProdi($data['tahunAkademik'], $data['prodiId'], $data['dosenId'])
            : collect();
        $suffix = $data['prodiId'] ? '-prodi-'.$data['prodiId'] : '';
        $tahunLabel = str_replace('/', '-', (string) ($data['tahunAkademik']?->tahun ?? 'semua'));
        $namaBerkas = 'honor-per-prodi-'.$tahunLabel.$suffix.'.csv';

        return response()->streamDownload(function () use ($rekapProdi, $service) {
            $keluaran = fopen('php://output', 'w');
            fwrite($keluaran, "\xEF\xBB\xBF");
            fputcsv($keluaran, ['Prodi', 'Jumlah Dosen', 'Jumlah Kelas', 'SKS', 'Jam/Minggu', 'Jam/Semester', 'Honor/Semester', 'Honor/Bulan'], ';');

            foreach ($rekapProdi as $baris) {
                fputcsv($keluaran, [
                    $service->amanCsv($baris['nama_prodi']),
                    $baris['jumlah_dosen'],
                    $baris['jumlah_kelas'],
                    $baris['total_sks'],
                    number_format((float) $baris['jam_minggu'], 2, ',', '.'),
                    number_format((float) $baris['jam_semester'], 2, ',', '.'),
                    number_format((float) $baris['honor_semester'], 2, ',', '.'),
                    number_format((float) $baris['honor_bulanan'], 2, ',', '.'),
                ], ';');
            }

            fclose($keluaran);
        }, $namaBerkas, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function eksporXlsx(Request $request, HonorService $service, ExcelService $excel): BinaryFileResponse
    {
        $this->authorize('viewAny', TarifHonor::class);

        $data = $this->data($request, $service);
        $suffix = $data['prodiId'] ? '-prodi-'.$data['prodiId'] : '';
        $tahunLabel = str_replace('/', '-', (string) ($data['tahunAkademik']?->tahun ?? 'semua'));

        $baris = $data['rekap']->map(fn (array $item) => [
            $item['dosen']->nidn,
            $item['dosen']->nama,
            $item['dosen']->prodi?->nama ?? '-',
            (int) $item['jumlah_kelas'],
            (int) $item['total_sks'],
            (float) $item['jam_minggu'],
            (float) $item['jam_semester'],
            (float) $item['honor_semester'],
            (float) $item['honor_bulanan'],
        ])->all();

        return $excel->ekspor(
            'honor-'.$tahunLabel.$suffix.'.xlsx',
            'Honor',
            ['NIDN', 'Nama', 'Prodi', 'Jumlah Kelas', 'SKS', 'Jam/Minggu', 'Jam/Semester', 'Honor/Semester', 'Honor/Bulan'],
            $baris,
            [0 => 16, 1 => 30, 2 => 28, 3 => 14, 4 => 8, 5 => 14, 6 => 16, 7 => 18, 8 => 18],
            [3 => '0', 4 => '0', 5 => '#,##0.00', 6 => '#,##0.00', 7 => '#,##0.00', 8 => '#,##0.00'],
        );
    }

    public function eksporXlsxPerProdi(Request $request, HonorService $service, ExcelService $excel): BinaryFileResponse
    {
        $this->authorize('viewAny', TarifHonor::class);

        $data = $this->data($request, $service);
        $rekapProdi = $data['tahunAkademik']
            ? $service->rekapPerProdi($data['tahunAkademik'], $data['prodiId'], $data['dosenId'])
            : collect();
        $suffix = $data['prodiId'] ? '-prodi-'.$data['prodiId'] : '';
        $tahunLabel = str_replace('/', '-', (string) ($data['tahunAkademik']?->tahun ?? 'semua'));

        $baris = $rekapProdi->map(fn (array $item) => [
            $item['nama_prodi'],
            (int) $item['jumlah_dosen'],
            (int) $item['jumlah_kelas'],
            (int) $item['total_sks'],
            (float) $item['jam_minggu'],
            (float) $item['jam_semester'],
            (float) $item['honor_semester'],
            (float) $item['honor_bulanan'],
        ])->all();

        return $excel->ekspor(
            'honor-per-prodi-'.$tahunLabel.$suffix.'.xlsx',
            'Honor per Prodi',
            ['Prodi', 'Jumlah Dosen', 'Jumlah Kelas', 'SKS', 'Jam/Minggu', 'Jam/Semester', 'Honor/Semester', 'Honor/Bulan'],
            $baris,
            [0 => 30, 1 => 14, 2 => 14, 3 => 8, 4 => 14, 5 => 16, 6 => 18, 7 => 18],
            [1 => '0', 2 => '0', 3 => '0', 4 => '#,##0.00', 5 => '#,##0.00', 6 => '#,##0.00', 7 => '#,##0.00'],
        );
    }

    public function cetak(Request $request, HonorService $service, PdfService $pdf): Response
    {
        $this->authorize('viewAny', TarifHonor::class);

        return $pdf->render('sdm.honor.cetak', $this->data($request, $service), 'laporan-honor.pdf', false);
    }

    public function pdf(Request $request, HonorService $service, PdfService $pdf): Response
    {
        $this->authorize('viewAny', TarifHonor::class);

        return $pdf->render('sdm.honor.cetak', $this->data($request, $service), 'laporan-honor.pdf', true);
    }

    public function tarif(Request $request): View
    {
        $this->authorize('update', TarifHonor::class);

        return view('sdm.honor.tarif', [
            'tarif' => TarifHonor::where('is_aktif', true)->latest('id')->first(),
            'riwayat' => TarifHonor::orderByDesc('id')->limit(10)->get(),
        ]);
    }

    public function tarifUpdate(TarifHonorRequest $request): RedirectResponse
    {
        $this->authorize('update', TarifHonor::class);

        TarifHonor::where('is_aktif', true)->update(['is_aktif' => false]);

        TarifHonor::create([
            'dasar' => $request->validated('dasar'),
            'nominal' => $request->validated('nominal'),
            'is_aktif' => true,
        ]);

        return redirect()->route('sdm.honor.tarif')->with('sukses', 'Tarif honor baru disimpan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function data(Request $request, HonorService $service): array
    {
        $pengguna = $request->user();

        $daftarTahun = TahunAkademik::orderByDesc('tahun')->orderByDesc('semester')->get();
        $tahunAkademik = $request->filled('tahun_akademik_id')
            ? TahunAkademik::find($request->integer('tahun_akademik_id'))
            : TahunAkademik::aktif()->first();

        $prodiId = $pengguna->isOperatorProdi()
            ? $pengguna->prodi_id
            : ($request->integer('prodi_id') ?: null);

        $dosenId = $pengguna->isDosen() ? $pengguna->dosen_id : null;

        $rekap = $tahunAkademik
            ? $service->rekap($tahunAkademik, $prodiId, $dosenId)
            : collect();

        return [
            'tahunAkademik' => $tahunAkademik,
            'daftarTahun' => $daftarTahun,
            'rekap' => $rekap,
            'tarif' => $service->tarifAktif(),
            'prodi' => Prodi::orderBy('nama')->get(),
            'prodiId' => $prodiId,
            'dosenId' => $dosenId,
            'jumlahBulan' => $tahunAkademik ? count($service->bulanSemester($tahunAkademik)) : (int) config('sdm.bulan_per_semester', 6),
            'totalHonor' => (float) $rekap->sum('honor_semester'),
            'totalSks' => (int) $rekap->sum('total_sks'),
            'totalJam' => (float) $rekap->sum('jam_semester'),
        ];
    }
}
