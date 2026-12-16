<?php

namespace App\Http\Controllers;

use App\Http\Requests\PresensiHarianRequest;
use App\Models\Pegawai;
use App\Models\PresensiPegawai;
use App\Models\TahunAkademik;
use App\Models\UnitKerja;
use App\Services\ExcelService;
use App\Services\KalenderAkademikService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PresensiController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', PresensiPegawai::class);

        return view('sdm.presensi.index', $this->dataRekap($request));
    }

    public function eksporCsv(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', PresensiPegawai::class);

        $data = $this->dataRekap($request);

        return response()->streamDownload(function () use ($data) {
            $keluaran = fopen('php://output', 'w');
            fwrite($keluaran, "\xEF\xBB\xBF");
            fputcsv($keluaran, ['NIP', 'Nama', 'Unit Kerja', 'Periode', 'Hadir', 'Telat', 'Izin/Sakit/Cuti', 'Dinas Luar', 'Alfa', 'Hari Tercatat'], ';');

            foreach ($data['rekap'] as $baris) {
                fputcsv($keluaran, [
                    $baris['pegawai']->nip,
                    $baris['pegawai']->nama,
                    $baris['pegawai']->unitKerja?->nama ?? '-',
                    $data['bulan'],
                    $baris['hadir'],
                    $baris['telat'],
                    $baris['izin'],
                    $baris['dinas_luar'],
                    $baris['alfa'],
                    $baris['hari_tercatat'],
                ], ';');
            }

            fclose($keluaran);
        }, 'rekap-presensi-'.$data['bulan'].'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function eksporXlsx(Request $request, ExcelService $excel): BinaryFileResponse
    {
        $this->authorize('viewAny', PresensiPegawai::class);

        $data = $this->dataRekap($request);

        $baris = $data['rekap']->map(fn (array $item) => [
            $item['pegawai']->nip,
            $item['pegawai']->nama,
            $item['pegawai']->unitKerja?->nama ?? '-',
            $data['bulan'],
            (int) $item['hadir'],
            (int) $item['telat'],
            (int) $item['izin'],
            (int) $item['dinas_luar'],
            (int) $item['alfa'],
            (int) $item['hari_tercatat'],
        ])->all();

        return $excel->ekspor(
            'rekap-presensi-'.$data['bulan'].'.xlsx',
            'Presensi',
            ['NIP', 'Nama', 'Unit Kerja', 'Periode', 'Hadir', 'Telat', 'Izin/Sakit/Cuti', 'Dinas Luar', 'Alfa', 'Hari Tercatat'],
            $baris,
            [0 => 20, 1 => 30, 2 => 24, 3 => 12, 4 => 10, 5 => 10, 6 => 18, 7 => 12, 8 => 10, 9 => 14],
            [4 => '0', 5 => '0', 6 => '0', 7 => '0', 8 => '0', 9 => '0'],
        );
    }

    public function harian(Request $request): View
    {
        $this->authorize('kelola', PresensiPegawai::class);

        $tanggal = $request->query('tanggal', now()->toDateString());

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $tanggal = now()->toDateString();
        }

        $pegawai = Pegawai::query()->with('unitKerja')->orderBy('nama')->get();

        $tersimpan = PresensiPegawai::query()
            ->whereDate('tanggal', $tanggal)
            ->get()
            ->keyBy('pegawai_id');

        return view('sdm.presensi.harian', compact('pegawai', 'tanggal', 'tersimpan'));
    }

    public function simpanHarian(PresensiHarianRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $tanggal = $data['tanggal'];

        Collection::make($data['presensi'] ?? [])->each(function (array $baris) use ($tanggal) {
            PresensiPegawai::updateOrCreate(
                ['pegawai_id' => $baris['pegawai_id'], 'tanggal' => $tanggal],
                [
                    'status' => $baris['status'],
                    'jam_masuk' => $baris['jam_masuk'] ?? null,
                    'jam_pulang' => $baris['jam_pulang'] ?? null,
                ],
            );
        });

        return redirect()
            ->route('sdm.presensi.harian', ['tanggal' => $tanggal])
            ->with('sukses', 'Presensi tanggal '.Carbon::parse($tanggal)->format('d/m/Y').' disimpan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function dataRekap(Request $request): array
    {
        $pengguna = $request->user();
        $bulan = $this->bulanValid($request->query('bulan'));

        $mulai = Carbon::createFromFormat('Y-m-d', $bulan.'-01')->startOfMonth();
        $selesai = $mulai->copy()->endOfMonth();

        $pegawai = Pegawai::query()
            ->when($pengguna->isDosen(), fn ($query) => $query->whereKey($pengguna->pegawai_id ?? 0))
            ->when($pengguna->isOperatorProdi(), fn ($query) => $query->where('prodi_id', $pengguna->prodi_id))
            ->when($request->filled('unit_kerja_id'), fn ($query) => $query->where('unit_kerja_id', $request->integer('unit_kerja_id')))
            ->when($request->filled('q'), fn ($query) => $query->where('nama', 'like', '%'.$request->query('q').'%'))
            ->with([
                'unitKerja',
                'presensi' => fn ($query) => $query->whereBetween('tanggal', [$mulai->toDateString(), $selesai->toDateString()])
                    ->orderBy('tanggal'),
            ])
            ->orderBy('nama')
            ->get();

        $rekap = $pegawai->map(fn (Pegawai $item) => [
            'pegawai' => $item,
            'hadir' => $item->presensi->where('status', 'hadir')->count(),
            'telat' => $item->presensi->where('status', 'telat')->count(),
            'izin' => $item->presensi->whereIn('status', ['izin', 'sakit', 'cuti'])->count(),
            'dinas_luar' => $item->presensi->where('status', 'dinas_luar')->count(),
            'alfa' => $item->presensi->where('status', 'alfa')->count(),
            'hari_tercatat' => $item->presensi->count(),
        ]);

        return [
            'bulan' => $bulan,
            'rekap' => $rekap,
            'unitKerja' => UnitKerja::orderBy('nama')->get(),
            'filter' => [
                'unit_kerja_id' => $request->query('unit_kerja_id'),
                'q' => $request->query('q'),
            ],
            'ringkasan' => [
                'telat' => (int) $rekap->sum('telat'),
                'alfa' => (int) $rekap->sum('alfa'),
                'hadir' => (int) $rekap->sum('hadir'),
            ],
            'dosen' => $pengguna->isDosen(),
            'kalender' => $this->kalenderAkademik(),
        ];
    }

    /**
     * @return array{tahun:string, mulai:Carbon, selesai:Carbon, bulan:array<int, array{bulan:int, tahun:int, label:string}>}|null
     */
    private function kalenderAkademik(): ?array
    {
        $tahun = TahunAkademik::aktif()->first();

        if ($tahun === null) {
            return null;
        }

        $service = app(KalenderAkademikService::class);
        [$mulai, $selesai] = $service->rentang($tahun);

        return [
            'tahun' => $tahun->label,
            'mulai' => $mulai,
            'selesai' => $selesai,
            'bulan' => $service->daftarBulan($tahun),
        ];
    }

    private function bulanValid(?string $bulan): string
    {
        if ($bulan !== null && preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            return $bulan;
        }

        $kalender = $this->kalenderAkademik();
        $bulanIni = now()->format('Y-m');

        if ($kalender !== null) {
            $daftar = array_column($kalender['bulan'], 'label');

            if (in_array($bulanIni, $daftar, true)) {
                return $bulanIni;
            }

            if ($daftar !== []) {
                return $daftar[0];
            }
        }

        return $bulanIni;
    }
}
