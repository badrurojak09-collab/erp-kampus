<?php

namespace App\Http\Controllers;

use App\Models\BkdKegiatan;
use App\Models\Dosen;
use App\Models\LkdKegiatan;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use App\Models\User;
use App\Services\BkdService;
use App\Services\ExcelService;
use App\Services\LaporanPengajarService;
use App\Services\PdfService;
use App\Services\QrCodeService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class BkdController extends Controller
{
    public function lembar(Request $request, BkdService $service, LaporanPengajarService $laporan, QrCodeService $qr): View
    {
        return view('bkd.lembar', $this->siapkanDataLembar($request, $service, $laporan, $qr));
    }

    public function lembarCetak(Request $request, BkdService $service, LaporanPengajarService $laporan, QrCodeService $qr): View
    {
        return view('bkd.lembar-cetak', $this->siapkanDataLembar($request, $service, $laporan, $qr));
    }

    public function lembarPdf(Request $request, BkdService $service, LaporanPengajarService $laporan, QrCodeService $qr, PdfService $pdf): Response
    {
        $data = $this->siapkanDataLembar($request, $service, $laporan, $qr);
        abort_if($data['dosen'] === null || $data['data'] === null, 404, 'Pilih dosen terlebih dahulu.');

        return $pdf->render(
            'bkd.lembar-cetak',
            $data,
            $service->namaBerkasLembar('pdf', $data['dosen'], $data['tahun_akademik']),
            true,
        );
    }

    public function rekap(Request $request, BkdService $service, LaporanPengajarService $laporan): View
    {
        $pengguna = $request->user();
        $this->pastikanBolehRekap($pengguna);

        $filter = $this->filterRekap($request, $pengguna, $laporan);

        return view('bkd.rekap', [
            'filter' => $filter,
            'hasil' => $service->rekap($filter),
            'prodi' => $this->daftarProdi($pengguna),
            'tahunAkademik' => $this->daftarTahunAkademik(),
            'bolehPilihProdi' => $this->bolehPilihProdi($pengguna),
            'keteranganFilter' => $service->teksFilterRekap($filter),
        ]);
    }

    public function rekapXlsx(Request $request, BkdService $service, LaporanPengajarService $laporan, ExcelService $excel): BinaryFileResponse
    {
        $pengguna = $request->user();
        $this->pastikanBolehRekap($pengguna);

        $filter = $this->filterRekap($request, $pengguna, $laporan);
        $hasil = $service->rekap($filter);

        $baris = $hasil['baris']->map(fn (array $item) => [
            $item['nidn'],
            $item['nama'],
            $item['prodi'],
            $item['jabatan_akademik'],
            $item['sks_pengajaran'],
            $item['sks_penelitian'],
            $item['sks_pengabdian'],
            $item['sks_penunjang'],
            $item['sks_bimbingan'],
            $item['sks_penguji'],
            $item['sks_tugas'],
            $item['total_sks'],
            $item['status_beban_label'],
            $item['lkd_sks_memenuhi'],
            $item['lkd_sks_terpenuhi'],
            $item['lkd_sks_kinerja_lebih'],
            $item['lkd_jumlah_belum'],
        ])->all();

        $baris[] = [
            'TOTAL',
            $hasil['ringkasan']['total_dosen'].' dosen',
            '',
            '',
            $hasil['ringkasan']['sks_pengajaran'],
            $hasil['ringkasan']['sks_penelitian'],
            $hasil['ringkasan']['sks_pengabdian'],
            $hasil['ringkasan']['sks_penunjang'],
            $hasil['ringkasan']['sks_bimbingan'],
            $hasil['ringkasan']['sks_penguji'],
            $hasil['ringkasan']['sks_tugas'],
            $hasil['ringkasan']['total_sks'],
            '',
            $hasil['ringkasan']['lkd_sks_memenuhi'],
            $hasil['ringkasan']['lkd_sks_terpenuhi'],
            $hasil['ringkasan']['lkd_sks_kinerja_lebih'],
            $hasil['ringkasan']['lkd_jumlah_belum'],
        ];

        return $excel->ekspor(
            $service->namaBerkasRekap('xlsx', $filter),
            'Rekap BKD',
            ['NIDN', 'Nama Dosen', 'Program Studi', 'Jabatan Akademik', 'SKS Pengajaran', 'SKS Penelitian', 'SKS Pengabdian', 'SKS Penunjang', 'SKS Bimbingan', 'SKS Penguji', 'SKS Tugas Tambahan', 'Total SKS', 'Status Beban', 'LKD SKS Memenuhi', 'LKD SKS Terpenuhi (maks 16)', 'LKD Kinerja Lebih', 'LKD Belum Diverifikasi'],
            $baris,
            [1 => 16, 2 => 28, 3 => 28, 4 => 18, 5 => 14, 6 => 14, 7 => 14, 8 => 14, 9 => 14, 10 => 14, 11 => 16, 12 => 12, 13 => 14, 14 => 16, 15 => 20, 16 => 16, 17 => 18],
            [4 => '#,##0.00', 5 => '#,##0.00', 6 => '#,##0.00', 7 => '#,##0.00', 8 => '#,##0.00', 9 => '#,##0.00', 10 => '#,##0.00', 11 => '#,##0.00', 13 => '#,##0.00', 14 => '#,##0.00', 15 => '#,##0.00', 16 => '0'],
        );
    }

    public function rekapCsv(Request $request, BkdService $service, LaporanPengajarService $laporan): BinaryFileResponse
    {
        $pengguna = $request->user();
        $this->pastikanBolehRekap($pengguna);

        $filter = $this->filterRekap($request, $pengguna, $laporan);
        $hasil = $service->rekap($filter);

        $tmp = tempnam(sys_get_temp_dir(), 'csv-bkd-');
        $keluaran = fopen($tmp, 'w');
        fwrite($keluaran, "\xEF\xBB\xBF");
        fputcsv($keluaran, ['NIDN', 'Nama Dosen', 'Program Studi', 'Jabatan Akademik', 'SKS Pengajaran', 'SKS Penelitian', 'SKS Pengabdian', 'SKS Penunjang', 'SKS Bimbingan', 'SKS Penguji', 'SKS Tugas Tambahan', 'Total SKS', 'Status Beban', 'LKD SKS Memenuhi', 'LKD SKS Terpenuhi (maks 16)', 'LKD Kinerja Lebih', 'LKD Belum Diverifikasi'], ';');

        foreach ($hasil['baris'] as $item) {
            fputcsv($keluaran, [
                $this->amanCsv($item['nidn']),
                $this->amanCsv($item['nama']),
                $this->amanCsv($item['prodi']),
                $this->amanCsv($item['jabatan_akademik']),
                $item['sks_pengajaran'],
                $item['sks_penelitian'],
                $item['sks_pengabdian'],
                $item['sks_penunjang'],
                $item['sks_bimbingan'],
                $item['sks_penguji'],
                $item['sks_tugas'],
                $item['total_sks'],
                $item['status_beban_label'],
                $item['lkd_sks_memenuhi'],
                $item['lkd_sks_terpenuhi'],
                $item['lkd_sks_kinerja_lebih'],
                $item['lkd_jumlah_belum'],
            ], ';');
        }

        fputcsv($keluaran, [
            'TOTAL',
            $hasil['ringkasan']['total_dosen'].' dosen',
            '',
            '',
            $hasil['ringkasan']['sks_pengajaran'],
            $hasil['ringkasan']['sks_penelitian'],
            $hasil['ringkasan']['sks_pengabdian'],
            $hasil['ringkasan']['sks_penunjang'],
            $hasil['ringkasan']['sks_bimbingan'],
            $hasil['ringkasan']['sks_penguji'],
            $hasil['ringkasan']['sks_tugas'],
            $hasil['ringkasan']['total_sks'],
            '',
            $hasil['ringkasan']['lkd_sks_memenuhi'],
            $hasil['ringkasan']['lkd_sks_terpenuhi'],
            $hasil['ringkasan']['lkd_sks_kinerja_lebih'],
            $hasil['ringkasan']['lkd_jumlah_belum'],
        ], ';');

        fclose($keluaran);

        return response()->download($tmp, $service->namaBerkasRekap('csv', $filter), [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ])->deleteFileAfterSend(true);
    }

    public function rekapPdf(Request $request, BkdService $service, LaporanPengajarService $laporan, PdfService $pdf, QrCodeService $qr): Response
    {
        $pengguna = $request->user();
        $this->pastikanBolehRekap($pengguna);

        $filter = $this->filterRekap($request, $pengguna, $laporan);
        $url = route('bkd.rekap', array_filter([
            'prodi_id' => $filter['prodi_id'],
            'tahun_akademik_id' => $filter['tahun_akademik_id'],
        ], fn ($nilai) => $nilai !== null));

        return $pdf->render('bkd.rekap-cetak', [
            'filter' => $filter,
            'hasil' => $service->rekap($filter),
            'keterangan' => $service->teksFilterRekap($filter),
            'verifikasiUrl' => $url,
            'qrDataUri' => $qr->dataUri($url),
        ], $service->namaBerkasRekap('pdf', $filter), true);
    }

    /**
     * @return array<string, mixed>
     */
    private function siapkanDataLembar(Request $request, BkdService $service, LaporanPengajarService $laporan, QrCodeService $qr): array
    {
        $pengguna = $request->user();
        $this->pastikanBoleh($pengguna);

        $request->validate([
            'dosen_id' => ['nullable', 'integer'],
            'tahun_akademik_id' => ['nullable', 'integer'],
        ]);

        $tahunId = $this->resolveTahunAkademik($request, $laporan);
        $dosen = null;
        $hanyaDosen = $this->hanyaDosen($pengguna);

        if ($hanyaDosen) {
            $dosen = $pengguna->dosen;
        } elseif ($request->filled('dosen_id')) {
            $query = Dosen::query();
            if ($this->operatorProdi($pengguna)) {
                $query->where('prodi_id', $pengguna->prodi_id ?? 0);
            }
            $dosen = $query->find($request->integer('dosen_id'));
            abort_if($dosen === null, 403, 'Anda tidak dapat mengakses data dosen ini.');
        }

        $tahunAkademik = $tahunId !== null ? TahunAkademik::find($tahunId) : null;
        $data = $dosen !== null ? $service->lembar($dosen, $tahunId) : null;

        $verifikasiUrl = null;
        if ($dosen !== null) {
            $verifikasiUrl = route('bkd.lembar', array_filter([
                'dosen_id' => $dosen->id,
                'tahun_akademik_id' => $tahunId,
            ], fn ($nilai) => $nilai !== null));
        }

        $keterangan = [];
        if ($tahunAkademik !== null) {
            $keterangan[] = 'Tahun Akademik: '.$tahunAkademik->label;
        } else {
            $keterangan[] = 'Semua Tahun Akademik';
        }
        if ($dosen !== null) {
            $keterangan[] = 'Dosen: '.$dosen->nama.' ('.$dosen->nidn.')';
        }

        return [
            'dosen' => $dosen,
            'data' => $data,
            'filter' => [
                'dosen_id' => $dosen?->id,
                'tahun_akademik_id' => $tahunId,
            ],
            'tahun_akademik' => $tahunAkademik,
            'tahunAkademik' => $this->daftarTahunAkademik(),
            'daftarDosen' => $this->lingkupDosen($pengguna)->get(),
            'bolehPilihDosen' => ! $hanyaDosen,
            'hanyaDosen' => $hanyaDosen,
            'verifikasiUrl' => $verifikasiUrl,
            'qrDataUri' => $verifikasiUrl !== null ? $qr->dataUri($verifikasiUrl) : null,
            'keteranganFilter' => implode(' · ', $keterangan),
            'daftarJenis' => BkdKegiatan::JENIS,
            'daftarJenisLkd' => LkdKegiatan::JENIS,
            'daftarStatusLkd' => LkdKegiatan::STATUS,
            'adalahAsesorLkd' => $pengguna->isAdminSdm(),
        ];
    }

    /**
     * @return array{prodi_id:int|null, tahun_akademik_id:int|null, dosen_id:int|null}
     */
    private function filterRekap(Request $request, User $pengguna, LaporanPengajarService $laporan): array
    {
        $request->validate([
            'prodi_id' => ['nullable', 'integer'],
            'tahun_akademik_id' => ['nullable', 'integer'],
        ]);

        $prodiId = null;
        if ($this->operatorProdi($pengguna)) {
            $prodiId = $pengguna->prodi_id ?? 0;
        } elseif ($request->filled('prodi_id')) {
            $prodiId = $request->integer('prodi_id');
        }

        return [
            'prodi_id' => $prodiId,
            'tahun_akademik_id' => $this->resolveTahunAkademik($request, $laporan),
            'dosen_id' => null,
        ];
    }

    private function resolveTahunAkademik(Request $request, LaporanPengajarService $laporan): ?int
    {
        if ($request->query->has('tahun_akademik_id')) {
            $nilai = $request->query('tahun_akademik_id');

            return ($nilai !== null && $nilai !== '' && (int) $nilai > 0) ? (int) $nilai : null;
        }

        return $laporan->tahunAkademikAktifId();
    }

    private function pastikanBoleh(?User $pengguna): void
    {
        abort_unless(
            $pengguna !== null
            && ($pengguna->isAdminAkademik()
                || $pengguna->isAdminSdm()
                || $pengguna->isOperatorProdi()
                || $pengguna->isDosen()),
            403,
        );
    }

    private function pastikanBolehRekap(?User $pengguna): void
    {
        abort_unless(
            $pengguna !== null
            && ($pengguna->isAdminAkademik()
                || $pengguna->isAdminSdm()
                || $pengguna->isOperatorProdi()),
            403,
        );
    }

    private function hanyaDosen(User $pengguna): bool
    {
        return $pengguna->isDosen()
            && ! $pengguna->isAdminAkademik()
            && ! $pengguna->isAdminSdm()
            && ! $pengguna->isOperatorProdi();
    }

    private function operatorProdi(User $pengguna): bool
    {
        return $pengguna->isOperatorProdi()
            && ! $pengguna->isAdminAkademik()
            && ! $pengguna->isAdminSdm();
    }

    private function bolehPilihProdi(User $pengguna): bool
    {
        return ! $this->operatorProdi($pengguna);
    }

    private function lingkupDosen(User $pengguna): Builder
    {
        $query = Dosen::query()->with('prodi')->orderBy('nama');

        if ($this->hanyaDosen($pengguna)) {
            $query->where('id', $pengguna->dosen?->id ?? 0);
        } elseif ($this->operatorProdi($pengguna)) {
            $query->where('prodi_id', $pengguna->prodi_id ?? 0);
        }

        return $query;
    }

    private function daftarProdi(User $pengguna)
    {
        return Prodi::query()
            ->when($this->operatorProdi($pengguna), fn (Builder $query) => $query->where('id', $pengguna->prodi_id ?? 0))
            ->orderBy('nama')
            ->get();
    }

    private function daftarTahunAkademik()
    {
        return TahunAkademik::query()
            ->orderByDesc('tahun')
            ->orderByDesc('semester')
            ->orderByDesc('id')
            ->get();
    }

    private function amanCsv(mixed $nilai): string
    {
        $teks = (string) ($nilai ?? '');

        if ($teks !== '' && in_array($teks[0], ['=', '+', '-', '@'], true)) {
            return "'".$teks;
        }

        return $teks;
    }
}
