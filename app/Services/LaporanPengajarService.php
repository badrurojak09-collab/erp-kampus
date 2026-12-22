<?php

namespace App\Services;

use App\Models\Skripsi;
use App\Models\SkripsiBimbingan;
use App\Models\Dosen;
use App\Models\TahunAkademik;
use App\Models\Prodi;
use Maatwebsite\Excel\Validators\UniqueRowValidator;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\ShouldQueue;
use Maatwebsite\Excel\Export\BaseExport;
use Maatwebsite\Excel\Events\AfterSheet;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use PhpOffice\Spreadsheet\Shared\Date as DateHelper;

class LaporanPengajarService
{
    protected $filters = [];

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function normalisasiFilter(Request $request)
    {
        $filters = $request->only([
            'tahun_akademik',
            'prodi_id',
            'dosen_id',
            'bagian',
        ]);

        // Normalisasi tahun akademik
        if (!empty($filters['tahun_akademik'])) {
            $filters['tahun_akademik'] = trim($filters['tahun_akademik']);
        }

        // Normalisasi prodi_id
        if (!empty($filters['prodi_id'])) {
            $filters['prodi_id'] = (int) $filters['prodi_id'];
        }

        // Normalisasi dosen_id
        if (!empty($filters['dosen_id'])) {
            $filters['dosen_id'] = (int) $filters['dosen_id'];
        }

        // Normalisasi bagian
        $bagianValid = ['pengajaran', 'bimbingan', 'penguji', 'tugas'];
        $filters['bagian'] = in_array($filters['bagian'] ?? '', $bagianValid) ? $filters['bagian'] : 'pengajaran';

        return $filters;
    }

    public function ambilDosen($filters = [])
    {
        $dosenId = $filters['dosen_id'] ?? null;
        if ($dosenId) {
            return Dosen::find($dosenId);
        }
        return null;
    }

    public function ambilProdi($filters = [])
    {
        $prodiId = $filters['prodi_id'] ?? null;
        if ($prodiId) {
            return Prodi::find($prodiId);
        }
        return null;
    }

    public function ambilTahunAkademik($filters = [])
    {
        $tahun = $filters['tahun_akademik'] ?? null;
        if ($tahun) {
            return TahunAkademik::where('tahun', $tahun)->first();
        }
        return null;
    }

    public function filterSkripsiQuery($query, $filters = [])
    {
        $tahunAkademik = $this->ambilTahunAkademik($filters);
        $prodi = $this->ambilProdi($filters);
        $dosen = $ambildosen = $this->ambilDosen($filters);

        if ($tahunAkademik) {
            $query->where('skripsi.tahun_akademik_id', $tahunAkademik->id);
        }

        if ($prodi) {
            $query->where('skripsi.prodi_id', $prodi->id);
        }

        if ($dosen) {
            // Filter berdasarkan peran dosen (pembimbing, penguji, dll)
            $query->where(function ($q) use ($dosen) {
                $q->where('dosen_pembimbing1_id', $dosen->id)
                    ->orWhere('dosen_pembimbing2_id', $dosen->id)
                    ->orWhere('dosen_penguji1_id', $dosen->id)
                    ->orWhere('dosen_penguji2_id', $dosen->id)
                    ->orWhere('dosen_penguji3_id', $dosen->id);
            });
        }

        return $query;
    }

    public function laporanUntukDosen($filters = [])
    {
        $dosen = $this->ambilDosen($filters);
        $prodi = $this->ambilProdi($filters);
        $tahunAkademik = $this->ambilTahunAkademik($filters);
        $bagian = $filters['bagian'] ?? 'pengajaran';

        if (!$dosen) {
            return [];
        }

        $query = Skripsi::query();

        // Filter berdasarkan prodi dan tahun
        $query = $this->filterSkripsiQuery($query, $filters);

        $skripsis = $query->where(function ($q) use ($dosen) {
            $q->where('dosen_pembimbing1_id', $dosen->id)
                ->orWhere('dosen_pembimbing2_id', $dosen->id);
        })->get();

        $result = [
            'dosen' => $dosen,
            'prodi' => $prodi,
            'tahun_akademik' => $tahunAkademik,
            'bagian' => $bagian,
            'data' => [],
        ];

        if ($bagian === 'pengajaran') {
            $result['data'] = $this->susunLaporanPengajaran($skripsis, $dosen);
        } elseif ($bagian === 'bimbingan') {
            $result['data'] = $this->susunLaporanBimbingan($skripsis, $dosen);
        } elseif ($bagian === 'penguji') {
            $result['data'] = $this->susunLaporanPenguji($skripsis, $dosen);
        } elseif ($bagian === 'tugas') {
            $result['data'] = $this->susunLaporanTugas($dosen);
        }

        return $result;
    }

    protected function susunLaporanPengajaran($skripsis, $dosen)
    {
        $data = [];

        foreach ($skripsis as $skripsi) {
            $data[] = [
                'judul' => $skripsi->judul,
                'mahasiswa' => $skripsi->mahasiswa ? $skripsi->mahasiswa->nama : '-',
                'status' => $skripsi->labelStatus(),
                'tahun' => $skripsi->tahunAkademik ? $skripsi->tahunAkademik->tahun : '-',
                'aksi' => '',
            ];
        }

        return $data;
    }

