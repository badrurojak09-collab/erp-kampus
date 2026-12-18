<?php

namespace Database\Seeders;

use App\Models\AkreditasiBorang;
use App\Models\AkreditasiButir;
use App\Models\AkreditasiProdi;
use App\Models\AmiAuditor;
use App\Models\AmiInstrumen;
use App\Models\AmiPeriode;
use App\Models\AmiTemuan;
use App\Models\AmiTemuanRiwayat;
use App\Models\AmiTugas;
use App\Models\Pegawai;
use App\Models\PengaturanSistem;
use App\Models\Prodi;
use App\Models\Rtm;
use App\Models\SpmiDokumen;
use App\Models\SpmiPpepItem;
use App\Models\SpmiSiklus;
use App\Models\SpmiStandar;
use App\Models\TahunAkademik;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Database\Seeder;

class SpmiSeeder extends Seeder
{
    public function run(): void
    {
        $this->siapkanIdentitas();
        $standar = $this->buatStandar();
        $this->buatDokumen();
        $this->buatSiklus($standar);
        $this->buatAmi($standar);
        $this->buatRtm();
        $this->buatAkreditasi();
    }

    private function siapkanIdentitas(): void
    {
        $sistem = PengaturanSistem::aktif();

        if ($sistem->nama_institusi === 'ERP Kampus') {
            $sistem->update([
                'nama_institusi' => 'STMIK AL-FATH',
                'jenis_perguruan_tinggi' => 'sekolah_tinggi',
                'alamat' => 'Jl. Soekarno-Hatta No. 123, Bandung',
                'telepon' => '022-1234567',
                'email' => 'info@stmikalfath.ac.id',
            ]);
        }
    }

    /**
     * @return array<string, SpmiStandar>
     */
    private function buatStandar(): array
    {
        $data = [
            ['kode' => 'SNP-1', 'nomor_urut' => 1, 'nama' => 'Standar Kompetensi Lulusan', 'kategori' => 'kemahasiswaan', 'unit' => 'BAAK', 'pernyataan' => 'Lulusan memiliki kompetensi sikap, pengetahuan, dan keterampilan sesuai profil lulusan program studi.'],
            ['kode' => 'SNP-2', 'nomor_urut' => 2, 'nama' => 'Standar Isi Pembelajaran', 'kategori' => 'pembelajaran', 'unit' => 'BAAK', 'pernyataan' => 'Kurikulum dan RPS memuat capaian pembelajaran yang terukur dan relevan dengan kebutuhan industri.'],
            ['kode' => 'SNP-3', 'nomor_urut' => 3, 'nama' => 'Standar Proses Pembelajaran', 'kategori' => 'pembelajaran', 'unit' => 'BAAK', 'pernyataan' => 'Pembelajaran dilaksanakan secara interaktif, kolaboratif, dan didukung sumber belajar yang memadai.'],
            ['kode' => 'SNP-4', 'nomor_urut' => 4, 'nama' => 'Standar Penilaian Pendidikan', 'kategori' => 'pembelajaran', 'unit' => 'BAAK', 'pernyataan' => 'Penilaian bersifat objektif, transparan, dan sesuai dengan capaian pembelajaran.'],
            ['kode' => 'SNP-5', 'nomor_urut' => 5, 'nama' => 'Standar Dosen dan Tenaga Kependidikan', 'kategori' => 'dosen_tendik', 'unit' => 'BAU', 'pernyataan' => 'Dosen dan tenaga kependidikan memenuhi kualifikasi serta menjalankan tugas secara profesional.'],
            ['kode' => 'SNP-6', 'nomor_urut' => 6, 'nama' => 'Standar Penelitian', 'kategori' => 'penelitian', 'unit' => 'BAAK', 'pernyataan' => 'Dosen melaksanakan penelitian yang bermutu dan terpublikasi.'],
            ['kode' => 'SNP-7', 'nomor_urut' => 7, 'nama' => 'Standar Pengabdian kepada Masyarakat', 'kategori' => 'pengabdian', 'unit' => 'BAAK', 'pernyataan' => 'Dosen melaksanakan pengabdian kepada masyarakat yang memberi manfaat nyata.'],
            ['kode' => 'SNP-8', 'nomor_urut' => 8, 'nama' => 'Standar Tata Kelola dan Pembiayaan', 'kategori' => 'tata_kelola', 'unit' => 'BAUK', 'pernyataan' => 'Tata kelola dan pembiayaan transparan, akuntabel, dan mendukung tercapainya visi institusi.'],
        ];

        $hasil = [];

        foreach ($data as $item) {
            $unitId = UnitKerja::where('kode', $item['unit'])->value('id');

            $standar = SpmiStandar::updateOrCreate(
                ['kode' => $item['kode']],
                [
                    'nomor_urut' => $item['nomor_urut'],
                    'nama' => $item['nama'],
                    'kategori' => $item['kategori'],
                    'pernyataan' => $item['pernyataan'],
                    'penanggung_jawab_unit_id' => $unitId,
                    'tahun_berlaku' => 2026,
                    'is_aktif' => true,
                ],
            );

            $kodeIndikator = str_replace('-', '', $standar->kode);
            $indikator = [
                ['kode' => $kodeIndikator.'-I1', 'pernyataan' => 'Tersedia dokumen perencanaan dan bukti pelaksanaan '.strtolower($item['nama']).'.', 'target' => '100', 'satuan' => '%'],
                ['kode' => $kodeIndikator.'-I2', 'pernyataan' => 'Hasil evaluasi '.strtolower($item['nama']).' memenuhi target yang ditetapkan.', 'target' => '100', 'satuan' => '%'],
            ];

            foreach ($indikator as $row) {
                $standar->indikator()->updateOrCreate(['kode' => $row['kode']], $row);
            }

            $hasil[$item['kode']] = $standar->fresh('indikator');
        }

        return $hasil;
    }

