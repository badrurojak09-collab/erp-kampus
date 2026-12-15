<?php

namespace Database\Seeders;

use App\Models\Pengumuman;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Database\Seeder;

class PengumumanSeeder extends Seeder
{
    public function run(): void
    {
        $pembuat = User::where('email', 'umum@kampus.test')->first();
        $prodiTi = Prodi::where('kode_prodi', 'TI')->first();

        $data = [
            [
                'judul' => 'Jadwal Ujian Akhir Semester Ganjil',
                'isi' => 'Ujian akhir semester ganjil dilaksanakan sesuai jadwal yang diumumkan per program studi. Mahasiswa wajib membawa kartu ujian dan KRS yang telah disetujui.',
                'target' => 'semua',
                'mulai' => now()->subDays(3),
                'berakhir' => now()->addDays(14),
                'status' => 'terbit',
            ],
            [
                'judul' => 'Pelatihan Peningkatan Kompetensi Dosen',
                'isi' => 'Seluruh dosen diundang mengikuti pelatihan penyusunan RPS dan asesmen berbasis capaian pembelajaran. Pendaftaran melalui bagian SDM.',
                'target' => 'peran',
                'target_peran' => 'dosen',
                'mulai' => now()->subDays(2),
                'berakhir' => now()->addDays(10),
                'status' => 'terbit',
            ],
            [
                'judul' => 'Pendaftaran Beasiswa Prestasi',
                'isi' => 'Mahasiswa dengan IPK minimal 3,50 dapat mendaftar beasiswa prestasi. Berkas dikumpulkan ke bagian akademik paling lambat akhir bulan ini.',
                'target' => 'peran',
                'target_peran' => 'mahasiswa',
                'mulai' => now()->subDay(),
                'berakhir' => now()->addDays(20),
                'status' => 'terbit',
            ],
            [
                'judul' => 'Pengisian KRS Semester Genap Teknik Informatika',
                'isi' => 'Pengisian KRS semester genap untuk mahasiswa Teknik Informatika dibuka mulai pekan depan melalui menu KRS di SIAKAD. Pastikan tidak ada tunggakan pembayaran.',
                'target' => 'prodi',
                'target_prodi' => $prodiTi?->id,
                'mulai' => now(),
                'berakhir' => now()->addDays(7),
                'status' => 'terbit',
            ],
            [
                'judul' => 'Rapat Koordinasi Akhir Tahun',
                'isi' => 'Rapat koordinasi seluruh pimpinan unit kerja akan dilaksanakan pada akhir bulan. Agenda dan tempat masih dalam pembahasan.',
                'target' => 'semua',
                'mulai' => now()->addDays(5),
                'berakhir' => now()->addDays(12),
                'status' => 'draf',
            ],
            [
                'judul' => 'Libur Nasional Hari Raya',
                'isi' => 'Kegiatan perkuliahan dan administrasi diliburkan pada hari raya nasional. Kegiatan kembali normal pada hari kerja berikutnya.',
                'target' => 'semua',
                'mulai' => now()->subDays(20),
                'berakhir' => now()->subDay(),
                'status' => 'terbit',
            ],
        ];

        foreach ($data as $item) {
            Pengumuman::updateOrCreate(
                ['judul' => $item['judul']],
                [
                    'isi' => $item['isi'],
                    'target' => $item['target'],
                    'target_peran' => $item['target_peran'] ?? null,
                    'target_prodi_id' => $item['target_prodi'] ?? null,
                    'tanggal_mulai' => $item['mulai']->toDateString(),
                    'tanggal_berakhir' => $item['berakhir']->toDateString(),
                    'status' => $item['status'],
                    'user_id' => $pembuat?->id,
                ],
            );
        }
    }
}
