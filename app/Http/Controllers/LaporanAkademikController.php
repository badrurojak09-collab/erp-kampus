<?php

namespace App\Http\Controllers;

use App\Models\Prodi;
use App\Models\Skripsi;
use App\Models\TahunAkademik;
use App\Models\Wisuda;
use App\Models\WisudaPeserta;
use App\Models\Yudisium;
use App\Services\ExcelService;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class LaporanAkademikController extends Controller
{
    public function index(Request $request): View
    {
        $this->pastikanBoleh();

        $filter = $this->filter($request);

        return view('laporan-akademik.index', [
            'filter' => $filter,
            'prodi' => Prodi::orderBy('nama')->get(),
            'tahunAkademik' => TahunAkademik::orderByDesc('tahun')->orderByDesc('semester')->get(),
            'wisuda' => Wisuda::orderByDesc('tahun_wisuda')->get(),
            'skripsi' => $this->dataSkripsi($filter),
            'sidang' => $this->dataSidang($filter),
            'yudisium' => $this->dataYudisium($filter),
            'pesertaWisuda' => $this->dataWisuda($filter),
            'bolehPilihProdi' => ! $request->user()->isOperatorProdi(),
        ]);
    }

    public function skripsiCetak(Request $request, PdfService $pdf): Response
    {
        return $this->renderSkripsi($request, $pdf, false);
    }

    public function skripsiPdf(Request $request, PdfService $pdf): Response
    {
        return $this->renderSkripsi($request, $pdf, true);
    }

    public function skripsiXlsx(Request $request, ExcelService $excel): BinaryFileResponse
    {
        $this->pastikanBoleh();
        $baris = $this->dataSkripsi($this->filter($request))->map(fn (array $item) => [
            $item['nim'], $item['nama'], $item['prodi'], $item['tahun'], $item['judul'], $item['bidang'],
            $item['pembimbing1'], $item['pembimbing2'], $item['penguji1'], $item['status'], $item['tanggal_pengajuan'],
        ])->all();

        return $excel->ekspor(
            'laporan-pengajuan-skripsi.xlsx',
            'Pengajuan Skripsi',
            ['NIM', 'Nama', 'Prodi', 'Tahun Akademik', 'Judul', 'Bidang', 'Pembimbing 1', 'Pembimbing 2', 'Penguji 1', 'Status', 'Tanggal Pengajuan'],
            $baris,
            [0 => 16, 1 => 28, 2 => 28, 3 => 22, 4 => 60, 5 => 24, 6 => 28, 7 => 28, 8 => 28, 9 => 18, 10 => 14],
        );
    }

    public function sidangCetak(Request $request, PdfService $pdf): Response
    {
        return $this->renderSidang($request, $pdf, false);
    }

    public function sidangPdf(Request $request, PdfService $pdf): Response
    {
        return $this->renderSidang($request, $pdf, true);
    }

    public function sidangXlsx(Request $request, ExcelService $excel): BinaryFileResponse
    {
        $this->pastikanBoleh();
        $baris = $this->dataSidang($this->filter($request))->map(fn (array $item) => [
            $item['nim'], $item['nama'], $item['prodi'], $item['judul'], $item['tanggal_sidang'],
            $item['jam_sidang'], $item['ruang_sidang'], $item['pembimbing1'], $item['penguji1'],
            $item['nilai_akhir'], $item['nilai_huruf'], $item['status'],
        ])->all();

        return $excel->ekspor(
            'laporan-jadwal-sidang.xlsx',
            'Jadwal Sidang',
            ['NIM', 'Nama', 'Prodi', 'Judul', 'Tanggal Sidang', 'Jam', 'Ruang', 'Pembimbing 1', 'Penguji 1', 'Nilai', 'Huruf', 'Status'],
            $baris,
            [0 => 16, 1 => 28, 2 => 28, 3 => 60, 4 => 14, 5 => 8, 6 => 20, 7 => 28, 8 => 28, 9 => 10, 10 => 8, 11 => 18],
            [9 => '#,##0.00'],
        );
    }

    public function yudisiumCetak(Request $request, PdfService $pdf): Response
    {
        return $this->renderYudisium($request, $pdf, false);
    }

    public function yudisiumPdf(Request $request, PdfService $pdf): Response
    {
        return $this->renderYudisium($request, $pdf, true);
    }

    public function yudisiumXlsx(Request $request, ExcelService $excel): BinaryFileResponse
    {
        $this->pastikanBoleh();
        $baris = $this->dataYudisium($this->filter($request))->map(fn (array $item) => [
            $item['nim'], $item['nama'], $item['prodi'], $item['tahun'], $item['periode'], $item['tanggal_yudisium'],
            $item['ipk'], $item['total_sks'], $item['nomor_ijazah'], $item['gelar'], $item['nomor_sk'],
        ])->all();

        return $excel->ekspor(
            'laporan-lulus-yudisium.xlsx',
            'Lulus Yudisium',
            ['NIM', 'Nama', 'Prodi', 'Tahun Akademik', 'Periode', 'Tanggal Yudisium', 'IPK', 'Total SKS', 'Nomor Ijazah', 'Gelar', 'Nomor SK'],
            $baris,
            [0 => 16, 1 => 28, 2 => 28, 3 => 22, 4 => 22, 5 => 14, 6 => 8, 7 => 10, 8 => 24, 9 => 30, 10 => 24],
            [6 => '#,##0.00'],
        );
    }

    public function wisudaCetak(Request $request, PdfService $pdf): Response
    {
        return $this->renderWisuda($request, $pdf, false);
    }

    public function wisudaPdf(Request $request, PdfService $pdf): Response
    {
        return $this->renderWisuda($request, $pdf, true);
    }

    public function wisudaXlsx(Request $request, ExcelService $excel): BinaryFileResponse
    {
        $this->pastikanBoleh();
        $baris = $this->dataWisuda($this->filter($request))->map(fn (array $item) => [
            $item['tahun_wisuda'], $item['nim'], $item['nama'], $item['prodi'], $item['tanggal_daftar'],
            $item['status'], $item['jumlah_tamu'], $item['catatan'],
        ])->all();

        return $excel->ekspor(
            'laporan-peserta-wisuda.xlsx',
            'Peserta Wisuda',
            ['Tahun Wisuda', 'NIM', 'Nama', 'Prodi', 'Tanggal Daftar', 'Status', 'Jumlah Tamu', 'Catatan'],
            $baris,
            [0 => 12, 1 => 16, 2 => 28, 3 => 28, 4 => 14, 5 => 16, 6 => 12, 7 => 30],
        );
    }

    private function renderSkripsi(Request $request, PdfService $pdf, bool $unduh): Response
    {
        $this->pastikanBoleh();
        $data = $this->dataSkripsi($this->filter($request));

        return $pdf->render('laporan-akademik.pdf', [
            'judul' => 'Daftar Pengajuan Skripsi',
            'keterangan' => $this->teksFilter($request),
            'kolom' => ['NIM', 'Nama', 'Prodi', 'Judul', 'Pembimbing 1', 'Penguji 1', 'Status'],
            'baris' => $data->map(fn (array $item) => [
                $item['nim'], $item['nama'], $item['prodi'], $item['judul'],
                $item['pembimbing1'], $item['penguji1'], $item['status'],
            ])->all(),
        ], 'laporan-pengajuan-skripsi.pdf', $unduh);
    }

    private function renderSidang(Request $request, PdfService $pdf, bool $unduh): Response
    {
        $this->pastikanBoleh();
        $data = $this->dataSidang($this->filter($request));

        return $pdf->render('laporan-akademik.pdf', [
            'judul' => 'Daftar Jadwal Sidang Skripsi',
            'keterangan' => $this->teksFilter($request),
            'kolom' => ['NIM', 'Nama', 'Prodi', 'Judul', 'Tanggal', 'Jam', 'Ruang', 'Pembimbing 1', 'Penguji 1'],
            'baris' => $data->map(fn (array $item) => [
                $item['nim'], $item['nama'], $item['prodi'], $item['judul'],
                $item['tanggal_sidang'], $item['jam_sidang'], $item['ruang_sidang'],
                $item['pembimbing1'], $item['penguji1'],
            ])->all(),
        ], 'laporan-jadwal-sidang.pdf', $unduh);
    }

    private function renderYudisium(Request $request, PdfService $pdf, bool $unduh): Response
    {
        $this->pastikanBoleh();
        $data = $this->dataYudisium($this->filter($request));

        return $pdf->render('laporan-akademik.pdf', [
            'judul' => 'Daftar Lulus Yudisium',
            'keterangan' => $this->teksFilter($request),
            'kolom' => ['NIM', 'Nama', 'Prodi', 'Tahun Akademik', 'Tanggal Yudisium', 'IPK', 'SKS', 'Nomor Ijazah'],
            'baris' => $data->map(fn (array $item) => [
                $item['nim'], $item['nama'], $item['prodi'], $item['tahun'], $item['tanggal_yudisium'],
                $item['ipk'], $item['total_sks'], $item['nomor_ijazah'],
            ])->all(),
        ], 'laporan-lulus-yudisium.pdf', $unduh);
    }

    private function renderWisuda(Request $request, PdfService $pdf, bool $unduh): Response
    {
        $this->pastikanBoleh();
        $data = $this->dataWisuda($this->filter($request));

        return $pdf->render('laporan-akademik.pdf', [
            'judul' => 'Daftar Peserta Wisuda',
            'keterangan' => $this->teksFilter($request),
            'kolom' => ['Tahun', 'NIM', 'Nama', 'Prodi', 'Tanggal Daftar', 'Status', 'Tamu'],
            'baris' => $data->map(fn (array $item) => [
                $item['tahun_wisuda'], $item['nim'], $item['nama'], $item['prodi'],
                $item['tanggal_daftar'], $item['status'], $item['jumlah_tamu'],
            ])->all(),
        ], 'laporan-peserta-wisuda.pdf', $unduh);
    }

    private function pastikanBoleh(): void
    {
        abort_unless(
            request()->user()?->isAdminAkademik() || request()->user()?->isOperatorProdi(),
            403,
        );
    }

    /**
     * @return array{prodi_id:int|null, tahun_akademik_id:int|null, wisuda_id:int|null}
     */
    private function filter(Request $request): array
    {
        $pengguna = $request->user();

        $prodiId = $pengguna->isOperatorProdi()
            ? $pengguna->prodi_id
            : ($request->filled('prodi_id') ? $request->integer('prodi_id') : null);

        return [
            'prodi_id' => $prodiId,
            'tahun_akademik_id' => $request->filled('tahun_akademik_id') ? $request->integer('tahun_akademik_id') : null,
            'wisuda_id' => $request->filled('wisuda_id') ? $request->integer('wisuda_id') : null,
        ];
    }

    private function teksFilter(Request $request): string
    {
        $filter = $this->filter($request);
        $bagian = [];

        if ($filter['prodi_id'] !== null) {
            $bagian[] = 'Prodi: '.(Prodi::find($filter['prodi_id'])?->nama ?? '-');
        }

        if ($filter['tahun_akademik_id'] !== null) {
            $bagian[] = 'Tahun Akademik: '.(TahunAkademik::find($filter['tahun_akademik_id'])?->label ?? '-');
        }

        if ($filter['wisuda_id'] !== null) {
            $bagian[] = 'Periode Wisuda: '.(Wisuda::find($filter['wisuda_id'])?->tahun_wisuda ?? '-');
        }

        return $bagian === [] ? 'Semua data' : implode(' · ', $bagian);
    }

    /**
     * @param  array{prodi_id:int|null, tahun_akademik_id:int|null, wisuda_id:int|null}  $filter
     * @return Collection<int, array<string, mixed>>
     */
    private function dataSkripsi(array $filter): Collection
    {
        return Skripsi::query()
            ->with(['mahasiswa.prodi', 'tahunAkademik', 'pembimbing1', 'pembimbing2', 'penguji1'])
            ->when($filter['prodi_id'] !== null, fn ($query) => $query->whereHas(
                'mahasiswa',
                fn ($sub) => $sub->where('prodi_id', $filter['prodi_id']),
            ))
            ->when($filter['tahun_akademik_id'] !== null, fn ($query) => $query->where('tahun_akademik_id', $filter['tahun_akademik_id']))
            ->orderByDesc('id')
            ->get()
            ->map(fn (Skripsi $item) => [
                'nim' => $item->mahasiswa?->nim ?? '-',
                'nama' => $item->mahasiswa?->nama ?? '-',
                'prodi' => $item->mahasiswa?->prodi?->nama ?? '-',
                'tahun' => $item->tahunAkademik?->label ?? '-',
                'judul' => $item->judul,
                'bidang' => $item->bidang ?? '-',
                'pembimbing1' => $item->pembimbing1?->nama ?? '-',
                'pembimbing2' => $item->pembimbing2?->nama ?? '-',
                'penguji1' => $item->penguji1?->nama ?? '-',
                'status' => $item->label_status,
                'tanggal_pengajuan' => $item->tanggal_pengajuan?->format('d/m/Y') ?? '-',
            ]);
    }

    /**
     * @param  array{prodi_id:int|null, tahun_akademik_id:int|null, wisuda_id:int|null}  $filter
     * @return Collection<int, array<string, mixed>>
     */
    private function dataSidang(array $filter): Collection
    {
        return Skripsi::query()
            ->with(['mahasiswa.prodi', 'pembimbing1', 'penguji1'])
            ->whereNotNull('tanggal_sidang')
            ->when($filter['prodi_id'] !== null, fn ($query) => $query->whereHas(
                'mahasiswa',
                fn ($sub) => $sub->where('prodi_id', $filter['prodi_id']),
            ))
            ->when($filter['tahun_akademik_id'] !== null, fn ($query) => $query->where('tahun_akademik_id', $filter['tahun_akademik_id']))
            ->orderBy('tanggal_sidang')
            ->orderBy('jam_sidang')
            ->get()
            ->map(fn (Skripsi $item) => [
                'nim' => $item->mahasiswa?->nim ?? '-',
                'nama' => $item->mahasiswa?->nama ?? '-',
                'prodi' => $item->mahasiswa?->prodi?->nama ?? '-',
                'judul' => $item->judul,
                'tanggal_sidang' => $item->tanggal_sidang?->format('d/m/Y') ?? '-',
                'jam_sidang' => $item->jam_sidang ?? '-',
                'ruang_sidang' => $item->ruang_sidang ?? '-',
                'pembimbing1' => $item->pembimbing1?->nama ?? '-',
                'penguji1' => $item->penguji1?->nama ?? '-',
                'nilai_akhir' => $item->nilai_akhir !== null ? (float) $item->nilai_akhir : '-',
                'nilai_huruf' => $item->nilai_huruf ?? '-',
                'status' => $item->label_status,
            ]);
    }

    /**
     * @param  array{prodi_id:int|null, tahun_akademik_id:int|null, wisuda_id:int|null}  $filter
     * @return Collection<int, array<string, mixed>>
     */
    private function dataYudisium(array $filter): Collection
    {
        return Yudisium::query()
            ->with(['mahasiswa.prodi', 'tahunAkademik'])
            ->where('status', 'lulus_yudisium')
            ->when($filter['prodi_id'] !== null, fn ($query) => $query->whereHas(
                'mahasiswa',
                fn ($sub) => $sub->where('prodi_id', $filter['prodi_id']),
            ))
            ->when($filter['tahun_akademik_id'] !== null, fn ($query) => $query->where('tahun_akademik_id', $filter['tahun_akademik_id']))
            ->orderByDesc('tanggal_yudisium')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Yudisium $item) => [
                'nim' => $item->mahasiswa?->nim ?? '-',
                'nama' => $item->mahasiswa?->nama ?? '-',
                'prodi' => $item->mahasiswa?->prodi?->nama ?? '-',
                'tahun' => $item->tahunAkademik?->label ?? '-',
                'periode' => $item->periode,
                'tanggal_yudisium' => $item->tanggal_yudisium?->format('d/m/Y') ?? '-',
                'ipk' => $item->ipk !== null ? (float) $item->ipk : '-',
                'total_sks' => $item->total_sks ?? 0,
                'nomor_ijazah' => $item->nomor_ijazah ?? '-',
                'gelar' => $item->gelar ?? '-',
                'nomor_sk' => $item->nomor_sk ?? '-',
            ]);
    }

    /**
     * @param  array{prodi_id:int|null, tahun_akademik_id:int|null, wisuda_id:int|null}  $filter
     * @return Collection<int, array<string, mixed>>
     */
    private function dataWisuda(array $filter): Collection
    {
        return WisudaPeserta::query()
            ->with(['wisuda', 'mahasiswa.prodi'])
            ->when($filter['wisuda_id'] !== null, fn ($query) => $query->where('wisuda_id', $filter['wisuda_id']))
            ->when($filter['prodi_id'] !== null, fn ($query) => $query->whereHas(
                'mahasiswa',
                fn ($sub) => $sub->where('prodi_id', $filter['prodi_id']),
            ))
            ->orderByDesc('id')
            ->get()
            ->map(fn (WisudaPeserta $item) => [
                'tahun_wisuda' => $item->wisuda?->tahun_wisuda ?? '-',
                'nim' => $item->mahasiswa?->nim ?? '-',
                'nama' => $item->mahasiswa?->nama ?? '-',
                'prodi' => $item->mahasiswa?->prodi?->nama ?? '-',
                'tanggal_daftar' => $item->tanggal_daftar?->format('d/m/Y') ?? '-',
                'status' => $item->label_status,
                'jumlah_tamu' => $item->jumlah_tamu,
                'catatan' => $item->catatan ?? '-',
            ]);
    }
}