    private function buatDokumen(): void
    {
        $prodiTi = Prodi::where('kode_prodi', 'TI')->first();
        $unitTi = UnitKerja::where('kode', 'PR-TI')->value('id');

        $data = [
            ['kode' => 'KBM-2026', 'judul' => 'Kebijakan Sistem Penjaminan Mutu Internal', 'jenis' => 'kebijakan', 'versi' => '02', 'status' => 'berlaku', 'pemilik' => 'Lembaga Penjaminan Mutu', 'ringkasan' => 'Kebijakan utama pelaksanaan SPMI STMIK AL-FATH.'],
            ['kode' => 'MSPMI-2026', 'judul' => 'Manual Sistem Penjaminan Mutu Internal', 'jenis' => 'manual', 'versi' => '01', 'status' => 'berlaku', 'pemilik' => 'Lembaga Penjaminan Mutu', 'ringkasan' => 'Panduan tata cara dan alur kerja SPMI.'],
            ['kode' => 'SMP-2026', 'judul' => 'Standar Mutu Pembelajaran', 'jenis' => 'standar', 'versi' => '01', 'status' => 'berlaku', 'pemilik' => 'Bagian Akademik', 'ringkasan' => 'Standar proses, isi, dan penilaian pembelajaran.'],
            ['kode' => 'SOP-RPS-2026', 'judul' => 'SOP Penyusunan dan Peninjauan RPS', 'jenis' => 'sop', 'versi' => '01', 'status' => 'berlaku', 'pemilik' => 'Program Studi Teknik Informatika', 'ringkasan' => 'Prosedur operasional penyusunan RPS.'],
            ['kode' => 'RENSTRA-2026', 'judul' => 'Rencana Strategis STMIK AL-FATH 2026-2030', 'jenis' => 'renstra', 'versi' => '01', 'status' => 'berlaku', 'pemilik' => 'Bagian Perencanaan', 'ringkasan' => 'Arah kebijakan dan target mutu lima tahunan.'],
            ['kode' => 'LPM-2025', 'judul' => 'Laporan Evaluasi Mutu Tahun Akademik 2025/2026', 'jenis' => 'laporan', 'versi' => '01', 'status' => 'revisi', 'pemilik' => 'Lembaga Penjaminan Mutu', 'ringkasan' => 'Laporan capaian mutu dan rencana perbaikan.'],
        ];

        foreach ($data as $item) {
            SpmiDokumen::updateOrCreate(
                ['kode' => $item['kode']],
                array_merge($item, [
                    'tahun' => 2026,
                    'tanggal_terbit' => '2026-09-01',
                    'prodi_id' => $item['kode'] === 'SOP-RPS-2026' ? $prodiTi?->id : null,
                    'unit_kerja_id' => $item['kode'] === 'SOP-RPS-2026' ? $unitTi : null,
                    'penyimpanan' => 'lokal',
                ]),
            );
        }
    }

