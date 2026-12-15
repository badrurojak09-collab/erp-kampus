<?php

namespace Database\Seeders;

use App\Models\Surat;
use App\Models\User;
use App\Services\PenomoranSuratService;
use Illuminate\Database\Seeder;

class SuratSeeder extends Seeder
{
    public function run(): void
    {
        if (Surat::query()->exists()) {
            return;
        }

        $petugas = User::where('email', 'umum@kampus.test')->first();
        $tahun = now()->year;

        $masuk = [
            ['nomor' => '421/001/BAAK/'.$tahun, 'hari' => 40, 'pengirim' => 'Dinas Pendidikan Provinsi Jawa Barat', 'tujuan' => 'Rektor', 'perihal' => 'Pemberitahuan Program Beasiswa', 'sifat' => 'penting', 'status' => 'selesai', 'lampiran' => '1 berkas proposal'],
            ['nomor' => '005/002/Dikti/'.$tahun, 'hari' => 30, 'pengirim' => 'Kementerian Pendidikan Tinggi', 'tujuan' => 'Biro Akademik', 'perihal' => 'Permintaan Data Pelaporan PDDikti', 'sifat' => 'biasa', 'status' => 'diproses', 'lampiran' => null],
            ['nomor' => 'B-123/UN/'.$tahun, 'hari' => 20, 'pengirim' => 'Universitas Mitra', 'tujuan' => 'Lembaga Penelitian', 'perihal' => 'Tawaran Kerja Sama Penelitian', 'sifat' => 'biasa', 'status' => 'baru', 'lampiran' => '1 berkas'],
            ['nomor' => '800/004/Disdik/'.$tahun, 'hari' => 12, 'pengirim' => 'Dinas Pendidikan Kota Bandung', 'tujuan' => 'Rektor', 'perihal' => 'Undangan Rapat Koordinasi', 'sifat' => 'biasa', 'status' => 'selesai', 'lampiran' => null],
            ['nomor' => 'RAHASIA/005/'.$tahun, 'hari' => 5, 'pengirim' => 'Yayasan Pendidikan', 'tujuan' => 'Ketua Yayasan', 'perihal' => 'Evaluasi Kinerja Pimpinan', 'sifat' => 'rahasia', 'status' => 'baru', 'lampiran' => null],
        ];

        foreach ($masuk as $item) {
            $tanggal = now()->subDays($item['hari']);

            Surat::create([
                'jenis' => 'masuk',
                'nomor_surat' => $item['nomor'],
                'tahun' => $tahun,
                'tanggal' => $tanggal->toDateString(),
                'pengirim' => $item['pengirim'],
                'tujuan' => $item['tujuan'],
                'perihal' => $item['perihal'],
                'sifat' => $item['sifat'],
                'lampiran' => $item['lampiran'],
                'status' => $item['status'],
                'user_id' => $petugas?->id,
            ]);
        }

        $penomoran = app(PenomoranSuratService::class);

        $keluar = [
            ['kode' => 'UND', 'hari' => 30, 'tujuan' => 'Seluruh Dosen', 'perihal' => 'Undangan Rapat Senat', 'sifat' => 'penting', 'status' => 'selesai'],
            ['kode' => 'UND', 'hari' => 20, 'tujuan' => 'Seluruh Mahasiswa', 'perihal' => 'Undangan Sosialisasi KRS', 'sifat' => 'biasa', 'status' => 'selesai'],
            ['kode' => 'SK', 'hari' => 15, 'tujuan' => 'Dosen Wali Terpilih', 'perihal' => 'Keputusan Pengangkatan Dosen Wali', 'sifat' => 'penting', 'status' => 'selesai'],
            ['kode' => 'KET', 'hari' => 10, 'tujuan' => 'Dinas Pendidikan Provinsi', 'perihal' => 'Surat Keterangan Aktif Kuliah', 'sifat' => 'biasa', 'status' => 'selesai'],
            ['kode' => 'KET', 'hari' => 3, 'tujuan' => 'PT Bank Mitra', 'perihal' => 'Surat Keterangan Mahasiswa Aktif', 'sifat' => 'biasa', 'status' => 'diproses'],
        ];

        foreach ($keluar as $item) {
            $penomoran->buatSuratKeluar([
                'kode_surat' => $item['kode'],
                'tanggal' => now()->subDays($item['hari'])->toDateString(),
                'pengirim' => 'Biro Akademik dan Kemahasiswaan',
                'tujuan' => $item['tujuan'],
                'perihal' => $item['perihal'],
                'sifat' => $item['sifat'],
                'status' => $item['status'],
            ], $petugas);
        }
    }
}
