<?php

namespace Database\Seeders;

use App\Models\Buku;
use Illuminate\Database\Seeder;

class BukuSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['judul' => 'Algoritma dan Pemrograman', 'pengarang' => 'Rinaldi Munir', 'penerbit' => 'Informatika', 'tahun' => 2016, 'isbn' => '978-602-1514-35-5', 'kategori' => 'Informatika', 'salinan' => 5],
            ['judul' => 'Basis Data', 'pengarang' => 'Fathansyah', 'penerbit' => 'Informatika', 'tahun' => 2018, 'isbn' => '978-602-1514-68-3', 'kategori' => 'Informatika', 'salinan' => 4],
            ['judul' => 'Pemrograman Web Modern', 'pengarang' => 'Abdul Kadir', 'penerbit' => 'Andi', 'tahun' => 2019, 'isbn' => '978-979-29-1234-5', 'kategori' => 'Informatika', 'salinan' => 3],
            ['judul' => 'Jaringan Komputer', 'pengarang' => 'Andrew S. Tanenbaum', 'penerbit' => 'Pearson', 'tahun' => 2011, 'isbn' => '978-0-13-212695-3', 'kategori' => 'Informatika', 'salinan' => 2],
            ['judul' => 'Sistem Informasi Manajemen', 'pengarang' => 'Raymond McLeod', 'penerbit' => 'Salemba Empat', 'tahun' => 2015, 'isbn' => '978-979-061-123-4', 'kategori' => 'Sistem Informasi', 'salinan' => 3],
            ['judul' => 'Metodologi Penelitian', 'pengarang' => 'Sugiyono', 'penerbit' => 'Alfabeta', 'tahun' => 2019, 'isbn' => '978-602-289-123-5', 'kategori' => 'Metodologi', 'salinan' => 4],
            ['judul' => 'Manajemen Keuangan', 'pengarang' => 'Eugene F. Brigham', 'penerbit' => 'Erlangga', 'tahun' => 2017, 'isbn' => '978-602-298-123-6', 'kategori' => 'Manajemen', 'salinan' => 2],
            ['judul' => 'Akuntansi Keuangan Menengah', 'pengarang' => 'Donald E. Kieso', 'penerbit' => 'Salemba Empat', 'tahun' => 2018, 'isbn' => '978-979-061-456-7', 'kategori' => 'Akuntansi', 'salinan' => 3],
            ['judul' => 'Ekonomi Mikro', 'pengarang' => 'N. Gregory Mankiw', 'penerbit' => 'Erlangga', 'tahun' => 2016, 'isbn' => '978-602-298-456-8', 'kategori' => 'Ekonomi', 'salinan' => 2],
            ['judul' => 'Statistika Terapan', 'pengarang' => 'Sudjana', 'penerbit' => 'Tarsito', 'tahun' => 2014, 'isbn' => '978-979-123-456-1', 'kategori' => 'Matematika', 'salinan' => 3],
            ['judul' => 'Etika Profesi Teknologi Informasi', 'pengarang' => 'Tata Sutabri', 'penerbit' => 'Andi', 'tahun' => 2018, 'isbn' => '978-979-29-4567-2', 'kategori' => 'Informatika', 'salinan' => 2],
            ['judul' => 'Dasar-Dasar Kecerdasan Buatan', 'pengarang' => 'Stuart Russell', 'penerbit' => 'Pearson', 'tahun' => 2020, 'isbn' => '978-1-29-209913-3', 'kategori' => 'Informatika', 'salinan' => 2],
        ];

        foreach ($data as $item) {
            Buku::query()->firstOrCreate(
                ['isbn' => $item['isbn']],
                [
                    'judul' => $item['judul'],
                    'pengarang' => $item['pengarang'],
                    'penerbit' => $item['penerbit'],
                    'tahun' => $item['tahun'],
                    'kategori' => $item['kategori'],
                    'jumlah_salinan' => $item['salinan'],
                    'salinan_tersedia' => $item['salinan'],
                    'sinopsis' => 'Buku referensi untuk koleksi perpustakaan kampus.',
                ],
            );
        }
    }
}