    /**
     * @param  array<string, SpmiStandar>  $standar
     */
    private function buatSiklus(array $standar): void
    {
        $tahunId = TahunAkademik::aktif()->value('id');
        $pegawaiId = Pegawai::orderBy('id')->value('id');
        $unitBaak = UnitKerja::where('kode', 'BAAK')->value('id');

        $siklus = SpmiSiklus::updateOrCreate(
            ['nama' => 'Siklus SPMI 2026/2027 Ganjil'],
            [
                'tahun_akademik_id' => $tahunId,
                'periode' => '2026/2027-Ganjil',
                'status' => 'berjalan',
                'tanggal_mulai' => now()->subMonths(2)->toDateString(),
                'tanggal_selesai' => now()->addMonths(2)->toDateString(),
                'keterangan' => 'Siklus PPEPP tahun akademik aktif STMIK AL-FATH.',
            ],
        );

        $items = [
            [
                'kode' => 'SNP-1',
                'target' => 100,
                'realisasi' => 90,
                'tercapai' => true,
                'catatan_pelaksanaan' => 'Tracer study lulusan dan data masa tunggu kerja sudah terkumpul.',
                'analisis_evaluasi' => 'Capaian kompetensi lulusan sudah mendekati target.',
                'rekomendasi_evaluasi' => 'Perluas mitra industri untuk magang mahasiswa.',
            ],
            [
                'kode' => 'SNP-3',
                'target' => 100,
                'realisasi' => 72,
                'tercapai' => false,
                'catatan_pelaksanaan' => 'Sebagian kelas belum memakai LMS secara penuh.',
                'analisis_evaluasi' => 'Kesiapan dosen memakai LMS belum merata.',
                'rekomendasi_evaluasi' => 'Pelatihan LMS untuk seluruh dosen pengampu.',
                'tindakan_koreksi' => 'Menyelenggarakan pelatihan LMS dan pendampingan dosen.',
                'tenggat' => now()->addDays(30)->toDateString(),
                'status_pengendalian' => 'proses',
                'tindak_lanjut' => 'Workshop LMS tahap pertama untuk dosen pengampu mata kuliah inti.',
            ],
            [
                'kode' => 'SNP-4',
                'target' => 100,
                'realisasi' => 88,
                'tercapai' => true,
                'catatan_pelaksanaan' => 'Validasi soal UTS dan UAS berjalan tertib.',
                'analisis_evaluasi' => 'Penilaian sudah sesuai rubrik.',
                'rekomendasi_evaluasi' => 'Tambahkan bank soal berbasis capaian pembelajaran.',
            ],
        ];

        foreach ($items as $item) {
            $row = $standar[$item['kode']] ?? null;

            if (! $row) {
                continue;
            }

            SpmiPpepItem::updateOrCreate(
                ['siklus_id' => $siklus->id, 'standar_id' => $row->id],
                [
                    'indikator_id' => $row->indikator->first()?->id,
                    'pegawai_id' => $pegawaiId,
                    'unit_kerja_id' => $unitBaak,
                    'target' => $item['target'],
                    'satuan' => '%',
                    'jadwal_mulai' => now()->subMonths(2)->toDateString(),
                    'jadwal_selesai' => now()->addMonths(2)->toDateString(),
                    'realisasi' => $item['realisasi'],
                    'catatan_pelaksanaan' => $item['catatan_pelaksanaan'],
                    'tercapai' => $item['tercapai'],
                    'analisis_evaluasi' => $item['analisis_evaluasi'],
                    'rekomendasi_evaluasi' => $item['rekomendasi_evaluasi'],
                    'tindakan_koreksi' => $item['tindakan_koreksi'] ?? null,
                    'pengendalian_pegawai_id' => isset($item['tindakan_koreksi']) ? $pegawaiId : null,
                    'tenggat' => $item['tenggat'] ?? null,
                    'status_pengendalian' => $item['status_pengendalian'] ?? 'belum',
                    'tindak_lanjut' => $item['tindak_lanjut'] ?? null,
                ],
            );
        }
    }

