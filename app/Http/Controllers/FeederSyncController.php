<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\FeederSinkronLog;
use App\Models\Kelas;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\PengaturanSistem;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use App\Services\ExcelService;
use App\Services\Feeder\FeederSyncService;
use App\Services\Feeder\PreflightService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FeederSyncController extends Controller
{
    public function index(Request $request, FeederSyncService $sync, PreflightService $preflight): View
    {
        $pengaturan = PengaturanSistem::aktif();
        $this->authorize('view', $pengaturan);

        $jenis = (string) $request->query('data', 'prodi');

        if (! in_array($jenis, FeederSyncService::JENIS_MAPPING, true)) {
            $jenis = 'prodi';
        }

        $modulTersedia = (array) config('feeder.modul', []);
        $terakhir = [];

        foreach (array_keys($modulTersedia) as $modul) {
            $terakhir[$modul] = FeederSinkronLog::query()
                ->where('modul', $modul)
                ->latest('id')
                ->first();
        }

        return view('feeder.index', [
            'pengaturan' => $pengaturan,
            'alasanBelumSiap' => $sync->alasanBelumSiap(),
            'modulTersedia' => $modulTersedia,
            'terakhir' => $terakhir,
            'riwayat' => FeederSinkronLog::query()->latest('id')->limit(20)->get(),
            'jenisMapping' => $jenis,
            'daftarMapping' => $this->daftarMapping($jenis),
            'lanjut' => $request->session()->get('feeder_lanjut'),
            'chunk' => (int) config('feeder.chunk', 25),
            'jumlahTemuan' => $preflight->periksa()['total'],
            'siapSinkronPengakuan' => $sync->siapSinkronPengakuan(),
        ]);
    }

    public function preflight(PreflightService $preflight): View
    {
        $this->authorize('update', PengaturanSistem::aktif());

        return view('feeder.preflight', [
            'hasil' => $preflight->periksa(),
            'modulTersedia' => (array) config('feeder.modul', []),
            'alasanBelumSiap' => app(FeederSyncService::class)->alasanBelumSiap(),
        ]);
    }

    public function preflightXlsx(PreflightService $preflight, ExcelService $excel): BinaryFileResponse
    {
        $this->authorize('update', PengaturanSistem::aktif());

        $hasil = $preflight->periksa();

        return $excel->ekspor(
            'pemeriksaan-data-pddikti-'.now()->format('Ymd').'.xlsx',
            'Pemeriksaan Data',
            ['Kategori', 'Data', 'Masalah', 'Tautan Perbaikan'],
            $preflight->barisEkspor($hasil),
            [0 => 34, 1 => 42, 2 => 44, 3 => 60],
        );
    }

    public function sinkron(Request $request, FeederSyncService $sync): RedirectResponse
    {
        $this->authorize('update', PengaturanSistem::aktif());

        $data = $request->validate([
            'modul' => ['required', 'array', 'min:1'],
            'modul.*' => ['string', Rule::in(FeederSyncService::MODUL)],
            'lanjut' => ['nullable', 'boolean'],
        ], [
            'modul.required' => 'Pilih minimal satu modul untuk disinkronkan.',
            'modul.min' => 'Pilih minimal satu modul untuk disinkronkan.',
        ]);

        $alasan = $sync->alasanBelumSiap();

        if ($alasan !== null) {
            return redirect()->route('feeder.index')->with('gagal', $alasan);
        }

        $modul = array_values(array_unique($data['modul']));
        $kursor = [];

        if ($request->boolean('lanjut') && is_array($request->session()->get('feeder_lanjut'))) {
            $tersimpan = (array) $request->session()->get('feeder_lanjut');
            $modulTersimpan = (array) ($tersimpan['modul'] ?? []);
            $pilihan = array_values(array_intersect($modul, $modulTersimpan));

            if ($pilihan !== []) {
                $modul = $pilihan;
            }

            foreach ($modul as $nama) {
                $kursor[$nama] = (int) ($tersimpan['kursor'][$nama] ?? 0);
            }
        } else {
            $request->session()->forget('feeder_lanjut');
        }

        try {
            $hasil = $sync->sinkron($modul, $kursor);
        } catch (RuntimeException $e) {
            return redirect()->route('feeder.index')->with('gagal', $e->getMessage());
        }

        if ($hasil['lanjut'] !== null) {
            $request->session()->put('feeder_lanjut', $hasil['lanjut']);
        } else {
            $request->session()->forget('feeder_lanjut');
        }

        $tipe = $hasil['total_gagal'] > 0 ? 'gagal' : 'sukses';

        return redirect()->route('feeder.index')->with($tipe, $hasil['pesan']);
    }

    public function simpanMapping(Request $request): RedirectResponse
    {
        $this->authorize('update', PengaturanSistem::aktif());

        $data = $request->validate([
            'jenis' => ['required', Rule::in(FeederSyncService::JENIS_MAPPING)],
            'feeder_id' => ['nullable', 'array'],
            'feeder_id.*' => ['nullable', 'string', 'max:100'],
        ]);

        $model = match ($data['jenis']) {
            'prodi' => Prodi::class,
            'mahasiswa' => Mahasiswa::class,
            'dosen' => Dosen::class,
            'mata_kuliah' => MataKuliah::class,
            'tahun_akademik' => TahunAkademik::class,
            'kelas' => Kelas::class,
        };

        foreach ((array) ($data['feeder_id'] ?? []) as $id => $nilai) {
            $teks = trim((string) $nilai);

            $model::query()->whereKey($id)->update([
                'feeder_id' => $teks !== '' ? $teks : null,
            ]);
        }

        return redirect()
            ->route('feeder.index', ['data' => $data['jenis']])
            ->with('sukses', 'Mapping ID Feeder disimpan.');
    }

    private function daftarMapping(string $jenis)
    {
        $daftar = match ($jenis) {
            'prodi' => Prodi::query()->orderBy('kode_prodi')->paginate(25)->withQueryString(),
            'mahasiswa' => Mahasiswa::query()->orderBy('nim')->paginate(25)->withQueryString(),
            'dosen' => Dosen::query()->orderBy('nidn')->paginate(25)->withQueryString(),
            'mata_kuliah' => MataKuliah::query()->orderBy('kode')->paginate(25)->withQueryString(),
            'tahun_akademik' => TahunAkademik::query()->orderByDesc('tahun')->orderBy('semester')->paginate(25)->withQueryString(),
            'kelas' => Kelas::query()->with('mataKuliah')->orderBy('id')->paginate(25)->withQueryString(),
        };

        return $daftar->through(function ($item) use ($jenis): array {
            [$label, $keterangan] = match ($jenis) {
                'prodi' => [$item->kode_prodi.' - '.$item->nama, $item->jenjang],
                'mahasiswa' => [$item->nim.' - '.$item->nama, 'Prodi #'.$item->prodi_id.' · '.$item->label_status],
                'dosen' => [$item->nidn.' - '.$item->nama, 'Prodi #'.$item->prodi_id],
                'mata_kuliah' => [$item->kode.' - '.$item->nama, $item->sks.' SKS'],
                'tahun_akademik' => [$item->label, $item->is_aktif ? 'Aktif' : 'Tidak aktif'],
                'kelas' => [
                    ($item->mataKuliah?->kode ?? 'MK').' - '.$item->kode_kelas,
                    $item->mataKuliah?->nama ?? '-',
                ],
            };

            return [
                'id' => $item->id,
                'label' => $label,
                'keterangan' => $keterangan,
                'feeder_id' => (string) ($item->feeder_id ?? ''),
            ];
        });
    }
}
