<?php

namespace Database\Seeders;

use App\Models\Mahasiswa;
use App\Models\Prodi;
use Illuminate\Database\Seeder;

class MahasiswaSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['nim' => '2023TI001', 'nama' => 'Andi Saputra', 'prodi' => 'TI', 'angkatan' => 2023, 'jk' => 'L', 'lahir' => '2005-03-14', 'hp' => '081234567801', 'status' => 'aktif'],
            ['nim' => '2023TI002', 'nama' => 'Rina Kartika', 'prodi' => 'TI', 'angkatan' => 2023, 'jk' => 'P', 'lahir' => '2005-07-22', 'hp' => '081234567802', 'status' => 'aktif'],
            ['nim' => '2023TI003', 'nama' => 'Bayu Pratama', 'prodi' => 'TI', 'angkatan' => 2023, 'jk' => 'L', 'lahir' => '2005-01-09', 'hp' => '081234567803', 'status' => 'cuti'],
            ['nim' => '2023TI004', 'nama' => 'Nadia Putri', 'prodi' => 'TI', 'angkatan' => 2023, 'jk' => 'P', 'lahir' => '2005-11-30', 'hp' => '081234567804', 'status' => 'aktif'],
            ['nim' => '2023TI005', 'nama' => 'Fajar Hidayat', 'prodi' => 'TI', 'angkatan' => 2023, 'jk' => 'L', 'lahir' => '2005-05-18', 'hp' => '081234567805', 'status' => 'aktif'],
            ['nim' => '2023SI001', 'nama' => 'Citra Dewi', 'prodi' => 'SI', 'angkatan' => 2023, 'jk' => 'P', 'lahir' => '2005-02-11', 'hp' => '081234567806', 'status' => 'aktif'],
            ['nim' => '2023SI002', 'nama' => 'Rizky Ramadhan', 'prodi' => 'SI', 'angkatan' => 2023, 'jk' => 'L', 'lahir' => '2005-09-27', 'hp' => '081234567807', 'status' => 'aktif'],
            ['nim' => '2023SI003', 'nama' => 'Intan Permata', 'prodi' => 'SI', 'angkatan' => 2023, 'jk' => 'P', 'lahir' => '2005-04-05', 'hp' => '081234567808', 'status' => 'lulus'],
            ['nim' => '2023SI004', 'nama' => 'Yoga Pratama', 'prodi' => 'SI', 'angkatan' => 2023, 'jk' => 'L', 'lahir' => '2005-12-19', 'hp' => '081234567809', 'status' => 'aktif'],
            ['nim' => '2023SI005', 'nama' => 'Melati Sari', 'prodi' => 'SI', 'angkatan' => 2023, 'jk' => 'P', 'lahir' => '2005-06-08', 'hp' => '081234567810', 'status' => 'cuti'],
            ['nim' => '2022MJ001', 'nama' => 'Ahmad Fauzi', 'prodi' => 'MJ', 'angkatan' => 2022, 'jk' => 'L', 'lahir' => '2004-01-25', 'hp' => '081234567811', 'status' => 'aktif'],
            ['nim' => '2022MJ002', 'nama' => 'Sinta Maharani', 'prodi' => 'MJ', 'angkatan' => 2022, 'jk' => 'P', 'lahir' => '2004-08-17', 'hp' => '081234567812', 'status' => 'aktif'],
            ['nim' => '2022MJ003', 'nama' => 'Doni Setiawan', 'prodi' => 'MJ', 'angkatan' => 2022, 'jk' => 'L', 'lahir' => '2004-03-02', 'hp' => '081234567813', 'status' => 'lulus'],
            ['nim' => '2022MJ004', 'nama' => 'Ayu Wandira', 'prodi' => 'MJ', 'angkatan' => 2022, 'jk' => 'P', 'lahir' => '2004-10-21', 'hp' => '081234567814', 'status' => 'aktif'],
            ['nim' => '2022MJ005', 'nama' => 'Eko Nugroho', 'prodi' => 'MJ', 'angkatan' => 2022, 'jk' => 'L', 'lahir' => '2004-05-12', 'hp' => '081234567815', 'status' => 'doa'],
            ['nim' => '2022AK001', 'nama' => 'Putri Andini', 'prodi' => 'AK', 'angkatan' => 2022, 'jk' => 'P', 'lahir' => '2004-07-04', 'hp' => '081234567816', 'status' => 'aktif'],
            ['nim' => '2022AK002', 'nama' => 'Hendra Kurniawan', 'prodi' => 'AK', 'angkatan' => 2022, 'jk' => 'L', 'lahir' => '2004-11-15', 'hp' => '081234567817', 'status' => 'aktif'],
            ['nim' => '2023AK001', 'nama' => 'Lestari Wulandari', 'prodi' => 'AK', 'angkatan' => 2023, 'jk' => 'P', 'lahir' => '2005-09-09', 'hp' => '081234567818', 'status' => 'aktif'],
            ['nim' => '2023AK002', 'nama' => 'Galih Permana', 'prodi' => 'AK', 'angkatan' => 2023, 'jk' => 'L', 'lahir' => '2005-02-23', 'hp' => '081234567819', 'status' => 'aktif'],
            ['nim' => '2024TI006', 'nama' => 'Mutiara Sari', 'prodi' => 'TI', 'angkatan' => 2024, 'jk' => 'P', 'lahir' => '2006-04-01', 'hp' => '081234567820', 'status' => 'aktif'],
        ];

        foreach ($data as $baris) {
            $prodi = Prodi::where('kode_prodi', $baris['prodi'])->firstOrFail();

            Mahasiswa::updateOrCreate(
                ['nim' => $baris['nim']],
                [
                    'nama' => $baris['nama'],
                    'prodi_id' => $prodi->id,
                    'angkatan' => $baris['angkatan'],
                    'jenis_kelamin' => $baris['jk'],
                    'tanggal_lahir' => $baris['lahir'],
                    'no_hp' => $baris['hp'],
                    'email' => strtolower($baris['nim']).'@student.kampus.ac.id',
                    'status' => $baris['status'],
                ],
            );
        }
    }
}
