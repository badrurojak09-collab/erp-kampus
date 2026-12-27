<?php

namespace Database\Seeders\Demo;

use App\Models\ForumBalasan;
use App\Models\ForumTopik;
use App\Models\Kelas;
use App\Models\Kuis;
use App\Models\KuisJawaban;
use App\Models\KuisPercobaan;
use App\Models\KuisPilihan;
use App\Models\KuisSoal;
use App\Models\LmsBaca;
use App\Models\Mahasiswa;
use App\Models\MateriAjar;
use App\Models\PengumpulanTugas;
use App\Models\PengumumanKelas;
use App\Models\PresensiPercobaan;
use App\Models\PresensiSesi;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoLmsSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'superadmin@kampus.test')->first()
            ?? User::first();
        $kelasList = Kelas::orderBy('id')->take(6)->get();
        $mahasiswaAktif = Mahasiswa::where('status', 'aktif')->orderBy('id')->take(30)->get();

        foreach ($kelasList as $kelas) {
            // Materi ajar
            for ($p = 1; $p <= 4; $p++) {
                MateriAjar::firstOrCreate(
                    ['kelas_id' => $kelas->id, 'pertemuan' => $p, 'judul' => 'Materi Pertemuan '.$p],
                    [
                        'deskripsi' => 'Ringkasan materi pertemuan '.$p.' untuk '.$kelas->mataKuliah?->nama,
                        'tautan' => 'https://contoh.kampus.test/materi/'.$kelas->id.'/'.$p,
                        'status' => 'publish',
                        'urutan' => $p,
                        'created_by' => $admin?->id,
                    ],
                );
            }

            // Pengumuman
            PengumumanKelas::firstOrCreate(
                ['kelas_id' => $kelas->id, 'judul' => 'Pengumuman Kelas '.$kelas->kode_kelas],
                [
                    'user_id' => $admin?->id ?? 1,
                    'isi' => 'Kelas dimulai sesuai jadwal. Pastikan hadir tepat waktu.',
                ],
            );

            // Tugas
            $tugas = Tugas::firstOrCreate(
                ['kelas_id' => $kelas->id, 'judul' => 'Tugas 1 - '.$kelas->mataKuliah?->nama],
                [
                    'deskripsi' => 'Kerjakan soal latihan dan kumpulkan sebelum tenggat.',
                    'tenggat_at' => now()->addDays(7),
                    'nilai_maksimal' => 100,
                    'status' => 'publish',
                    'created_by' => $admin?->id,
                ],
            );

            foreach ($mahasiswaAktif->take(12) as $idx => $mhs) {
                PengumpulanTugas::firstOrCreate(
                    ['tugas_id' => $tugas->id, 'mahasiswa_id' => $mhs->id],
                    [
                        'catatan' => 'Pengumpulan tugas '.$mhs->nama,
                        'submitted_at' => now()->subDays(rand(0, 5)),
                        'terlambat' => $idx % 4 === 0,
                        'nilai' => $idx % 5 === 0 ? null : (70 + ($idx * 3) % 30),
                        'umpan_balik' => $idx % 5 === 0 ? null : 'Baik, tingkatkan.',
                        'dinilai_at' => $idx % 5 === 0 ? null : now(),
                        'dinilai_oleh_id' => $admin?->id,
                    ],
                );
            }

            // Kuis
            $kuis = Kuis::firstOrCreate(
                ['kelas_id' => $kelas->id, 'judul' => 'Kuis 1 - '.$kelas->mataKuliah?->nama],
                [
                    'petunjuk' => 'Pilih jawaban yang paling tepat.',
                    'durasi_menit' => 30,
                    'max_percobaan' => 2,
                    'acak_soal' => true,
                    'tampilkan_nilai' => true,
                    'nilai_lulus' => 60,
                    'status' => 'publish',
                    'created_by' => $admin?->id,
                ],
            );

            $soalIds = [];
            for ($s = 1; $s <= 5; $s++) {
                $soal = KuisSoal::firstOrCreate(
                    ['kuis_id' => $kuis->id, 'urutan' => $s],
                    [
                        'jenis' => 'pilihan_ganda',
                        'pertanyaan' => 'Pertanyaan '.$s.' untuk '.$kelas->mataKuliah?->nama,
                        'bobot' => 20,
                    ],
                );
                $soalIds[] = $soal->id;
                for ($o = 1; $o <= 4; $o++) {
                    KuisPilihan::firstOrCreate(
                        ['soal_id' => $soal->id, 'urutan' => $o],
                        [
                            'teks' => 'Pilihan '.$o,
                            'benar' => $o === 1,
                        ],
                    );
                }
            }

            foreach ($mahasiswaAktif->take(8) as $mhs) {
                $percobaan = KuisPercobaan::firstOrCreate(
                    ['kuis_id' => $kuis->id, 'mahasiswa_id' => $mhs->id],
                    [
                        'mulai_at' => now()->subDays(2),
                        'batas_at' => now()->subDays(2)->addMinutes(30),
                        'selesai_at' => now()->subDays(2)->addMinutes(25),
                        'nilai' => rand(50, 100),
                        'lulus' => true,
                        'status' => 'selesai',
                    ],
                );
                foreach ($soalIds as $sid) {
                    $pilihan = KuisPilihan::where('soal_id', $sid)->where('benar', true)->first();
                    KuisJawaban::firstOrCreate(
                        ['percobaan_id' => $percobaan->id, 'soal_id' => $sid],
                        [
                            'pilihan_id' => $pilihan?->id,
                            'benar' => true,
                            'dijawab_at' => now(),
                        ],
                    );
                }
            }

            // Forum
            $topik = ForumTopik::firstOrCreate(
                ['kelas_id' => $kelas->id, 'judul' => 'Diskusi Umum '.$kelas->kode_kelas],
                [
                    'user_id' => $admin?->id ?? 1,
                    'isi' => 'Silakan diskusi materi di sini.',
                    'status' => 'aktif',
                    'is_pinned' => true,
                ],
            );
            ForumBalasan::firstOrCreate(
                ['topik_id' => $topik->id, 'isi' => 'Terima kasih, materi sangat membantu.'],
                ['user_id' => $mahasiswaAktif->first()?->user_id ?? $admin?->id],
            );

            // Presensi sesi
            $sesi = PresensiSesi::firstOrCreate(
                ['kelas_id' => $kelas->id, 'pertemuan' => 1],
                [
                    'kode_hash' => 'SESI'.$kelas->id.'P1',
                    'batas_at' => now()->addHour(),
                    'status' => 'selesai',
                    'dibuka_oleh_id' => $admin?->id,
                    'dibuka_at' => now()->subDays(1),
                    'ditutup_at' => now()->subDays(1)->addHour(),
                ],
            );
            foreach ($mahasiswaAktif->take(10) as $mhs) {
                PresensiPercobaan::firstOrCreate(
                    ['sesi_id' => $sesi->id, 'mahasiswa_id' => $mhs->id],
                    ['jumlah_salah' => 0, 'terkunci' => false],
                );
            }

            // Lms baca (beberapa mahasiswa baca materi pertama)
            foreach ($mahasiswaAktif->take(15) as $mhs) {
                if ($mhs->user_id) {
                    LmsBaca::firstOrCreate(
                        ['user_id' => $mhs->user_id, 'jenis' => 'materi', 'item_id' => MateriAjar::where('kelas_id', $kelas->id)->first()?->id ?? 1],
                        ['read_at' => now()],
                    );
                }
            }
        }
    }
}
