<?php

namespace Database\Seeders;

use App\Models\Buku;
use App\Models\EksemplarBuku;
use App\Models\KategoriBuku;
use Illuminate\Database\Seeder;

class BukuSeeder extends Seeder
{
    public function run(): void
    {
        $kategoriData = [
            ['kode' => '005', 'nama' => 'Informatika', 'deskripsi' => 'Pemrograman, algoritma, basis data, dan jaringan komputer.'],
            ['kode' => '004', 'nama' => 'Sistem Informasi', 'deskripsi' => 'Analisis, perancangan, dan manajemen sistem informasi.'],
            ['kode' => '001.4', 'nama' => 'Metodologi', 'deskripsi' => 'Metode penelitian ilmiah dan statistika riset.'],
            ['kode' => '658', 'nama' => 'Manajemen', 'deskripsi' => 'Manajemen umum, operasional, dan keuangan.'],
            ['kode' => '657', 'nama' => 'Akuntansi', 'deskripsi' => 'Akuntansi keuangan, biaya, dan perpajakan.'],
            ['kode' => '330', 'nama' => 'Ekonomi', 'deskripsi' => 'Teori ekonomi mikro dan makro.'],
            ['kode' => '519', 'nama' => 'Matematika', 'deskripsi' => 'Matematika diskrit dan statistika terapan.'],
        ];

        $petaKategori = [];

        foreach ($kategoriData as $kat) {
            $model = KategoriBuku::query()->firstOrCreate(
                ['kode' => $kat['kode']],
                ['nama' => $kat['nama'], 'deskripsi' => $kat['deskripsi']],
            );
            $petaKategori[$kat['nama']] = $model;
        }

        $data = [
            ['judul' => 'Algoritma dan Pemrograman', 'pengarang' => 'Rinaldi Munir', 'penerbit' => 'Informatika', 'tahun' => 2016, 'isbn' => '978-602-1514-35-5', 'kategori' => 'Informatika', 'rak' => 'A-01', 'edisi' => 'Edisi 6', 'salinan' => 5],
            ['judul' => 'Basis Data', 'pengarang' => 'Fathansyah', 'penerbit' => 'Informatika', 'tahun' => 2018, 'isbn' => '978-602-1514-68-3', 'kategori' => 'Informatika', 'rak' => 'A-02', 'edisi' => 'Edisi 3', 'salinan' => 4],
            ['judul' => 'Pemrograman Web Modern', 'pengarang' => 'Abdul Kadir', 'penerbit' => 'Andi', 'tahun' => 2019, 'isbn' => '978-979-29-1234-5', 'kategori' => 'Informatika', 'rak' => 'A-03', 'edisi' => 'Edisi 1', 'salinan' => 3],
            ['judul' => 'Jaringan Komputer', 'pengarang' => 'Andrew S. Tanenbaum', 'penerbit' => 'Pearson', 'tahun' => 2011, 'isbn' => '978-0-13-212695-3', 'kategori' => 'Informatika', 'rak' => 'A-04', 'edisi' => 'Edisi 5', 'salinan' => 2],
            ['judul' => 'Sistem Informasi Manajemen', 'pengarang' => 'Raymond McLeod', 'penerbit' => 'Salemba Empat', 'tahun' => 2015, 'isbn' => '978-979-061-123-4', 'kategori' => 'Sistem Informasi', 'rak' => 'B-01', 'edisi' => 'Edisi 10', 'salinan' => 3],
            ['judul' => 'Metodologi Penelitian', 'pengarang' => 'Sugiyono', 'penerbit' => 'Alfabeta', 'tahun' => 2019, 'isbn' => '978-602-289-123-5', 'kategori' => 'Metodologi', 'rak' => 'C-01', 'edisi' => 'Edisi 2', 'salinan' => 4],
            ['judul' => 'Manajemen Keuangan', 'pengarang' => 'Eugene F. Brigham', 'penerbit' => 'Erlangga', 'tahun' => 2017, 'isbn' => '978-602-298-123-6', 'kategori' => 'Manajemen', 'rak' => 'D-01', 'edisi' => 'Edisi 14', 'salinan' => 2],
            ['judul' => 'Akuntansi Keuangan Menengah', 'pengarang' => 'Donald E. Kieso', 'penerbit' => 'Salemba Empat', 'tahun' => 2018, 'isbn' => '978-979-061-456-7', 'kategori' => 'Akuntansi', 'rak' => 'D-02', 'edisi' => 'Edisi IFRS', 'salinan' => 3],
            ['judul' => 'Ekonomi Mikro', 'pengarang' => 'N. Gregory Mankiw', 'penerbit' => 'Erlangga', 'tahun' => 2016, 'isbn' => '978-602-298-456-8', 'kategori' => 'Ekonomi', 'rak' => 'D-03', 'edisi' => 'Edisi 7', 'salinan' => 2],
            ['judul' => 'Statistika Terapan', 'pengarang' => 'Sudjana', 'penerbit' => 'Tarsito', 'tahun' => 2014, 'isbn' => '978-979-123-456-1', 'kategori' => 'Matematika', 'rak' => 'E-01', 'edisi' => 'Edisi 7', 'salinan' => 3],
            ['judul' => 'Etika Profesi Teknologi Informasi', 'pengarang' => 'Tata Sutabri', 'penerbit' => 'Andi', 'tahun' => 2018, 'isbn' => '978-979-29-4567-2', 'kategori' => 'Informatika', 'rak' => 'A-05', 'edisi' => 'Edisi 1', 'salinan' => 2],
            ['judul' => 'Dasar-Dasar Kecerdasan Buatan', 'pengarang' => 'Stuart Russell', 'penerbit' => 'Pearson', 'tahun' => 2020, 'isbn' => '978-1-29-209913-3', 'kategori' => 'Informatika', 'rak' => 'A-06', 'edisi' => 'Edisi 4', 'salinan' => 2],
        ];

        foreach ($data as $item) {
            $katModel = $petaKategori[$item['kategori']] ?? null;

            $buku = Buku::query()->firstOrCreate(
                ['isbn' => $item['isbn']],
                [
                    'judul' => $item['judul'],
                    'pengarang' => $item['pengarang'],
                    'penerbit' => $item['penerbit'],
                    'tahun' => $item['tahun'],
                    'edisi' => $item['edisi'],
                    'bahasa' => 'Indonesia',
                    'kategori_buku_id' => $katModel?->id,
                    'kategori' => $item['kategori'],
                    'lokasi_rak' => $item['rak'],
                    'jumlah_salinan' => $item['salinan'],
                    'salinan_tersedia' => $item['salinan'],
                    'sinopsis' => 'Buku referensi untuk koleksi perpustakaan kampus.',
                ],
            );

            if ($buku->kategori_buku_id === null && $katModel !== null) {
                $buku->updateQuietly([
                    'kategori_buku_id' => $katModel->id,
                    'lokasi_rak' => $buku->lokasi_rak ?: $item['rak'],
                    'edisi' => $buku->edisi ?: $item['edisi'],
                    'bahasa' => $buku->bahasa ?: 'Indonesia',
                ]);
            }

            if ($buku->eksemplar()->count() === 0) {
                EksemplarBuku::buatOtomatis($buku, $item['salinan']);
            }
        }
    }
}
