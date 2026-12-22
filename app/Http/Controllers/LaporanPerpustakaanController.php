<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use App\Models\KategoriBuku;
use App\Models\Peminjaman;
use App\Services\LaporanPerpustakaanService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LaporanPerpustakaanController extends Controller
{
    public function index(Request $request, LaporanPerpustakaanService $laporanService): View
    {
        $this->authorize('proses', Peminjaman::class);

        $filter = $this->validasiFilter($request, $laporanService);
        $hasil = $laporanService->untukHalaman($filter);

        return view('perpustakaan.laporan.index', [
            'filter' => $filter,
            'jenis' => $filter['jenis'],
            'daftarJenis' => LaporanPerpustakaanService::JENIS_LAPORAN,
            'infoJenis' => LaporanPerpustakaanService::JENIS_LAPORAN[$filter['jenis']],
            'opsiStatus' => $laporanService->opsiStatus($filter['jenis']),
            'daftarKategori' => KategoriBuku::query()->orderBy('kode')->orderBy('nama')->get(),
            'kategoriTeks' => Buku::query()
                ->whereNotNull('kategori')
                ->whereNull('kategori_buku_id')
                ->distinct()
                ->orderBy('kategori')
                ->pluck('kategori'),
            'ringkasan' => $hasil['ringkasan'],
            'data' => $hasil['data'],
            'pengaturan' => $hasil['pengaturan'],
            'laporanService' => $laporanService,
        ]);
    }

    public function eksporXlsx(Request $request, LaporanPerpustakaanService $laporanService): BinaryFileResponse
    {
        $this->authorize('proses', Peminjaman::class);

        $filter = $this->validasiFilter($request, $laporanService);

        return $laporanService->eksporXlsx($filter);
    }

    public function eksporCsv(Request $request, LaporanPerpustakaanService $laporanService): BinaryFileResponse
    {
        $this->authorize('proses', Peminjaman::class);

        $filter = $this->validasiFilter($request, $laporanService);

        return $laporanService->eksporCsv($filter);
    }

    /**
     * @return array{jenis:string, dari:string, sampai:string, kategori:string, status:string}
     */
    private function validasiFilter(Request $request, LaporanPerpustakaanService $laporanService): array
    {
        $data = $request->validate([
            'jenis' => ['nullable', 'string', Rule::in(array_keys(LaporanPerpustakaanService::JENIS_LAPORAN))],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            'kategori' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'string', 'max:40'],
        ], [
            'sampai.after_or_equal' => 'Tanggal sampai tidak boleh lebih awal dari tanggal dari.',
        ]);

        return $laporanService->normalisasiFilter($data);
    }
}
