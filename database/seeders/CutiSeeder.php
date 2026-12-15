<?php

namespace Database\Seeders;

use App\Models\Cuti;
use App\Models\JenisCuti;
use App\Models\Pegawai;
use App\Models\User;
use App\Services\CutiService;
use Illuminate\Database\Seeder;

class CutiSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(CutiService::class);
        $admin = User::where('email', 'sdm@kampus.test')->first();

        if (! $admin) {
            return;
        }

        $tahunan = JenisCuti::where('kode', 'TAHUNAN')->first();
        $sakit = JenisCuti::where('kode', 'SAKIT')->first();
        $izin = JenisCuti::where('kode', 'IZIN')->first();

        $pegawai = Pegawai::orderBy('id')->get();

        if ($pegawai->count() < 4 || ! $tahunan || ! $sakit || ! $izin) {
            return;
        }

        $mulai = now()->subMonth()->startOfMonth()->addDays(4);

        $data = [
            ['pegawai' => $pegawai[0], 'jenis' => $tahunan, 'hari' => 2, 'status' => 'disetujui', 'alasan' => 'Keperluan keluarga di luar kota.'],
            ['pegawai' => $pegawai[1], 'jenis' => $sakit, 'hari' => 1, 'status' => 'diajukan', 'alasan' => 'Demam dan perlu istirahat sesuai surat dokter.'],
            ['pegawai' => $pegawai[8] ?? $pegawai[2], 'jenis' => $tahunan, 'hari' => 3, 'status' => 'ditolak', 'alasan' => 'Liburan keluarga.'],
            ['pegawai' => $pegawai[9] ?? $pegawai[3], 'jenis' => $izin, 'hari' => 1, 'status' => 'disetujui', 'alasan' => 'Mengurus dokumen kependudukan.'],
        ];

        foreach ($data as $index => $item) {
            $tanggalMulai = $mulai->copy()->addDays($index * 3);
            $tanggalSelesai = $tanggalMulai->copy()->addDays($item['hari'] - 1);

            $cuti = Cuti::updateOrCreate(
                [
                    'pegawai_id' => $item['pegawai']->id,
                    'tanggal_mulai' => $tanggalMulai->toDateString(),
                ],
                [
                    'jenis_cuti_id' => $item['jenis']->id,
                    'tahun' => $tanggalMulai->year,
                    'tanggal_selesai' => $tanggalSelesai->toDateString(),
                    'jumlah_hari' => $item['hari'],
                    'alasan' => $item['alasan'],
                    'status' => 'diajukan',
                ],
            );

            if ($item['status'] === 'disetujui' && $cuti->status === 'diajukan') {
                $service->setujui($cuti, $admin);
            } elseif ($item['status'] === 'ditolak' && $cuti->status === 'diajukan') {
                $service->tolak($cuti, $admin, 'Beban kerja pada periode tersebut sudah penuh.');
            }
        }
    }
}
