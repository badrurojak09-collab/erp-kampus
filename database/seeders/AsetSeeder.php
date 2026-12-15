<?php

namespace Database\Seeders;

use App\Models\Aset;
use Illuminate\Database\Seeder;

class AsetSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['kode_aset' => 'AST-2024-001', 'nama' => 'Laptop Dell Latitude 5440', 'kategori' => 'Elektronik', 'lokasi' => 'Ruang Dosen TI', 'penanggung_jawab' => 'Dr. Budi Santoso', 'tanggal_perolehan' => '2024-01-15', 'harga_perolehan' => 15000000, 'kondisi' => 'baik', 'status' => 'dipakai'],
            ['kode_aset' => 'AST-2024-002', 'nama' => 'Proyektor Epson EB-X51', 'kategori' => 'Elektronik', 'lokasi' => 'Ruang Kelas TI-1', 'penanggung_jawab' => 'Bagian Sarpras', 'tanggal_perolehan' => '2024-02-20', 'harga_perolehan' => 7500000, 'kondisi' => 'baik', 'status' => 'tersedia'],
            ['kode_aset' => 'AST-2023-001', 'nama' => 'Meja Dosen Kayu', 'kategori' => 'Furnitur', 'lokasi' => 'Ruang Dosen TI', 'penanggung_jawab' => 'Bagian Sarpras', 'tanggal_perolehan' => '2023-03-10', 'harga_perolehan' => 2500000, 'kondisi' => 'baik', 'status' => 'dipakai'],
            ['kode_aset' => 'AST-2023-002', 'nama' => 'Kursi Lipat', 'kategori' => 'Furnitur', 'lokasi' => 'Aula Serbaguna', 'penanggung_jawab' => 'Bagian Umum', 'tanggal_perolehan' => '2023-05-05', 'harga_perolehan' => 350000, 'kondisi' => 'rusak_ringan', 'status' => 'tersedia'],
            ['kode_aset' => 'AST-2022-001', 'nama' => 'Mobil Operasional Toyota Avanza', 'kategori' => 'Kendaraan', 'lokasi' => 'Parkiran Utama', 'penanggung_jawab' => 'Bagian Umum', 'tanggal_perolehan' => '2022-06-01', 'harga_perolehan' => 210000000, 'kondisi' => 'baik', 'status' => 'dipakai'],
            ['kode_aset' => 'AST-2022-002', 'nama' => 'Motor Operasional Honda Beat', 'kategori' => 'Kendaraan', 'lokasi' => 'Parkiran Utama', 'penanggung_jawab' => 'Bagian Umum', 'tanggal_perolehan' => '2022-07-12', 'harga_perolehan' => 17000000, 'kondisi' => 'rusak_ringan', 'status' => 'tersedia'],
            ['kode_aset' => 'AST-2024-003', 'nama' => 'Mikroskop Binokuler', 'kategori' => 'Peralatan Laboratorium', 'lokasi' => 'Lab Biologi Dasar', 'penanggung_jawab' => 'Kepala Lab', 'tanggal_perolehan' => '2024-04-18', 'harga_perolehan' => 12500000, 'kondisi' => 'baik', 'status' => 'tersedia'],
            ['kode_aset' => 'AST-2024-004', 'nama' => 'Komputer Lab 01', 'kategori' => 'Elektronik', 'lokasi' => 'Lab Komputer TI', 'penanggung_jawab' => 'Kepala Lab', 'tanggal_perolehan' => '2024-08-01', 'harga_perolehan' => 9500000, 'kondisi' => 'baik', 'status' => 'dipakai'],
            ['kode_aset' => 'AST-2021-001', 'nama' => 'Printer LaserJet', 'kategori' => 'Elektronik', 'lokasi' => 'Ruang BAAK', 'penanggung_jawab' => 'Kepala BAAK', 'tanggal_perolehan' => '2021-09-09', 'harga_perolehan' => 3200000, 'kondisi' => 'rusak_berat', 'status' => 'tersedia'],
            ['kode_aset' => 'AST-2023-003', 'nama' => 'Lemari Arsip Besi', 'kategori' => 'Furnitur', 'lokasi' => 'Ruang BAAK', 'penanggung_jawab' => 'Kepala BAAK', 'tanggal_perolehan' => '2023-02-11', 'harga_perolehan' => 2800000, 'kondisi' => 'baik', 'status' => 'dipakai'],
            ['kode_aset' => 'AST-2020-001', 'nama' => 'AC Split 1 PK', 'kategori' => 'Elektronik', 'lokasi' => 'Ruang Dosen TI', 'penanggung_jawab' => 'Bagian Sarpras', 'tanggal_perolehan' => '2020-11-20', 'harga_perolehan' => 4200000, 'kondisi' => 'rusak_berat', 'status' => 'dihapuskan'],
            ['kode_aset' => 'AST-2024-005', 'nama' => 'Smart TV 50 Inch', 'kategori' => 'Elektronik', 'lokasi' => 'Ruang Rapat', 'penanggung_jawab' => 'Bagian Sarpras', 'tanggal_perolehan' => '2024-10-10', 'harga_perolehan' => 8000000, 'kondisi' => 'baik', 'status' => 'tersedia'],
        ];

        foreach ($data as $item) {
            $aset = Aset::updateOrCreate(['kode_aset' => $item['kode_aset']], $item);

            if ($aset->mutasi()->doesntExist()) {
                $mutasi = match ($item['kode_aset']) {
                    'AST-2024-001' => [
                        ['lokasi_asal' => 'Gudang Umum', 'penanggung_jawab_asal' => 'Bagian Umum', 'tanggal' => '2024-01-20', 'keterangan' => 'Penempatan awal'],
                    ],
                    'AST-2024-002' => [
                        ['lokasi_asal' => 'Gudang Umum', 'penanggung_jawab_asal' => 'Bagian Umum', 'tanggal' => '2024-03-01', 'keterangan' => 'Penempatan awal'],
                        ['lokasi_asal' => 'Ruang Kelas TI-2', 'penanggung_jawab_asal' => 'Bagian Sarpras', 'tanggal' => '2024-09-01', 'keterangan' => 'Dipindahkan ke kelas yang lebih besar'],
                    ],
                    'AST-2022-001' => [
                        ['lokasi_asal' => 'Gudang Umum', 'penanggung_jawab_asal' => 'Bagian Umum', 'tanggal' => '2022-06-05', 'keterangan' => 'Serah terima kendaraan operasional'],
                    ],
                    default => [],
                };

                foreach ($mutasi as $m) {
                    $aset->mutasi()->create([
                        'lokasi_asal' => $m['lokasi_asal'],
                        'penanggung_jawab_asal' => $m['penanggung_jawab_asal'],
                        'lokasi_tujuan' => $item['lokasi'],
                        'penanggung_jawab_tujuan' => $item['penanggung_jawab'],
                        'tanggal' => $m['tanggal'],
                        'keterangan' => $m['keterangan'],
                    ]);
                }
            }
        }
    }
}