    protected function susunLaporanBimbingan($skripsis, $dosen)
    {
        $data = [];

        // Dapatkan semua bimbingan dari skripsi ini
        $semuaBimbingan = SkripsiBimbingan::whereHas('skripsi', function ($q) use ($dosen) {
            $q->where('dosen_pembimbing1_id', $dosen->id)
                ->orWhere('dosen_pembimbing2_id', $dosen->id);
        })->get();

        // Hitung per dosen
        $bimbinganDosen = $semuaBimbingan->where('dosen_id', $dosen->id);

        $data[] = [
            'kategori' => 'Jumlah Mahasiswa Aktif',
            'value' => $bimbinganDosen->where('status', '!=' , 'selesai')->count(),
            'detail' => '',
        ];

        $data[] = [
            'kategori' => 'Jumlah Mahasiswa Selesai',
            'value' => $bimbinganDosen->where('status', 'selesai')->count(),
            'detail' => '',
        ];

        $data[] = [
            'kategori' => 'Jumlah Sesi Disetujui',
            'value' => $bimbinganDosen->where('status', 'disetujui')->count(),
            'detail' => '',
        ];

        // Daftar mahasiswa bimbingan per dosen
        $mahasiswaBimbing = $bimbinganDosen->unique('skripsi_id')->pluck('skripsi_id');

        $data[] = [
            'kategori' => 'Daftar Mahasiswa Dibimbing',
            'value' => $mahasiswaBimbing->count(),
            'detail' => $mahasiswaBimbing->map(fn($id) => Skripsi::find($id)->mahasiswa ? Skripsi::find($id)->mahasiswa->nama : '-')->implode(', '),
        ];

        return $data;
    }

    protected function susunLaporanPenguji($skripsis, $dosen)
    {
        $data = [];

        // Dapatkan skripsi yang memiliki dosen sebagai penguji
        $skripsiPenguji = Skripsi::where(function ($q) use ($dosen) {
            $q->where('dosen_penguji1_id', $dosen->id)
                ->orWhere('dosen_penguji2_id', $dosen->id)
                ->orWhere('dosen_penguji3_id', $dosen->id);
        })->get();

        // Hitung jumlah sidang per dosen
        $jumlahSidang = $skripsiPenguji->count();

        $data[] = [
            'kategori' => 'Jumlah Sidang Diuji',
            'value' => $jumlahSidang,
            'detail' => '',
        ];

        // Daftar mahasiswa yang diuji
        $mahasiswaDiuji = $skripsiPenguji->unique('mahasiswa_id')->pluck('mahasiswa_id');

        $data[] = [
            'kategori' => 'Daftar Mahasiswa Diuji',
            'value' => $mahasiswaDiuji->count(),
            'detail' => $mahasiswaDiuji->map(fn($id) => Mahasiswa::find($id)?->nama ?? '-')->implode(', '),
        ];

        return $data;
    }

    protected function susunLaporanTugas($dosen)
    {
        $data = [];

        // Dari model Dosen, ambil jabatan_akademik dan pegawai_id
        $jabatanAkademik = $dosen->jabatan_akademik ?? '-';
        $pegawaiId = $dosen->pegawai_id ?? '-';

        $data[] = [
            'kategori' => 'Jabatan Akademik',
            'value' => $jabatanAkademik,
            'detail' => '',
        ];

        $data[] = [
            'kategori' => 'Nomor Pegawai',
            'value' => $pegawaiId,
            'detail' => '',
        ];

        // Riwayat jabatan
        $riwayat = $dosen->pegawai ? $dosen->pegawai->riwayatJabatan()->get() : collect();

        $data[] = [
            'kategori' => 'Riwayat Jabatan',
            'value' => $riwayat->count() > 0 ? $riwayat->count() . ' kali' : '-',
            'detail' => $riwayat->isNotEmpty() ? $riwayat->map(fn($r) => $r->jabatan->nama . ' (' . $r->tanggal_mulai . ' - ' . $r->tanggal_selesai . ')')->implode(' | ') : '',
        ];

        return $data;
    }

    public function teksFilter($filters = [])
    {
        $parts = [];

        if (!empty($filters['tahun_akademik'])) {
            $parts[] = 'Tahun: ' . $filters['tahun_akademik'];
        }

        if (!empty($filters['prodi_id'])) {
            $prodi = Prodi::find($filters['prodi_id']);
            $parts[] = $prodi ? 'Prodi: ' . $prodi->nama : 'Prodi: -';
        }

        if (!empty($filters['dosen_id'])) {
            $dosen = Dosen::find($filters['dosen_id']);
            $parts[] = $dosen ? 'Dosen: ' . $dosen->nama : 'Dosen: -';
        }

        $bagian = $filters['bagian'] ?? 'pengajaran';
        $parts[] = 'Bagian: ' . ucfirst($bagian);

        return implode(' | ', $parts);
    }

    public function namaBerkas($filters = [])
    {
        $bagian = $filters['bagian'] ?? 'pengajaran';
        $tahun = $filters['tahun_akademik'] ?? date('Y');
        $prodi = $filters['prodi_id'] ?? '';

        $namaProdi = $prodi ? Str::slug(Prodi::find($prodi)->nama ?? 'prodi') : 'semua';

        return 'laporan-pengajar-' . $bagian . '-' . $namaProdi . '-' . $tahun . '.xlsx';
    }

    public function eksporXlsx($filters = [])
    {
        // Return a query/exporatable untuk XLSX export
        // Implementasi spesifik tergantung pada eksporter yang digunakan
        return null;
    }

    public function eksporCsv($filters = [])
    {
        // Return data untuk CSV export
        // Implementasi spesifik tergantung pada eksporter yang digunakan
        return null;
    }
}