    /**
     * @param  array<string, SpmiStandar>  $standar
     */
    private function buatAmi(array $standar): void
    {
        $tahunId = TahunAkademik::aktif()->value('id');
        $prodiTi = Prodi::where('kode_prodi', 'TI')->first();
        $prodiSi = Prodi::where('kode_prodi', 'SI')->first();
        $unitBaak = UnitKerja::where('kode', 'BAAK')->value('id');
        $prodiIds = array_values(array_filter([$prodiTi?->id, $prodiSi?->id]));
        $standarIds = array_values(array_map(fn ($s) => $s->id, array_slice($standar, 0, 3)));
        $adminSpmi = User::where('email', 'spmi@kampus.test')->first();

        $periodeAktif = AmiPeriode::updateOrCreate(
            ['nama' => 'AMI STMIK AL-FATH 2026/2027'],
            [
                'tahun_akademik_id' => $tahunId,
                'tahun' => 2026,
                'tanggal_mulai' => now()->subDays(10)->toDateString(),
                'tanggal_selesai' => now()->addDays(5)->toDateString(),
                'status' => 'berjalan',
                'lingkup' => 'Audit mutu internal program studi Teknik Informatika dan Sistem Informasi.',
                'prodi_ids' => $prodiIds,
                'unit_ids' => $unitBaak ? [$unitBaak] : [],
                'standar_ids' => $standarIds,
                'keterangan' => 'Periode AMI tahun akademik 2026/2027.',
            ],
        );

        $periodeLalu = AmiPeriode::updateOrCreate(
            ['nama' => 'AMI STMIK AL-FATH 2025/2026'],
            [
                'tahun_akademik_id' => null,
                'tahun' => 2025,
                'tanggal_mulai' => now()->subYear()->startOfMonth()->toDateString(),
                'tanggal_selesai' => now()->subYear()->startOfMonth()->addDays(10)->toDateString(),
                'status' => 'selesai',
                'lingkup' => 'Audit mutu internal seluruh program studi.',
                'prodi_ids' => $prodiIds,
                'unit_ids' => $unitBaak ? [$unitBaak] : [],
                'standar_ids' => $standarIds,
                'keterangan' => 'Periode AMI tahun sebelumnya.',
            ],
        );

        $pegawaiKetua = Pegawai::where('nama', 'like', 'Dr. Hendra Gunawan%')->value('id');
        $pegawaiBaak = Pegawai::where('nama', 'like', 'Hesti Rahmawati%')->value('id');

        $ketua = AmiAuditor::updateOrCreate(
            ['nama' => 'Dr. Hendra Gunawan, S.E., M.M.'],
            [
                'pegawai_id' => $pegawaiKetua,
                'unit_kerja_id' => UnitKerja::where('kode', 'FK-FEB')->value('id'),
                'sertifikat' => 'Sertifikat Auditor Mutu Internal BAN-PT 2024',
                'is_ketua' => true,
            ],
        );

        $anggota = AmiAuditor::updateOrCreate(
            ['nama' => 'Hesti Rahmawati'],
            [
                'pegawai_id' => $pegawaiBaak,
                'unit_kerja_id' => $unitBaak,
                'sertifikat' => 'Sertifikat Auditor Mutu Internal Kampus 2024',
                'is_ketua' => false,
            ],
        );

        AmiTugas::updateOrCreate(
            ['periode_id' => $periodeAktif->id, 'auditor_id' => $ketua->id, 'tanggal' => now()->addDays(2)->toDateString()],
            [
                'prodi_id' => $prodiTi?->id,
                'unit_kerja_id' => $unitBaak,
                'ruang' => 'Ruang Rapat 1',
                'status' => 'dijadwalkan',
                'catatan' => 'Audit dokumen mutu program studi TI.',
            ],
        );

        AmiTugas::updateOrCreate(
            ['periode_id' => $periodeAktif->id, 'auditor_id' => $anggota->id, 'tanggal' => now()->addDays(4)->toDateString()],
            [
                'prodi_id' => $prodiSi?->id,
                'unit_kerja_id' => $unitBaak,
                'ruang' => 'Ruang Rapat 2',
                'status' => 'dijadwalkan',
                'catatan' => 'Audit dokumen mutu program studi SI.',
            ],
        );

        AmiTugas::updateOrCreate(
            ['periode_id' => $periodeAktif->id, 'auditor_id' => $ketua->id, 'tanggal' => now()->subDays(5)->toDateString()],
            [
                'prodi_id' => $prodiTi?->id,
                'unit_kerja_id' => $unitBaak,
                'ruang' => 'Ruang Rapat 1',
                'status' => 'selesai',
                'catatan' => 'Verifikasi lapangan awal.',
            ],
        );

        $instrumenData = [
            ['kode' => 'SNP-1', 'pertanyaan' => 'Dokumen tracer study lulusan tersedia dan diperbarui setiap tahun.', 'jawaban' => 'sesuai', 'bobot' => 2, 'prodi_id' => $prodiTi?->id, 'unit_kerja_id' => $unitBaak],
            ['kode' => 'SNP-3', 'pertanyaan' => 'Seluruh kelas menggunakan LMS untuk materi dan penilaian.', 'jawaban' => 'sebagian', 'bobot' => 2, 'prodi_id' => $prodiTi?->id, 'unit_kerja_id' => $unitBaak, 'temuan' => 'Beberapa kelas belum memakai LMS secara penuh.'],
            ['kode' => 'SNP-4', 'pertanyaan' => 'Soal ujian divalidasi oleh tim penjaminan mutu sebelum digunakan.', 'jawaban' => 'tidak_sesuai', 'bobot' => 1, 'prodi_id' => $prodiSi?->id, 'unit_kerja_id' => $unitBaak, 'temuan' => 'Validasi soal belum terdokumentasi untuk semua mata kuliah.'],
            ['kode' => 'SNP-2', 'pertanyaan' => 'RPS setiap mata kuliah ditinjau minimal sekali setiap tahun.', 'jawaban' => 'tidak_berlaku', 'bobot' => 1, 'prodi_id' => $prodiSi?->id, 'unit_kerja_id' => $unitBaak],
        ];

        $instrumenAktif = [];

        foreach ($instrumenData as $item) {
            $standarItem = $standar[$item['kode']] ?? null;

            if (! $standarItem) {
                continue;
            }

            $instrumenAktif[$item['kode']] = AmiInstrumen::updateOrCreate(
                ['periode_id' => $periodeAktif->id, 'pertanyaan' => $item['pertanyaan']],
                [
                    'standar_id' => $standarItem->id,
                    'indikator_id' => $standarItem->indikator->first()?->id,
                    'unit_kerja_id' => $item['unit_kerja_id'],
                    'prodi_id' => $item['prodi_id'],
                    'bobot' => $item['bobot'],
                    'jawaban' => $item['jawaban'],
                    'temuan' => $item['temuan'] ?? null,
                    'catatan' => null,
                ],
            );
        }

        $temuanSatu = AmiTemuan::updateOrCreate(
            ['periode_id' => $periodeAktif->id, 'uraian' => 'Beberapa kelas belum memakai LMS secara penuh untuk materi dan penilaian.'],
            [
                'instrumen_id' => $instrumenAktif['SNP-3']->id ?? null,
                'kategori' => 'minor',
                'standar_id' => $standar['SNP-3']->id ?? null,
                'unit_kerja_id' => $unitBaak,
                'prodi_id' => $prodiTi?->id,
                'auditor_id' => $ketua->id,
                'tanggal' => now()->subDays(4)->toDateString(),
                'status' => 'dalam_perbaikan',
            ],
        );

        $temuanDua = AmiTemuan::updateOrCreate(
            ['periode_id' => $periodeAktif->id, 'uraian' => 'Validasi soal ujian belum terdokumentasi untuk seluruh mata kuliah di program studi Sistem Informasi.'],
            [
                'instrumen_id' => $instrumenAktif['SNP-4']->id ?? null,
                'kategori' => 'mayor',
                'standar_id' => $standar['SNP-4']->id ?? null,
                'unit_kerja_id' => $unitBaak,
                'prodi_id' => $prodiSi?->id,
                'auditor_id' => $anggota->id,
                'tanggal' => now()->subDays(3)->toDateString(),
                'status' => 'terbuka',
            ],
        );

        $tindakanSatu = $temuanSatu->tindakan()->updateOrCreate(
            ['tindakan' => 'Pelatihan LMS untuk seluruh dosen pengampu mata kuliah inti.'],
            [
                'penanggung_jawab' => 'Hesti Rahmawati',
                'tenggat' => now()->addDays(20)->toDateString(),
                'catatan_pelaksana' => 'Pelatihan tahap pertama sudah dijadwalkan.',
                'status_verifikasi' => 'menunggu',
            ],
        );

        $temuanLalu = AmiTemuan::updateOrCreate(
            ['periode_id' => $periodeLalu->id, 'uraian' => 'Dokumen RPS beberapa mata kuliah belum ditandatangani dosen pengampu.'],
            [
                'kategori' => 'minor',
                'standar_id' => $standar['SNP-2']->id ?? null,
                'unit_kerja_id' => $unitBaak,
                'prodi_id' => $prodiTi?->id,
                'auditor_id' => $ketua->id,
                'tanggal' => now()->subYear()->startOfMonth()->addDays(3)->toDateString(),
                'status' => 'selesai',
            ],
        );

        $tindakanLalu = $temuanLalu->tindakan()->updateOrCreate(
            ['tindakan' => 'Penandatanganan ulang seluruh RPS oleh dosen pengampu.'],
            [
                'penanggung_jawab' => 'Hesti Rahmawati',
                'tenggat' => now()->subYear()->startOfMonth()->addDays(15)->toDateString(),
                'catatan_pelaksana' => 'Seluruh RPS sudah ditandatangani.',
                'status_verifikasi' => 'diterima',
                'catatan_verifikasi' => 'Bukti RPS lengkap, temuan ditutup.',
                'diverifikasi_oleh_id' => $adminSpmi?->id,
                'diverifikasi_at' => now()->subYear()->startOfMonth()->addDays(20),
            ],
        );

        AmiTemuanRiwayat::firstOrCreate([
            'temuan_id' => $temuanLalu->id,
            'tindakan_koreksi_id' => $tindakanLalu->id,
            'aksi' => 'verifikasi_diterima',
        ], [
            'user_id' => $adminSpmi?->id,
            'keterangan' => 'Bukti RPS lengkap, temuan ditutup.',
        ]);

        AmiTemuanRiwayat::firstOrCreate([
            'temuan_id' => $temuanDua->id,
            'aksi' => 'temuan_dibuat',
        ], [
            'user_id' => $adminSpmi?->id,
            'keterangan' => 'Temuan audit dicatat.',
        ]);

        AmiTemuanRiwayat::firstOrCreate([
            'temuan_id' => $temuanSatu->id,
            'tindakan_koreksi_id' => $tindakanSatu->id,
            'aksi' => 'tindakan_ditambahkan',
        ], [
            'user_id' => $adminSpmi?->id,
            'keterangan' => 'Tindakan koreksi ditambahkan: '.$tindakanSatu->tindakan,
        ]);
    }

