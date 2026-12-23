<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use App\Models\User;
use App\Services\LaporanPengajarService;
use App\Services\PdfService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class LaporanPengajarController extends Controller
{
    public function index(Request $request, LaporanPengajarService $laporanService): View
    {
        $pengguna = $request->user();
        abort_unless(
            $pengguna !== null
            && ($pengguna->isAdminAkademik() || $pengguna->isAdminSdm() || $pengguna->isOperatorProdi()),
            403,
        );

        $input = $this->validasiFilter($request);
        $filter = $laporanService->normalisasiFilter($input, $pengguna);
        $hasil = $laporanService->susunLaporan($filter);

        $adalahOperator = $pengguna->isOperatorProdi() && ! $pengguna->isAdminAkademik() && ! $pengguna->isAdminSdm();

        $daftarProdi = Prodi::query()
            ->when($adalahOperator, fn (Builder $query) => $query->where('id', $pengguna->prodi_id ?? 0))
            ->orderBy('nama')
            ->get();

        $daftarDosen = Dosen::query()
            ->when($adalahOperator, fn (Builder $query) => $query->where('prodi_id', $pengguna->prodi_id ?? 0))
            ->when(! $adalahOperator && $filter['prodi_id'] !== null, fn (Builder $query) => $query->where('prodi_id', $filter['prodi_id']))
            ->orderBy('nama')
            ->get();

        return view('laporan-pengajar.index', [
            'filter' => $filter,
            'queryEkspor' => $this->queryEkspor($filter, false),
            'tahunAkademik' => $this->daftarTahunAkademik(),
            'prodi' => $daftarProdi,
            'daftarDosen' => $daftarDosen,
            'bolehPilihProdi' => ! $adalahOperator,
            'grupDosen' => $hasil['dosen'],
            'ringkasan' => $hasil['ringkasan'],
            'bagian' => $filter['bagian'],
            'daftarBagian' => LaporanPengajarService::BAGIAN,
            'keteranganFilter' => $laporanService->teksFilter($filter),
        ]);
    }

    public function saya(Request $request, LaporanPengajarService $laporanService): View
    {
        $pengguna = $request->user();
        abort_unless($pengguna !== null && $pengguna->isDosen(), 403);

        $input = $request->validate([
            'tahun_akademik_id' => ['nullable', 'integer'],
            'bagian' => ['nullable', 'string', 'max:20'],
        ]);

        $filter = $laporanService->normalisasiFilter($input, $pengguna, true);
        $dosen = $pengguna->dosen;

        $laporan = $dosen !== null
            ? $laporanService->laporanUntukDosen($dosen, $filter['tahun_akademik_id'], $filter['bagian'])
            : [
                'dosen' => null,
                'baris' => collect(),
                'ringkasan' => [
                    'total_kelas' => 0,
                    'total_sks' => 0,
                    'total_mahasiswa' => 0,
                    'rata_rata_kehadiran' => null,
                ],
            ];

        return view('laporan-pengajar.saya', [
            'filter' => $filter,
            'queryEkspor' => $this->queryEkspor($filter, true),
            'tahunAkademik' => $this->daftarTahunAkademik(),
            'dosen' => $laporan['dosen'],
            'baris' => $laporan['baris'],
            'ringkasan' => $laporan['ringkasan'],
            'bagian' => $filter['bagian'],
            'daftarBagian' => LaporanPengajarService::BAGIAN,
            'keteranganFilter' => $laporanService->teksFilter($filter, true),
        ]);
    }

    public function eksporXlsx(Request $request, LaporanPengajarService $laporanService): BinaryFileResponse
    {
        [$filter, $modeSaya] = $this->siapkanFilterEkspor($request, $laporanService);

        return $laporanService->eksporXlsx($filter, $modeSaya);
    }

    public function eksporCsv(Request $request, LaporanPengajarService $laporanService): BinaryFileResponse
    {
        [$filter, $modeSaya] = $this->siapkanFilterEkspor($request, $laporanService);

        return $laporanService->eksporCsv($filter, $modeSaya);
    }

    public function pdf(Request $request, LaporanPengajarService $laporanService, PdfService $pdf): Response
    {
        [$filter, $modeSaya] = $this->siapkanFilterEkspor($request, $laporanService);
        $hasil = $laporanService->susunLaporan($filter);

        return $pdf->render('laporan-pengajar.pdf', [
            'judul' => $laporanService->judulLaporan($filter['bagian'], $modeSaya),
            'keterangan' => $laporanService->teksFilter($filter, $modeSaya),
            'modeSaya' => $modeSaya,
            'bagian' => $filter['bagian'],
            'grupDosen' => $hasil['dosen'],
            'ringkasan' => $hasil['ringkasan'],
        ], $laporanService->namaBerkas('pdf', $modeSaya, $filter), ! $request->boolean('pratinjau'));
    }

    /**
     * @return array{0:array{tahun_akademik_id:int|null, prodi_id:int|null, dosen_id:int|null, cari:string}, 1:bool}
     */
    private function siapkanFilterEkspor(Request $request, LaporanPengajarService $laporanService): array
    {
        $pengguna = $request->user();
        $this->pastikanBolehEkspor($pengguna);

        $input = $this->validasiFilter($request);
        $hanyaDosen = $pengguna->isDosen()
            && ! $pengguna->isAdminAkademik()
            && ! $pengguna->isAdminSdm()
            && ! $pengguna->isOperatorProdi();
        $modeSaya = $hanyaDosen || ($pengguna->isDosen() && $request->boolean('saya'));

        return [
            $laporanService->normalisasiFilter($input, $pengguna, $modeSaya),
            $modeSaya,
        ];
    }

    private function pastikanBolehEkspor(?User $pengguna): void
    {
        abort_unless(
            $pengguna !== null
            && ($pengguna->isAdminAkademik() || $pengguna->isAdminSdm() || $pengguna->isOperatorProdi() || $pengguna->isDosen()),
            403,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function validasiFilter(Request $request): array
    {
        return $request->validate([
            'tahun_akademik_id' => ['nullable', 'integer'],
            'prodi_id' => ['nullable', 'integer'],
            'dosen_id' => ['nullable', 'integer'],
            'cari' => ['nullable', 'string', 'max:100'],
            'bagian' => ['nullable', 'string', 'max:20'],
        ]);
    }

    /**
     * @param  array{tahun_akademik_id:int|null, prodi_id:int|null, dosen_id:int|null, cari:string}  $filter
     * @return array<string, string|int>
     */
    private function queryEkspor(array $filter, bool $modeSaya): array
    {
        $query = [
            'tahun_akademik_id' => $filter['tahun_akademik_id'] ?? '',
            'bagian' => $filter['bagian'] ?? 'pengajaran',
        ];

        if ($modeSaya) {
            $query['saya'] = 1;

            return $query;
        }

        if ($filter['prodi_id'] !== null) {
            $query['prodi_id'] = $filter['prodi_id'];
        }

        if ($filter['dosen_id'] !== null) {
            $query['dosen_id'] = $filter['dosen_id'];
        }

        if ($filter['cari'] !== '') {
            $query['cari'] = $filter['cari'];
        }

        return $query;
    }

    private function daftarTahunAkademik()
    {
        return TahunAkademik::query()
            ->orderByDesc('tahun')
            ->orderByDesc('semester')
            ->orderByDesc('id')
            ->get();
    }
}
