<?php

namespace Database\Seeders;

use App\Models\Dosen;
use App\Models\Jabatan;
use App\Models\Pegawai;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Database\Seeder;

class PegawaiSeeder extends Seeder
{
    public function run(): void
    {
        $dosenTetap = Jabatan::where('nama', 'Dosen Tetap')->first();
        $dosenKontrak = Jabatan::where('nama', 'Dosen Kontrak')->first();
        $kepalaBiro = Jabatan::where('nama', 'Kepala Biro')->first();
        $staf = Jabatan::where('nama', 'Staf Administrasi')->first();

        $akunDosen = User::where('email', 'dosen@kampus.test')->first();

        foreach (Dosen::with('prodi')->orderBy('id')->get() as $index => $dosen) {
            $unit = UnitKerja::where('prodi_id', $dosen->prodi_id)->first();

            $pegawai = Pegawai::updateOrCreate(
                ['nip' => $dosen->nidn],
                [
                    'nama' => $dosen->nama,
                    'jenis_kelamin' => $index % 2 === 0 ? 'L' : 'P',
                    'tanggal_lahir' => now()->subYears(40 + $index)->subDays($index * 37)->toDateString(),
                    'alamat' => 'Jl. Pendidikan No. '.($index + 1).', Kota Bandung',
                    'telepon' => '08120000'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                    'email' => 'pegawai'.($index + 1).'@kampus.test',
                    'status_kepegawaian' => $index < 5 ? 'tetap' : 'kontrak',
                    'tanggal_masuk' => now()->subYears(5 + $index)->startOfYear()->toDateString(),
                    'unit_kerja_id' => $unit?->id,
                    'jabatan_id' => $index < 5 ? $dosenTetap?->id : $dosenKontrak?->id,
                    'prodi_id' => $dosen->prodi_id,
                    'user_id' => $akunDosen && $dosen->user_id === $akunDosen->id ? $akunDosen->id : null,
                ],
            );

            $dosen->update(['pegawai_id' => $pegawai->id]);
        }

        $tendik = [
            ['nip' => '198501012010011001', 'nama' => 'Hesti Rahmawati', 'jk' => 'P', 'unit' => 'BAAK', 'jabatan' => $kepalaBiro, 'status' => 'tetap'],
            ['nip' => '199002022015021002', 'nama' => 'Yudi Hermawan', 'jk' => 'L', 'unit' => 'BAAK', 'jabatan' => $staf, 'status' => 'tetap'],
            ['nip' => '199303032018031003', 'nama' => 'Maya Puspita', 'jk' => 'P', 'unit' => 'BAUK', 'jabatan' => $staf, 'status' => 'kontrak'],
            ['nip' => '199504042020041004', 'nama' => 'Rangga Saputra', 'jk' => 'L', 'unit' => 'BAU', 'jabatan' => $staf, 'status' => 'honorer'],
        ];

        foreach ($tendik as $index => $item) {
            $unit = UnitKerja::where('kode', $item['unit'])->first();

            Pegawai::updateOrCreate(
                ['nip' => $item['nip']],
                [
                    'nama' => $item['nama'],
                    'jenis_kelamin' => $item['jk'],
                    'tanggal_lahir' => now()->subYears(30 + $index)->subDays($index * 41)->toDateString(),
                    'alamat' => 'Jl. Kampus No. '.($index + 10).', Kota Bandung',
                    'telepon' => '08130000'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                    'email' => 'tendik'.($index + 1).'@kampus.test',
                    'status_kepegawaian' => $item['status'],
                    'tanggal_masuk' => now()->subYears(3 + $index)->startOfYear()->toDateString(),
                    'unit_kerja_id' => $unit?->id,
                    'jabatan_id' => $item['jabatan']?->id,
                    'prodi_id' => null,
                ],
            );
        }
    }
}