    private function buatRtm(): void
    {
        $tahunId = TahunAkademik::aktif()->value('id');

        $rtm = Rtm::updateOrCreate(
            ['agenda' => 'Tinjauan capaian SPMI dan tindak lanjut temuan AMI tahun akademik 2026/2027.'],
            [
                'tanggal' => now()->addDays(14)->toDateString(),
                'tahun_akademik_id' => $tahunId,
                'peserta' => 'Pimpinan STMIK AL-FATH, Kepala Program Studi, Lembaga Penjaminan Mutu, Bagian Akademik.',
                'notulen' => 'Rapat membahas capaian standar mutu, temuan AMI, dan rencana perbaikan pembelajaran berbasis LMS.',
            ],
        );

        $rtm->tindakLanjut()->updateOrCreate(
            ['uraian' => 'Pelatihan dan pendampingan LMS untuk seluruh dosen pengampu.'],
            [
                'penanggung_jawab' => 'Hesti Rahmawati',
                'tenggat' => now()->addDays(30)->toDateString(),
                'status' => 'proses',
            ],
        );

        $rtm->tindakLanjut()->updateOrCreate(
            ['uraian' => 'Audit internal tindak lanjut temuan mayor program studi Sistem Informasi.'],
            [
                'penanggung_jawab' => 'Lembaga Penjaminan Mutu',
                'tenggat' => now()->addDays(45)->toDateString(),
                'status' => 'belum',
            ],
        );
    }

