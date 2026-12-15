<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\PendaftaranPmb;
use App\Models\Prodi;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanPddiktiController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', PendaftaranPmb::class);

        $prodi = Prodi::with('akreditasiProdi')
            ->withCount(['mahasiswa', 'dosen'])
            ->orderBy('nama')
            ->get();

        return view('pmb.laporan.index', [
            'prodi' => $prodi,
            'jumlahMahasiswa' => Mahasiswa::count(),
            'jumlahDosen' => Dosen::count(),
            'jumlahProdi' => Prodi::count(),
        ]);
    }

    public function mahasiswaCsv(): StreamedResponse
    {
        $this->authorize('viewAny', PendaftaranPmb::class);

        $baris = Mahasiswa::with('prodi')
            ->orderBy('nim')
            ->get()
            ->map(fn (Mahasiswa $m) => [
                $m->nim,
                $m->nama,
                $m->prodi?->nama_lengkap ?? '-',
                $m->angkatan,
                $m->label_status,
                ($m->tanggal_masuk ?? $m->created_at)?->toDateString() ?? '-',
            ]);

        return $this->csv(
            'pddikti-data-mahasiswa.csv',
            ['NIM', 'Nama', 'Program Studi', 'Angkatan', 'Status', 'Tanggal Masuk'],
            $baris,
        );
    }

    public function dosenCsv(): StreamedResponse
    {
        $this->authorize('viewAny', PendaftaranPmb::class);

        $baris = Dosen::with('prodi')
            ->orderBy('nama')
            ->get()
            ->map(fn (Dosen $d) => [
                $d->nidn,
                $d->nama,
                $d->prodi?->nama_lengkap ?? '-',
                $d->label_status,
            ]);

        return $this->csv(
            'pddikti-data-dosen.csv',
            ['NIDN', 'Nama', 'Program Studi', 'Status'],
            $baris,
        );
    }

    public function prodiCsv(): StreamedResponse
    {
        $this->authorize('viewAny', PendaftaranPmb::class);

        $baris = Prodi::with('akreditasiProdi')
            ->orderBy('nama')
            ->get()
            ->map(function (Prodi $p) {
                $akreditasi = $p->akreditasiProdi;
                $nilai = $akreditasi
                    ? $akreditasi->peringkat.' ('.$akreditasi->lembaga.')'
                    : '-';

                return [$p->nama, $p->jenjang, $nilai];
            });

        return $this->csv(
            'pddikti-data-prodi.csv',
            ['Nama Program Studi', 'Jenjang', 'Akreditasi'],
            $baris,
        );
    }

    private function csv(string $namaBerkas, array $header, iterable $baris): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $baris) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $header);

            foreach ($baris as $row) {
                fputcsv($handle, array_map(fn ($nilai) => $this->amanUntukCsv($nilai), $row));
            }

            fclose($handle);
        }, $namaBerkas, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Cegah formula injection pada sel CSV.
     */
    private function amanUntukCsv(mixed $nilai): string
    {
        $teks = (string) ($nilai ?? '');

        if ($teks === '-') {
            return $teks;
        }

        if ($teks !== '' && in_array($teks[0], ['=', '+', '-', '@'], true)) {
            return "'".$teks;
        }

        return $teks;
    }
}
