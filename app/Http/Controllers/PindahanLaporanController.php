<?php

namespace App\Http\Controllers;

use App\Models\Prodi;
use App\Models\TahunAkademik;
use App\Services\PdfService;
use App\Services\PindahanLaporanService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class PindahanLaporanController extends Controller
{
    public function index(Request $request, PindahanLaporanService $laporanService): View
    {
        $pengguna = $request->user();
        $this->pastikanAkses($pengguna);

        $input = $this->validasiFilter($request);
        $filter = $laporanService->normalisasiFilter($input, $pengguna);
        $hasil = $laporanService->susunLaporan($filter);

        $adalahOperator = $pengguna->isOperatorProdi() && ! $pengguna->isAdminAkademik();

        $daftarProdi = Prodi::query()
            ->when($adalahOperator, fn (Builder $query) => $query->where('id', $pengguna->prodi_id ?? 0))
            ->orderBy('nama')
            ->get();

        return view('siakad.pindahan.laporan', [
            'filter' => $filter,
            'pengajuan' => $hasil['pengajuan'],
            'ringkasan' => $hasil['ringkasan'],
            'tahunAkademik' => TahunAkademik::query()->orderByDesc('tahun')->orderByDesc('semester')->get(),
            'prodi' => $daftarProdi,
            'bolehPilihProdi' => ! $adalahOperator,
            'keteranganFilter' => $laporanService->teksFilter($filter),
        ]);
    }

    public function eksporXlsx(Request $request, PindahanLaporanService $laporanService): BinaryFileResponse
    {
        $pengguna = $request->user();
        $this->pastikanAkses($pengguna);

        $filter = $laporanService->normalisasiFilter($this->validasiFilter($request), $pengguna);

        return $laporanService->eksporRekapXlsx($filter);
    }

    public function eksporCsv(Request $request, PindahanLaporanService $laporanService): BinaryFileResponse
    {
        $pengguna = $request->user();
        $this->pastikanAkses($pengguna);

        $filter = $laporanService->normalisasiFilter($this->validasiFilter($request), $pengguna);

        return $laporanService->eksporRekapCsv($filter);
    }

    public function pdf(
        Request $request,
        PindahanLaporanService $laporanService,
        PdfService $pdf,
    ): Response|RedirectResponse {
        $pengguna = $request->user();
        $this->pastikanAkses($pengguna);

        $filter = $laporanService->normalisasiFilter($this->validasiFilter($request), $pengguna);
        $hasil = $laporanService->susunLaporan($filter);

        return $pdf->render(
            'siakad.pindahan.laporan-pdf',
            [
                'filter' => $filter,
                'pengajuan' => $hasil['pengajuan'],
                'ringkasan' => $hasil['ringkasan'],
                'keteranganFilter' => $laporanService->teksFilter($filter),
            ],
            'rekap-pindahan-'.now()->format('Ymd').'.pdf',
            ! $request->boolean('pratinjau'),
        );
    }

    private function pastikanAkses(mixed $pengguna): void
    {
        abort_unless(
            $pengguna !== null
            && ($pengguna->isAdminAkademik() || $pengguna->isOperatorProdi()),
            403,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function validasiFilter(Request $request): array
    {
        $input = $request->only([
            'tahun_akademik_id',
            'prodi_id',
            'status',
            'tanggal_sk_dari',
            'tanggal_sk_sampai',
        ]);

        $alias = [
            'tanggal_sk_dari' => ['tanggal_dari', 'sk_dari', 'dari'],
            'tanggal_sk_sampai' => ['tanggal_sampai', 'sk_sampai', 'sampai'],
        ];

        foreach ($alias as $target => $daftarAlias) {
            if (! empty($input[$target])) {
                continue;
            }

            foreach ($daftarAlias as $nama) {
                if ($request->filled($nama)) {
                    $input[$target] = $request->input($nama);
                    break;
                }
            }
        }

        $validator = Validator::make($input, [
            'tahun_akademik_id' => ['nullable', 'integer', 'min:1'],
            'prodi_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'string', 'max:20'],
            'tanggal_sk_dari' => ['nullable', 'date'],
            'tanggal_sk_sampai' => ['nullable', 'date'],
        ]);

        $validator->validate();

        return $input;
    }
}