    private function buatAkreditasi(): void
    {
        $prodiTi = Prodi::where('kode_prodi', 'TI')->first();
        $prodiSi = Prodi::where('kode_prodi', 'SI')->first();

        if ($prodiTi) {
            AkreditasiProdi::updateOrCreate(
                ['prodi_id' => $prodiTi->id, 'nomor_sk' => '0120/SK/BAN-PT/Akred/S/VI/2019'],
                [
                    'peringkat' => 'Baik',
                    'lembaga' => 'BAN-PT',
                    'tanggal_sk' => today()->subYears(5)->toDateString(),
                    'masa_berlaku_akhir' => today()->subYear()->toDateString(),
                    'status' => 'riwayat',
                    'keterangan' => 'Riwayat akreditasi sebelumnya.',
                ],
            );
        }

        if ($prodiSi) {
            AkreditasiProdi::updateOrCreate(
                ['prodi_id' => $prodiSi->id, 'nomor_sk' => '0955/SK/BAN-PT/Akred/S/XI/2020'],
                [
                    'peringkat' => 'A',
                    'lembaga' => 'BAN-PT',
                    'tanggal_sk' => today()->subYears(4)->toDateString(),
                    'masa_berlaku_akhir' => today()->subMonths(6)->toDateString(),
                    'status' => 'riwayat',
                    'keterangan' => 'Riwayat akreditasi sebelumnya.',
                ],
            );
        }

        $borang = [
            ['prodi_id' => $prodiTi?->id, 'nama' => 'Borang Program Studi Teknik Informatika', 'jenis' => 'borang', 'keterangan' => 'Borang akreditasi program studi.'],
            ['prodi_id' => $prodiTi?->id, 'nama' => 'Laporan Evaluasi Diri Teknik Informatika', 'jenis' => 'led', 'keterangan' => 'LED program studi.'],
            ['prodi_id' => null, 'nama' => 'Borang Institusi STMIK AL-FATH', 'jenis' => 'borang', 'keterangan' => 'Borang akreditasi institusi.'],
            ['prodi_id' => null, 'nama' => 'Laporan Evaluasi Diri Institusi', 'jenis' => 'led', 'keterangan' => 'LED institusi.'],
        ];

        foreach ($borang as $item) {
            AkreditasiBorang::updateOrCreate(
                ['prodi_id' => $item['prodi_id'], 'nama' => $item['nama']],
                ['jenis' => $item['jenis'], 'keterangan' => $item['keterangan']],
            );
        }

        $butir = [
            ['prodi_id' => $prodiTi?->id, 'nomor' => '1', 'butir' => 'Visi, misi, dan tujuan program studi terdokumentasi dan dipahami sivitas akademika.', 'status' => 'ada', 'catatan' => 'Dokumen tersedia di website dan papan informasi.'],
            ['prodi_id' => $prodiTi?->id, 'nomor' => '2', 'butir' => 'Kurikulum ditinjau bersama pemangku kepentingan setiap tahun.', 'status' => 'ada', 'catatan' => 'Berita acara peninjauan kurikulum tersedia.'],
            ['prodi_id' => $prodiTi?->id, 'nomor' => '3', 'butir' => 'Data tracer study lulusan diperbarui setiap tahun.', 'status' => 'tidak', 'catatan' => 'Sedang dalam penyusunan laporan tracer study terbaru.'],
            ['prodi_id' => null, 'nomor' => '1', 'butir' => 'Renstra institusi memuat target mutu yang terukur.', 'status' => 'ada', 'catatan' => 'Renstra 2026-2030 sudah disahkan.'],
            ['prodi_id' => null, 'nomor' => '2', 'butir' => 'Sistem penjaminan mutu internal berjalan dan dievaluasi berkala.', 'status' => 'ada', 'catatan' => 'Siklus PPEPP berjalan.'],
        ];

        foreach ($butir as $item) {
            AkreditasiButir::updateOrCreate(
                ['prodi_id' => $item['prodi_id'], 'nomor' => $item['nomor'], 'butir' => $item['butir']],
                ['status' => $item['status'], 'catatan' => $item['catatan']],
            );
        }
    }
}
