<?php

namespace Database\Seeders;

use App\Models\CmsArtikel;
use App\Models\CmsFasilitas;
use App\Models\CmsPengaturan;
use App\Models\CmsProdiTampil;
use App\Models\CmsStatistik;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Database\Seeder;

class CmsLandingSeeder extends Seeder
{
    public function run(): void
    {
        CmsPengaturan::updateOrCreate(
            ['id' => 1],
            [
                'hero_kicker' => 'Penerimaan Mahasiswa Baru & Profil Institusi',
                'hero_judul' => 'Menumbuhkan Pemikir Kritis dan Pemimpin Masa Depan',
                'hero_subjudul' => 'Pendidikan tinggi terakreditasi yang memadukan kedalaman akademik, riset terapan, dan ekosistem digital terintegrasi untuk membentuk lulusan yang berdampak nyata.',
                'hero_cta_primer_label' => 'Daftar PMB',
                'hero_cta_sekunder_label' => 'Masuk',
                'sambutan_nama' => 'Prof. Dr. H. Ahmad Fauzi, M.Si.',
                'sambutan_jabatan' => 'Rektor',
                'sambutan_kutipan' => 'Perguruan tinggi terbaik bukan hanya tempat mentransfer ilmu, melainkan ruang bertumbuh bagi karakter, integritas, dan keberanian berkarya.',
                'sambutan_isi' => "Selamat datang di portal resmi institusi kami. Kami berkomitmen menghadirkan pengalaman belajar yang berakar pada mutu akademik, keterbukaan terhadap kolaborasi global, serta kepedulian nyata terhadap kebutuhan masyarakat dan dunia kerja.\n\nMelalui kurikulum berbasis capaian pembelajaran, dosen berpengalaman, dan layanan kampus digital yang terintegrasi, kami mendampingi setiap mahasiswa sejak hari pertama perkuliahan hingga siap menapaki karier maupun pengabdian.",
                'footer_deskripsi' => 'Institusi pendidikan tinggi yang berdedikasi pada mutu pembelajaran, penelitian terapan, dan pengabdian masyarakat berkelanjutan.',
                'footer_copyright' => '© :tahun :nama. Seluruh hak cipta dilindungi.',
                'tampil_statistik' => true,
                'tampil_prodi' => true,
                'tampil_sambutan' => true,
                'tampil_fasilitas' => true,
                'tampil_berita' => true,
                'tampil_pengumuman' => true,
                'tampil_cta_pmb' => true,
            ],
        );

        $statistik = [
            [
                'label' => 'Mahasiswa Aktif',
                'nilai' => '1.250',
                'suffix' => '+',
                'keterangan' => 'Terdaftar pada semester berjalan',
                'sumber' => 'mahasiswa_aktif',
                'urutan' => 1,
                'is_aktif' => true,
            ],
            [
                'label' => 'Program Studi',
                'nilai' => '4',
                'suffix' => '',
                'keterangan' => 'Jenjang diploma hingga sarjana',
                'sumber' => 'prodi_aktif',
                'urutan' => 2,
                'is_aktif' => true,
            ],
            [
                'label' => 'Dosen Tetap & Praktisi',
                'nilai' => '85',
                'suffix' => '+',
                'keterangan' => 'Berpengalaman akademik dan industri',
                'sumber' => 'dosen_aktif',
                'urutan' => 3,
                'is_aktif' => true,
            ],
            [
                'label' => 'Akreditasi Institusi',
                'nilai' => 'Baik Sekali',
                'suffix' => '',
                'keterangan' => 'Terverifikasi oleh BAN-PT',
                'sumber' => 'akreditasi_institusi',
                'urutan' => 4,
                'is_aktif' => true,
            ],
        ];

        foreach ($statistik as $item) {
            CmsStatistik::updateOrCreate(['label' => $item['label']], $item);
        }

        $deskripsiProdi = [
            'TI' => 'Mempelajari rekayasa perangkat lunak, kecerdasan buatan, keamanan siber, dan pengembangan sistem berskala industri.',
            'SI' => 'Mengintegrasikan strategi bisnis, tata kelola data, serta arsitektur teknologi informasi untuk transformasi organisasi.',
            'MJ' => 'Membekali kompetensi kepemimpinan, manajemen strategis, pemasaran digital, dan kewirausahaan adaptif.',
            'AK' => 'Fokus pada praktik akuntansi keuangan, perpajakan modern, audit internal, dan pelaporan berbasis standar.',
        ];

        $urutanProdi = 1;
        foreach (Prodi::query()->orderBy('kode_prodi')->get() as $prodi) {
            CmsProdiTampil::updateOrCreate(
                ['prodi_id' => $prodi->id],
                [
                    'is_tampil' => true,
                    'is_unggulan' => in_array($prodi->kode_prodi, ['TI', 'SI'], true),
                    'deskripsi_singkat' => $deskripsiProdi[$prodi->kode_prodi] ?? 'Program studi terakreditasi dengan kurikulum relevan terhadap perkembangan ilmu dan kebutuhan dunia kerja.',
                    'urutan' => $urutanProdi++,
                ],
            );
        }

        $fasilitas = [
            [
                'nama' => 'Perpustakaan & Ruang Riset Digital',
                'kategori' => 'Akademik',
                'deskripsi' => 'Koleksi buku cetak dan referensi digital terintegrasi dengan katalog OPAC daring serta ruang diskusi hening.',
                'urutan' => 1,
                'is_aktif' => true,
            ],
            [
                'nama' => 'Laboratorium Komputer & Jaringan',
                'kategori' => 'Riset & Lab',
                'deskripsi' => 'Perangkat praktikum mutakhir untuk pemrograman, rekayasa perangkat lunak, simulasi jaringan, dan analisis data.',
                'urutan' => 2,
                'is_aktif' => true,
            ],
            [
                'nama' => 'Auditorium & Ruang Seminar',
                'kategori' => 'Kemahasiswaan',
                'deskripsi' => 'Sarana representatif untuk kuliah umum, konferensi ilmiah nasional, sidang terbuka, dan kegiatan mahasiswa.',
                'urutan' => 3,
                'is_aktif' => true,
            ],
            [
                'nama' => 'Pojok Karier & Inkubator Bisnis',
                'kategori' => 'Karier',
                'deskripsi' => 'Pusat pendampingan magang, bimbingan kesiapan kerja, sertifikasi kompetensi, dan inkubasi rintisan mahasiswa.',
                'urutan' => 4,
                'is_aktif' => true,
            ],
            [
                'nama' => 'Ruang Belajar Kolaboratif',
                'kategori' => 'Akademik',
                'deskripsi' => 'Area terbuka yang nyaman dengan akses internet cepat untuk diskusi proyek kelompok dan bimbingan akademik.',
                'urutan' => 5,
                'is_aktif' => true,
            ],
            [
                'nama' => 'Sarana Ibadah & Olahraga',
                'kategori' => 'Fasilitas Umum',
                'deskripsi' => 'Lingkungan kampus yang seimbang antara aktivitas intelektual, pembinaan karakter, serta kebugaran sivitas akademika.',
                'urutan' => 6,
                'is_aktif' => true,
            ],
        ];

        foreach ($fasilitas as $item) {
            CmsFasilitas::updateOrCreate(['nama' => $item['nama']], $item);
        }

        $penulis = User::whereHas('roles', fn ($query) => $query->where('name', 'super_admin'))->first();

        $artikel = [
            [
                'tipe' => 'berita',
                'judul' => 'Transformasi Layanan Akademik Terpadu untuk Pengalaman Belajar Modern',
                'slug' => 'transformasi-layanan-akademik-terpadu',
                'ringkasan' => 'Integrasi sistem akademik, keuangan, perpustakaan, dan penjaminan mutu dalam satu platform memudahkan mahasiswa dan dosen berfokus pada prestasi.',
                'isi' => "Kampus terus memperkuat ekosistem digital guna memastikan setiap proses akademik berjalan transparan, cepat, dan terdokumentasi dengan baik.\n\nMulai dari pendaftaran mahasiswa baru, pengisian kartu rencana studi, akses katalog perpustakaan OPAC, hingga pelaporan beban kerja dosen kini terhubung dalam satu sistem terpadu.\n\nLangkah ini menjadi bagian dari peta jalan mutu berkelanjutan untuk meningkatkan layanan bagi seluruh sivitas akademika serta menyiapkan lulusan yang adaptif terhadap standar industri modern.",
                'tanggal_publikasi' => now()->subDays(2)->toDateString(),
                'is_unggulan' => true,
                'status' => 'publish',
                'user_id' => $penulis?->id,
            ],
            [
                'tipe' => 'berita',
                'judul' => 'Kolaborasi Riset Terapan dan Program Magang Bersama Mitra Industri',
                'slug' => 'kolaborasi-riset-terapan-dan-magang-industri',
                'ringkasan' => 'Mahasiswa lintas program studi memperoleh kesempatan terlibat langsung dalam proyek nyata bersama mitra dunia usaha dan dunia industri.',
                'isi' => "Dalam upaya menjembatani teori di ruang kelas dengan dinamika lapangan, kampus memperluas jejaring kemitraan strategis dengan sejumlah perusahaan teknologi, lembaga keuangan, dan instansi daerah.\n\nMelalui skema magang terstruktur dan Merdeka Belajar Kampus Merdeka, mahasiswa dapat mengonversi pengalaman profesional menjadi satuan kredit semester sekaligus membangun portofolio sebelum lulus.",
                'tanggal_publikasi' => now()->subDays(7)->toDateString(),
                'is_unggulan' => false,
                'status' => 'publish',
                'user_id' => $penulis?->id,
            ],
            [
                'tipe' => 'berita',
                'judul' => 'Penguatan Budaya Mutu Internal Menuju Akreditasi Unggul',
                'slug' => 'penguatan-budaya-mutu-internal-akreditasi-unggul',
                'ringkasan' => 'Siklus audit mutu internal dan rapat tinjauan manajemen dilaksanakan berkala untuk menjaga standar pembelajaran di seluruh program studi.',
                'isi' => "Penjaminan mutu pendidikan merupakan fondasi utama kepercayaan masyarakat. Secara konsisten, unit penjaminan mutu melaksanakan penetapan, pelaksanaan, evaluasi, pengendalian, dan peningkatan standar akademik.\n\nSeluruh temuan audit ditindaklanjuti secara kolaboratif bersama pimpinan program studi, dosen, dan tenaga kependidikan demi terwujudnya keunggulan institusi yang berkelanjutan.",
                'tanggal_publikasi' => now()->subDays(12)->toDateString(),
                'is_unggulan' => false,
                'status' => 'publish',
                'user_id' => $penulis?->id,
            ],
            [
                'tipe' => 'agenda',
                'judul' => 'Open House & Sosialisasi Penerimaan Mahasiswa Baru',
                'slug' => 'open-house-sosialisasi-pmb',
                'ringkasan' => 'Sesi pengenalan kampus, program studi, beasiswa, dan simulasi pendaftaran PMB bagi calon mahasiswa serta orang tua.',
                'isi' => "Mengundang calon mahasiswa, guru bimbingan konseling, dan orang tua untuk mengenal lebih dekat lingkungan akademik, fasilitas laboratorium, serta prospek karier dari setiap program studi.\n\nPeserta juga berkesempatan berkonsultasi langsung mengenai jalur seleksi, jadwal gelombang pendaftaran, dan skema beasiswa prestasi.",
                'tanggal_publikasi' => now()->subDay()->toDateString(),
                'tanggal_acara' => now()->addDays(14)->toDateString(),
                'waktu_acara' => '09.00 – 12.30 WIB',
                'lokasi' => 'Auditorium Utama Kampus',
                'is_unggulan' => false,
                'status' => 'publish',
                'user_id' => $penulis?->id,
            ],
            [
                'tipe' => 'agenda',
                'judul' => 'Kuliah Umum: Etika Teknologi dan Kepemimpinan Masa Depan',
                'slug' => 'kuliah-umum-etika-teknologi-kepemimpinan',
                'ringkasan' => 'Diskusi interaktif bersama praktisi nasional mengenai pemanfaatan teknologi secara etis dalam dunia kerja dan masyarakat.',
                'isi' => "Kuliah umum terbuka ini menghadirkan narasumber dari kalangan akademisi dan praktisi industri untuk mengulas tantangan literasi digital, etika kecerdasan buatan, serta karakter kepemimpinan yang relevan bagi generasi muda.\n\nKegiatan terbuka untuk mahasiswa seluruh program studi dan tamu undangan.",
                'tanggal_publikasi' => now()->subDays(3)->toDateString(),
                'tanggal_acara' => now()->addDays(21)->toDateString(),
                'waktu_acara' => '13.30 – 15.30 WIB',
                'lokasi' => 'Ruang Seminar Gedung A',
                'is_unggulan' => false,
                'status' => 'publish',
                'user_id' => $penulis?->id,
            ],
            [
                'tipe' => 'agenda',
                'judul' => 'Workshop Penyusunan Portofolio Karier & Persiapan Wawancara',
                'slug' => 'workshop-portofolio-karier-persiapan-wawancara',
                'ringkasan' => 'Pelatihan intensif bersama Pojok Karier untuk mempersiapkan mahasiswa tingkat akhir memasuki dunia profesional.',
                'isi' => 'Pojok Karier menghadirkan sesi praktik langsung penyusunan CV profesional, presentasi portofolio proyek, dan simulasi wawancara kerja bersama praktisi sumber daya manusia.',
                'tanggal_publikasi' => now()->subDays(5)->toDateString(),
                'tanggal_acara' => now()->addDays(28)->toDateString(),
                'waktu_acara' => '08.30 – 12.00 WIB',
                'lokasi' => 'Pojok Karier & Inkubator Bisnis',
                'is_unggulan' => false,
                'status' => 'publish',
                'user_id' => $penulis?->id,
            ],
        ];

        foreach ($artikel as $item) {
            CmsArtikel::updateOrCreate(['slug' => $item['slug']], $item);
        }
    }
}
