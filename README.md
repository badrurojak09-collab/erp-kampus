# ERP Kampus

ERP kampus untuk perguruan tinggi di Indonesia: universitas, sekolah tinggi,
politeknik, dan akademi (fakultas opsional). Mencakup master data akademik,
SIAKAD, keuangan, SDM, PMB, penunjang, SPMI & AMI, PDDIKTI Feeder, dan website
kampus dinamis.

Repo: <https://github.com/badrurojak09-collab/erp-kampus>

## Ringkasan

- **Tampilan**: standar desain Stripe dirangkum di [`DESIGN.md`](DESIGN.md) dan
  dipetakan ke variabel tema proyek. Enam tema tetap tersedia lewat pengalihan
  tema berbasis variabel CSS: `hijau_hutan` (bawaan), `biru_navy`, `marun`,
  `ungu`, `cokelat`, dan `abu_netral`. Tanpa CDN dan memakai font sans-serif
  sistem. Dokumen cetak/PDF ikut standar: label QR eksemplar 22 mm pada kartu
  34 mm, dan template surat panjang membungkus URL verifikasi.
- **Stack sederhana**: Laravel + Blade + Tailwind CSS 4. Tanpa Livewire,
  Filament, atau SPA. Semua antarmuka dan pesan validasi berbahasa Indonesia,
  zona waktu `Asia/Jakarta`, locale `id`.
- **Siap shared hosting cPanel**: tanpa Redis, Horizon, Octane, websocket,
  Docker, atau worker permanen. Session, cache, dan queue memakai database.
  Penjadwalan dan antrean memakai cron `schedule:run` dan
  `queue:work --stop-when-empty`.
- **Aset Vite sudah di-build dan di-commit** di `public/build`, jadi server
  tidak perlu Node.js. Setelah mengubah tampilan, jalankan `npm run build` di
  komputer/cloud lalu commit folder `public/build`.

Dokumentasi lain:

- [DESIGN.md](DESIGN.md) — referensi desain Stripe dan catatan pemetaan token tema.
- [docs/PANDUAN-PENGGUNA.md](docs/PANDUAN-PENGGUNA.md) — panduan singkat per peran.
- [docs/DEPLOY-SHARED-HOSTING.md](docs/DEPLOY-SHARED-HOSTING.md) — panduan deploy cPanel.

## Modul

Menu di sidebar muncul sesuai hak akses pengguna.

### Dasbor

- Ringkasan sesuai peran: mahasiswa (jadwal hari ini, status KRS, tagihan belum
  lunas, pengumuman), dosen (kelas diampu, jadwal, honor), admin keuangan
  (tunggakan, pembayaran terbaru), admin SDM (presensi hari ini, cuti menunggu),
  admin PMB (pendaftar per gelombang), serta ringkasan akademik, penunjang
  (perpustakaan), SPMI, dan mutu.
- Urutan widget utama: **Ringkasan Perpustakaan** tampil sebelum **Ringkasan
  SPMI & AMI**.

### Master Data

- Fakultas (menu disembunyikan otomatis bila belum ada data fakultas),
  Program Studi, Tahun Akademik, Mahasiswa, Dosen, Mata Kuliah.
- Profil Program Studi menyimpan nama, gelar, dan NIDN ketua program studi
  untuk tanda tangan Lembar BKD.
- Ekspor CSV/XLSX daftar mahasiswa.
- **Impor Data** CSV untuk mahasiswa, dosen, dan mata kuliah (unduh templat,
  validasi per baris, laporan baris gagal).

### SIAKAD

- Kurikulum per prodi dengan prasyarat dan bobot SKS.
- Kelas kuliah per tahun akademik (dosen, ruang, jadwal, kapasitas, validasi
  bentrok). Persetujuan KRS mengunci baris kelas agar kapasitas tidak
  terlampaui.
- **Kalender proses akademik** per tahun akademik (di menu Tahun Akademik):
  masa buka/tutup KRS, masa input nilai, dan tanggal pengesahan nilai (kunci
  otomatis). Tanggal ini tampil di Kalender Akademik. KRS ditolak di luar masa
  KRS dan nilai ditolak di luar masa input nilai; admin akademik/super admin
  dapat override dengan alasan yang dicatat di `override_proses_akademik`.
- KRS mahasiswa dengan batas SKS berdasarkan IPK, prasyarat, kelas penuh,
  bentrok jadwal; status draf, diajukan, disetujui, ditolak. Mahasiswa berstatus
  cuti/lulus/DO ditolak saat mengisi KRS.
- Persetujuan KRS oleh dosen wali dan pemantauan KRS oleh admin/operator prodi;
  admin akademik dapat membuka paksa masa KRS per mahasiswa dengan alasan.
- **Cuti akademik** (`cuti_akademik`): pengajuan oleh mahasiswa atau admin
  akademik, verifikasi/persetujuan, penolakan, pembatalan, dan aktif kembali.
  Status mahasiswa aktif <-> cuti mengikuti, cuti ganda pada periode/semester
  yang sama ditolak, dan lampiran/nomor SK ikut tersimpan.
- **Riwayat status mahasiswa** (`riwayat_status_mahasiswa`): setiap perubahan
  status mahasiswa tercatat otomatis. Menu Riwayat Status tersedia untuk admin
  akademik dan operator prodi; detail mahasiswa menampilkan riwayat dan cuti.
- **Mahasiswa pindahan** (`mahasiswa_pindahan`): pengajuan, verifikasi,
  persetujuan dengan SK dan bukti PDF, atau penolakan. Pengajuan berstatus
  ditolak dapat diedit dan diajukan ulang; pengajuan yang sudah disetujui
  terkunci. Berkas transkrip, surat pindah, dan akreditasi disimpan di
  `public/uploads/pindahan`.
- **Konversi mata kuliah pindahan** (`pindahan_konversi`): pemetaan mata kuliah
  asal ke mata kuliah prodi tujuan, persetujuan/penolakan per baris beserta
  catatan, total SKS diakui (`total_sks_diakui`), cetak/PDF, dan ekspor
  XLSX/CSV.
- **Laporan pindahan**: rekap pengajuan dan SKS diakui dengan filter tahun
  akademik, prodi, status, dan tanggal SK; cetak/PDF, XLSX, CSV. Operator prodi
  dibatasi ke prodinya.
- Absensi pertemuan dan nilai per komponen (tugas, UTS, UAS, praktik), nilai
  akhir/huruf mutu, IPS/IPK otomatis.
- **Kunci dan revisi nilai**: status nilai kelas draft -> diajukan dosen
  (setelah semua nilai terisi) -> disahkan/dikunci admin akademik atau operator
  prodi. Nilai terkunci tidak bisa diubah dosen; perubahan lewat permintaan
  revisi nilai (nilai lama vs baru, alasan) yang disetujui admin akademik dan
  tercatat di `revisi_nilai`. Nilai lama yang sudah ada setelah migrasi dianggap
  sudah final (disahkan).
- **Rekap presensi**: hadir/izin/sakit/alfa, total pertemuan, persentase, dan
  status aman/peringatan/tidak memenuhi terhadap ambang kehadiran minimal
  (default 75%, dapat diubah di Pengaturan Sistem atau Pengaturan Nilai).
  Tersedia per kelas (dosen, admin, operator prodi) dengan ekspor CSV/XLSX dan
  per mahasiswa di detail mahasiswa; flag syarat ujian disimpan di
  `krs_item.memenuhi_kehadiran` tanpa memblokir ujian.
- KHS, transkrip, dan cetak/PDF memakai Dompdf dan templat dokumen aktif; hanya
  menghitung nilai yang sudah disahkan (nilai belum disahkan ditandai
  "Belum disahkan" dan tidak masuk IPS/IPK). Pengaturan batas nilai dan syarat
  kehadiran tersedia.

### Skripsi, Yudisium, dan Wisuda

- **Skripsi/Tugas Akhir**: pengajuan judul oleh mahasiswa, persetujuan atau
  penolakan judul, bimbingan dengan tinjauan dosen, daftar persyaratan sidang,
  jadwal sidang, input nilai, unggah revisi final, serta berita acara cetak/PDF
  dengan QR verifikasi publik.
- **Yudisium**: pengajuan yudisium mahasiswa, validasi massal, keputusan
  lulus/tidak, surat keterangan, berita acara, dan transkrip cetak/PDF dengan QR
  verifikasi publik.
- **Wisuda**: pengelolaan periode wisuda, pendaftaran peserta oleh mahasiswa,
  pembatalan, dan pembaruan data peserta.
- **Laporan Skripsi & Yudisium**: laporan skripsi, sidang, yudisium, dan wisuda
  (cetak/PDF dan XLSX).

### MBKM, RPL, dan Blok Akademik

- **MBKM**: program dan pendaftaran mahasiswa, penerimaan/penolakan, aktivitas
  dengan catatan dosen, konversi mata kuliah beserta nilai dan pengesahan,
  transkrip MBKM, surat keterangan cetak/PDF dengan QR verifikasi publik, dan
  laporan XLSX.
- **RPL**: pengajuan rekognisi pembelajaran lampau beserta bukti, penetapan
  asesor, penilaian mata kuliah, persetujuan/penolakan, berita acara cetak/PDF
  dengan verifikasi publik, dan laporan XLSX.
- **Blok akademik**: pengelolaan blok per mahasiswa dan tahun akademik, dengan
  mode blok di Pengaturan Sistem (tidak aktif, per mata kuliah, atau blok
  penuh) yang memengaruhi jadwal KRS.

### Keuangan

- Jenis tagihan, tarif per prodi/angkatan, tarif khusus, dan beasiswa/keringanan.
- Generate tagihan massal, rincian tagihan, potongan, denda otomatis, status
  belum bayar/sebagian/lunas.
- Pencatatan dan verifikasi pembayaran (transfer, tunai, virtual account,
  e-wallet), cicilan, kuitansi bernomor urut dengan cetak/PDF.
- **QRIS statis**: kampus mengunggah gambar QRIS sendiri (tanpa payment gateway)
  lewat menu **Pengaturan QRIS** (admin keuangan) atau **Pengaturan Sistem**
  (super admin), lengkap dengan nama merchant, NMID, catatan, dan batas waktu
  bayar. Mahasiswa memulai pembayaran dari Tagihan Saya dengan nominal unik tiga
  digit, membayar lewat QRIS, lalu mengunggah bukti; admin keuangan memverifikasi
  lewat menu **Verifikasi QRIS**.
- **Akuntansi**: bagan akun, jurnal umum, neraca saldo, dan rekap penerimaan
  dengan cetak/PDF, CSV, dan XLSX.
- Tunggakan per mahasiswa/prodi, blokir KRS, dan override dengan alasan.
- Laporan penerimaan, pembayaran, tunggakan: filter periode/prodi/jenis,
  cetak/PDF, CSV, dan XLSX.
- Mahasiswa dapat melihat **Tagihan Saya** dan **Kuitansi Saya**.
- **Templat dokumen PDF**: super admin memilih templat surat serta templat
  kuitansi/invoice, warna aksen, teks footer, dan tampilan logo di **Pengaturan
  Sistem**. Semua surat, laporan, kuitansi, dan invoice mengikuti templat aktif.

### SDM

- Unit kerja, jabatan, data pegawai (dosen dan tenaga kependidikan), riwayat
  jabatan dan pendidikan.
- Presensi harian dan rekap bulanan; cuti dengan jenis, saldo, pengajuan,
  persetujuan/penolakan, dan rekomendasi.
- Honor mengajar per semester/bulan, rekap per prodi, tarif honor dan riwayatnya,
  cetak/PDF, CSV/XLSX. Modul ini hanya rekap honor, bukan slip gaji lengkap.
- **Laporan pengajaran** per semester (pengajaran, bimbingan, penguji, tugas
  tambahan) untuk admin akademik, admin SDM, dan operator prodi, serta
  **Laporan Pengajaran Saya** untuk dosen; ekspor PDF/XLSX/CSV.
- **BKD (Beban Kerja Dosen) dan LKD (Lembar Kinerja Dosen)**: BKD adalah
  rencana, LKD adalah realisasi kinerja dosen per tahun akademik. **Lembar BKD
  dan LKD** (rute `/bkd/lembar`, cetak, PDF) memuat identitas dosen, rencana BKD
  (pengajaran, bimbingan, penguji, tugas tambahan, kegiatan BKD), lalu realisasi
  LKD per jenis kegiatan (pendidikan, penelitian, pengabdian, penunjang) beserta
  SKS, status verifikasi (Belum diverifikasi / Memenuhi / Tidak Memenuhi),
  catatan asesor, dan tanggal verifikasi.
- **Kegiatan LKD** (`/bkd/lkd`): dosen mengisi realisasi untuk dirinya sendiri;
  super admin, admin SDM, admin akademik, dan operator prodi (dibatasi ke
  prodinya) dapat mengelola untuk semua dosen. Filter tahun akademik, dosen,
  jenis, dan status. Dosen dapat mengubah/menghapus selama status masih **Belum
  diverifikasi**; setelah diverifikasi kegiatan terkunci. Admin SDM/akademik
  membuka kembali lewat aksi **Buka Verifikasi** yang mengembalikan status ke
  belum dan tercatat di audit log.
- **Verifikasi LKD** (`/bkd/lkd/verifikasi`): khusus super admin dan admin SDM
  sebagai asesor. Asesor memberi status **Memenuhi** atau **Tidak Memenuhi**,
  catatan asesor, tanggal verifikasi, dan nama verifikator; tersedia verifikasi
  satu per satu dan massal. Semua verifikasi dan buka verifikasi tercatat di
  audit log.
- **Hitungan pemenuhan 16 SKS**: SKS memenuhi adalah total SKS LKD berstatus
  memenuhi; SKS terpenuhi dibatasi maksimal 16 SKS; selisih di atas 16 SKS
  dihitung kinerja lebih (contoh tampilan "16,00 SKS (kinerja lebih 2,50 SKS)").
  Lembar, rekap, dan dashboard/summary menampilkan SKS memenuhi, SKS terpenuhi,
  kinerja lebih, serta jumlah belum diverifikasi.
- **Rekap BKD** per prodi/tahun akademik untuk super admin, admin akademik,
  admin SDM, dan operator prodi (operator dibatasi ke prodinya) dengan kolom LKD
  (SKS memenuhi, SKS terpenuhi maks 16, kinerja lebih, jumlah belum
  diverifikasi) dan ekspor PDF/XLSX/CSV. Bobot SKS (pembimbing utama, pembimbing
  pendamping, penguji, tugas tambahan) diatur di Pengaturan Sistem; nama dan
  gelar ketua prodi diambil dari profil prodi.

### PMB

- Halaman publik `/pmb` untuk pendaftaran dan `/pmb/status` untuk cek status
  serta konfirmasi daftar ulang (tanpa login).
- Gelombang pendaftaran, jalur masuk, data pendaftar, verifikasi, skor seleksi,
  peringkat per prodi, penetapan lulus/cadangan/tidak lulus.
- Daftar ulang otomatis membuat NIM, akun mahasiswa, dan data mahasiswa.
- Pengaturan PMB: bobot skor, mode kuota (standar atau manual), persentase
  cadangan, override daya tampung/kuota per prodi, periode dan biaya daftar
  ulang.

### Penunjang

- **Perpustakaan**: katalog buku dan kategori, eksemplar dengan kode inventaris
  dan **label QR** (cetak PDF A4; QR 22 mm pada kartu 34 mm), impor/ekspor data
  buku (XLSX/CSV), anggota dan sinkron mahasiswa aktif, kartu anggota PDF,
  peminjaman/pengembalian/perpanjangan dengan stok terkunci, reservasi FIFO
  dengan kedaluwarsa, denda (bayar/bebaskan) dan blokir otomatis, notifikasi
  internal, pengaturan (denda, batas pinjam, lama pinjam, denda maksimal, ambang
  blokir), laporan (koleksi, buku terpopuler, pinjaman aktif, keterlambatan,
  sirkulasi bulanan, rekap denda; XLSX/CSV), katalog OPAC publik `/opac`, serta
  pinjaman saya, kartu saya, reservasi saya, dan notifikasi untuk dosen dan
  mahasiswa.
- **Inventaris aset**: CRUD aset, mutasi lokasi/penanggung jawab, riwayat, dan
  laporan jumlah/nilai aset per kategori.
- **Surat menyurat**: surat masuk/keluar, nomor otomatis, scan opsional,
  template surat keterangan aktif kuliah dan lulus, pengajuan surat oleh
  mahasiswa, verifikasi surat publik lewat QR/token, cetak/PDF, dan sinkron
  Google Drive.
- **Pengumuman**: target semua pengguna/peran/prodi, periode tayang, tampil di
  dasbor dan halaman pengumuman.

### SPMI & AMI

- **Dasbor SPMI**, **Standar Mutu** (8 SNP + indikator), **Dokumen Mutu**
  (unggah lokal atau Google Drive), **Siklus PPEPP** dan cetak PDF, **AMI**
  (periode & lingkup, auditor, jadwal audit, instrumen, temuan, tindakan
  koreksi, verifikasi), **Laporan AMI**, **RTM** (jadwal, notulen, tindak
  lanjut, PDF/CSV), **Akreditasi** (prodi dan institusi, riwayat, berkas SK,
  peringatan masa berlaku berjenjang, borang/LED dan butir penilaian
  pemenuhan).
- **Laporan Mutu**: capaian, temuan, dan akreditasi dalam PDF, CSV, dan XLSX.
- **Master Data Mutu**: acuan yang dapat diedit (kelompok standar, peringkat
  dan lembaga akreditasi, jenis/status dokumen, kategori/status temuan,
  jawaban checklist beserta nilai, jenis borang/LED, status akreditasi, status
  alur lain) dengan urutan, aktif/nonaktif, catatan, dan dasar hukum.
- **Templat Mutu**: 6 templat bawaan (8 SNP Dikti, checklist AMI generik,
  kerangka borang IAPS 5.1 dan IAPT 4.1, peringkat akreditasi, lembaga
  BAN-PT/LAM), simpan templat dari data sendiri, dan muat templat tanpa
  menimpa data yang sudah ada.
- **Checklist AMI**: builder butir pertanyaan per standar/indikator dengan
  jenis jawaban (pilihan dari master, skala, angka, teks), bobot, wajib bukti,
  salin antar periode, dan ambil dari templat.
- **Impor & Ekspor Mutu**: templat, ekspor, dan impor XLSX/CSV/JSON untuk
  standar+indikator, checklist, borang, dan master acuan dengan laporan per
  baris.
- **Ekspor Ringkas SPMI** (CSV/JSON) untuk pelaporan internal dan persiapan
  sinkronisasi. Ini **belum** API resmi PDDIKTI.
- **Informasi Mutu** untuk dosen dan mahasiswa (ringkasan standar, dokumen,
  akreditasi). Halaman admin SPMI ditolak (403) untuk keduanya.
- Rujukan aturan (`dasar_hukum`) tersedia di standar, indikator, dokumen,
  instrumen AMI, borang, akreditasi, checklist, dan master data, serta tampil
  di daftar/detail dan PDF laporan.
- Tabel halaman SPMI, AMI, dan RTM tampil sebagai kartu di layar HP
  (`.tabel-kartu` + `data-label`) tanpa mengubah kolom.

### PDDIKTI Feeder

- Halaman **Sinkron PDDIKTI** (`/sinkron-pddikti`) khusus `super_admin`:
  pilih modul (prodi, mahasiswa, dosen, mata kuliah, kelas, KRS, nilai,
  lulusan), satu tombol **Sinkron Sekarang**, tombol **Lanjutkan Sinkron**
  untuk sisa data (chunk default 25 item per modul), riwayat dan log per
  modul, serta **Mapping ID Feeder** manual. Tersedia **Pemeriksaan Data**
  (preflight) beserta ekspor temuan XLSX sebelum sinkron.
- URL endpoint, kode PT, username, dan password Feeder diisi di **Pengaturan
  Sistem** (password disimpan terenkripsi). Tersedia tombol **Tes Koneksi
  Feeder** dan opsi aktif/nonaktif.
- **Laporan PDDikti** untuk `admin_pmb`: unduh CSV data mahasiswa, dosen, dan
  prodi sebagai cadangan sebelum sinkron Feeder berjalan.

### Website

- Landing page dinamis di `/`: identitas, hero, sambutan, visi/misi, sejarah,
  keunggulan, program studi, statistik, fasilitas, dan pengumuman terbaru.
- Halaman publik `/berita` dan `/berita/{slug}` untuk berita dan agenda.
- Menu **Konten Website** (super admin): pengaturan hero, sambutan, footer,
  statistik, tampilan prodi, fasilitas, artikel/berita, serta pratinjau landing
  page tanpa mengubah kode.

### Akun & Pengaturan Sistem

- **Ubah Kata Sandi** untuk semua pengguna.
- **Pengaturan Sistem** (super admin): nama institusi, jenis perguruan tinggi
  (universitas/sekolah tinggi/politeknik/akademi), alamat, telepon, email,
  logo, tema warna aksen (6 tema), tahun akademik aktif, format NIM, jadwal
  proses akademik (pertemuan per semester, batas cuti melahirkan, kehadiran
  minimal), denda dan pengaturan perpustakaan, bobot SKS BKD, mode blok
  akademik, templat dokumen PDF (surat, kuitansi/invoice, aksen warna, footer,
  logo), QRIS statis, kredensial Google Drive (service account JSON + shared
  drive ID), serta kredensial PDDIKTI Feeder.
- **Audit Log** (super admin dan admin akademik): daftar jejak audit perubahan
  data penting (nilai, cuti, pengajuan pindahan, dan lainnya) dengan ekspor
  XLSX.
- **Backup Database** (super admin): buat arsip `.sql.gz`, daftar arsip,
  unduh; didukung perintah `php artisan backup:database` untuk cron.

## Teknologi

- Laravel 13 (`laravel/framework` ^13.17; terpasang 13.48.0), PHP 8.3 atau
  lebih baru (diuji di PHP 8.4).
- Blade + Tailwind CSS 4 + Vite 8.
- MySQL 8 atau MariaDB 10.6+ untuk produksi; SQLite in-memory untuk pengujian.
- `spatie/laravel-permission` untuk peran dan hak akses.
- `dompdf/dompdf` ^3.1 (terpasang 3.1.6) untuk PDF surat, kuitansi, invoice,
  KHS, transkrip, laporan keuangan, honor, BKD, laporan pengajar, pindahan,
  skripsi/yudisium, RTM, AMI, SPMI, dan label QR eksemplar. Font dan aset lokal
  Dompdf, tanpa CDN.
- `bacon/bacon-qr-code` ^3.1 (terpasang 3.1.1) untuk QR verifikasi surat dan
  dokumen, label QR eksemplar, kartu anggota, serta lembar BKD.
- `openspout/openspout` ^4.33 (terpasang 4.33.0) untuk ekspor/impor XLSX (SPMI
  & AMI, daftar mahasiswa, laporan keuangan, honor, rekap presensi, BKD,
  laporan pengajar, pindahan, perpustakaan, audit log).
- Google Drive lewat service account (JSON) dan REST API Google, tanpa SDK
  berat; kunci disimpan terenkripsi di database.
- Tanpa CDN, tanpa pustaka frontend tambahan; font memakai sans-serif sistem.

## Peran pengguna

| Peran | Fokus akses |
| --- | --- |
| `super_admin` | Semua modul, Pengaturan Sistem, Website/CMS, PDDIKTI Feeder, Backup Database, Audit Log, pengelolaan SPMI & AMI |
| `admin_akademik` | Master data penuh, impor data, SIAKAD penuh (kalender proses, cuti akademik, riwayat status, pengesahan & revisi nilai, rekap presensi, mahasiswa pindahan & konversi, laporan pindahan, skripsi/yudisium/wisuda, MBKM/RPL/blok akademik), laporan pengajaran, BKD, perpustakaan, Audit Log; SPMI/akreditasi baca saja |
| `operator_prodi` | Lihat master data; data akademik, keuangan, SDM, honor, presensi, pindahan, BKD, dan laporan pengajaran sebatas prodinya |
| `dosen` | Kelas diampu, absensi, nilai (ajukan & revisi), rekap presensi kelas, persetujuan KRS, bimbingan skripsi, laporan pengajaran saya, BKD, MBKM/RPL/blok, presensi/cuti/honor sendiri, perpustakaan, Informasi Mutu |
| `mahasiswa` | KRS, KHS, transkrip, cuti akademik, tagihan/kuitansi sendiri (termasuk QRIS), surat keterangan, perpustakaan (katalog, pinjaman, reservasi, kartu, notifikasi), MBKM/RPL/blok, skripsi, yudisium, wisuda, Informasi Mutu |
| `admin_keuangan` | Modul keuangan penuh (termasuk QRIS statis dan akuntansi) |
| `admin_sdm` | Modul SDM penuh, laporan pengajaran, dan BKD |
| `pustakawan` | Modul perpustakaan penuh |
| `admin_umum` | Inventaris aset, surat menyurat, pengumuman |
| `admin_pmb` | Modul PMB, akreditasi, laporan PDDikti CSV |
| `admin_spmi` | Modul SPMI, AMI, RTM, akreditasi, dan semua fitur mutu fleksibel |

Semua peran internal dapat melihat halaman SPMI, AMI, RTM, dan Akreditasi (baca
saja) serta halaman Informasi Mutu. Pengelolaan penuh SPMI & AMI hanya
`super_admin` dan `admin_spmi`. Pengelolaan PMB dan laporan PDDikti hanya
`super_admin` dan `admin_pmb`. Pengelolaan perpustakaan hanya `super_admin`,
`admin_akademik`, dan `pustakawan`. Halaman publik `/`, `/pmb`, `/pmb/status`,
`/login`, `/opac`, `/berita`, verifikasi surat, serta verifikasi MBKM, RPL,
skripsi, dan yudisium dapat diakses tanpa login.

### Akun demo

Kata sandi semua akun: `Kampus123!` (ganti setelah instalasi).

| Peran | Email |
| --- | --- |
| Super Admin | `superadmin@kampus.test` |
| Admin Akademik | `admin.akademik@kampus.test` |
| Admin Keuangan | `keuangan@kampus.test` |
| Admin SDM | `sdm@kampus.test` |
| Pustakawan | `pustakawan@kampus.test` |
| Admin Umum | `umum@kampus.test` |
| Admin PMB | `pmb@kampus.test` |
| Admin SPMI & AMI | `spmi@kampus.test` |
| Operator Prodi | `operator.prodi@kampus.test` |
| Dosen | `dosen@kampus.test` |
| Mahasiswa | `mahasiswa@kampus.test` |

Akun dosen terhubung ke data dosen NIDN `0512038501` dan pegawai dengan NIP
yang sama. Akun mahasiswa terhubung ke data mahasiswa NIM `2023TI001`. Akun
operator prodi terhubung ke Program Studi Teknik Informatika (kode `TI`).

## Instalasi lokal

Prasyarat: PHP 8.3+, Composer, MySQL 8/MariaDB (atau SQLite untuk uji cepat),
Node.js 20+ (hanya untuk build aset).

```bash
composer install
npm ci
npm run build          # atau npm run dev saat mengembangkan tampilan

cp .env.example .env
php artisan key:generate
```

Sesuaikan `.env` lokal:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=erp_kampus
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
```

Buat database `erp_kampus`, lalu:

```bash
php artisan migrate:fresh --seed
php artisan serve
```

Buka `http://localhost:8000`.

## Deploy ke shared hosting cPanel

Ringkasan langkah (detail lengkap ada di
[docs/DEPLOY-SHARED-HOSTING.md](docs/DEPLOY-SHARED-HOSTING.md)):

1. Di komputer/cloud: `composer install --no-dev --optimize-autoloader` lalu
   `npm ci && RAYON_NUM_THREADS=1 npm run build`. Folder `public/build` wajib
   ikut diunggah; server tidak perlu Node.js.
2. Unggah dan ekstrak proyek di luar `public_html` (misalnya
   `/home/namaUser/erp-kampus`). Jangan sertakan `.git`, `node_modules`, dan
   `.env` lokal.
3. Buat database MySQL di cPanel, salin `.env.example` menjadi `.env`, isi
   kredensial database, lalu:
   ```bash
   php artisan key:generate --force
   php artisan migrate --seed --force
   ```
   Jangan pakai `migrate:fresh` di server produksi. Bila hanya butuh akun
   dasar: `php artisan db:seed --class=PeranDanPenggunaSeeder --force`.
4. Arahkan document root ke folder `public` (disarankan symlink
   `public_html -> erp-kampus/public`). Bila tidak bisa, salin **isi** `public`
   (`.htaccess`, `index.php`, `favicon.ico`, `robots.txt`, `build/`, `uploads/`)
   ke `public_html` dan sesuaikan path `vendor/autoload.php` serta
   `bootstrap/app.php` di `index.php`. Setiap kali aset berubah, salin ulang
   `public/build` ke `public_html/build`.
5. Pastikan `storage`, `bootstrap/cache`, `public/uploads`, dan folder backup
   dapat ditulis (775).
6. Tambahkan cron di cPanel:
   ```bash
   * * * * * cd /home/namaUser/erp-kampus && php artisan schedule:run >> /dev/null 2>&1
   * * * * * cd /home/namaUser/erp-kampus && php artisan queue:work --stop-when-empty --tries=3 --max-time=50 >> storage/logs/queue.log 2>&1
   0 2 * * * cd /home/namaUser/erp-kampus && php artisan backup:database >> storage/logs/backup.log 2>&1
   ```
7. Setelah memperbarui kode atau `.env`:
   ```bash
   git pull origin main
   php artisan migrate --force
   php artisan optimize:clear
   php artisan optimize
   ```

Catatan hosting:

- **PHP CGI**: bila muncul error saat menjalankan artisan di cPanel (misalnya
  argumen/opsi tidak terbaca), jalankan dengan
  `php -d register_argc_argv=1 artisan <perintah>`.
- **`git pull` dan `composer.lock`**: bila `composer.lock` bentrok saat pull di
  server (misalnya server pernah commit/reset lock berbeda), pulihkan dulu lock
  ke versi remote sebelum pull:
  ```bash
  git checkout -- composer.lock
  git pull
  composer install --no-dev --optimize-autoloader
  ```
  Jangan commit perubahan `composer.lock` yang dibuat di server.
- **Aset dan autoload**: setelah `git pull origin main`, jalankan
  `php artisan migrate --force`, `php artisan optimize:clear`, lalu
  `php artisan optimize`. Bila ada perubahan tampilan, build ulang dengan
  `RAYON_NUM_THREADS=1 npm run build` di komputer/cloud lalu unggah/salin
  `public/build`. `composer dump-autoload` belum perlu selama belum ada file
  kelas yang pindah folder.
- **Cron dan antrean**: tidak ada worker permanen; `queue:work` berhenti sendiri
  setelah antrean kosong.

## Pengujian dan seeder

```bash
php artisan test
php artisan test --compact
vendor/bin/pint           # format kode PHP
```

Pengujian memakai SQLite in-memory (lihat `phpunit.xml`) dan tidak memerlukan
database terpisah. Migrasi tetap kompatibel dengan MySQL 8. Total 48 seeder
di `database/seeders` dijalankan berurutan lewat `DatabaseSeeder`.

Seeder dapat dijalankan terpisah, misalnya:

```bash
php artisan db:seed --class=PeranDanPenggunaSeeder
php artisan db:seed --class=SpmiSeeder
php artisan db:seed --class=SpmiFleksibelSeeder
php artisan db:seed --class=SiakadTahap1Seeder
php artisan db:seed --class=MahasiswaPindahanSeeder
php artisan db:seed --class=SkripsiYudisiumSeeder
php artisan db:seed --class=MbkmRplBlokSeeder
php artisan db:seed --class=CmsLandingSeeder
php artisan migrate:fresh --seed          # reset total, khusus lokal/uji
```

Jangan menjalankan `db:seed` berulang di data produksi tanpa memeriksa seeder
karena beberapa seeder membuat data contoh.

## Struktur folder penting

| Lokasi | Isi |
| --- | --- |
| `routes/web.php` | Rute inti: beranda, login, master data, pengaturan, feeder, website, backup |
| `routes/siakad.php`, `keuangan.php`, `sdm.php`, `penunjang.php`, `pmb.php`, `spmi.php`, `skripsi.php`, `mbkm.php`, `cms.php` | Rute per modul |
| `app/Http/Controllers` | Controller halaman, CRUD, ekspor/impor, cetak/PDF |
| `app/Services` | Logika bisnis: penilaian, keuangan, QRIS, akuntansi, PMB, Feeder, Google Drive, PDF, QR, perpustakaan (sirkulasi & laporan), BKD, laporan pengajar, pindahan & konversi, skripsi/yudisium/wisuda, MBKM/RPL, audit log |
| `app/Models` | Model Eloquent, relasi, soft delete |
| `app/Support/MenuNavigasi.php` | Susunan menu sidebar per peran |
| `database/migrations` | Skema tabel dan foreign key |
| `database/seeders` | Data contoh Indonesia (48 seeder) |
| `resources/views` | Tampilan Blade per modul (termasuk `perpustakaan`, `bkd`, `laporan-pengajar`, `siakad/pindahan`, `skripsi`, `yudisium`, `wisuda`, `mbkm`, `rpl`, `blok-akademik`, `audit-log`, `cms`) |
| `resources/css/app.css`, `resources/js/app.js` | Gaya dan interaksi ringan (token tema, `.poles-*`, `.tabel-kartu`, menu, tabel gulir) |
| `public/build` | Hasil build Vite yang di-commit |
| `config/feeder.php`, `google_drive.php`, `tema.php`, `sistem.php`, `dokumen.php`, `perpustakaan.php`, `siakad.php`, `keuangan.php`, `sdm.php`, `pmb.php`, `backup.php` | Konfigurasi integrasi, modul, dan tampilan |
| `DESIGN.md` | Referensi desain Stripe dan catatan pemetaan token tema |
| `docs/DEPLOY-SHARED-HOSTING.md` | Panduan deploy cPanel |
| `docs/PANDUAN-PENGGUNA.md` | Panduan singkat pemakaian per peran |

## Upload berkas dan backup

- Disk `unggahan` (`config/filesystems.php`) menyimpan berkas langsung ke
  `public/uploads`, tanpa perlu `php artisan storage:link`. Subfolder:
  `pmb/{tahun}` (lampiran PMB), `surat` (scan surat), `sistem` (logo),
  `konten` (foto website), `cuti-akademik` (lampiran cuti mahasiswa),
  `qris` (gambar QRIS) dan `qris/bukti` (bukti bayar QRIS), `pindahan` (berkas
  mahasiswa pindahan), `mbkm`, `rpl`, `skripsi` (termasuk `revisi-final` dan
  `syarat`), serta `yudisium`. Pastikan `public/uploads` dapat ditulis.
- Dokumen SPMI dan scan surat dapat disimpan ke lokal atau Google Drive
  (service account JSON + ID shared drive di Pengaturan Sistem). Bila Google
  Drive belum dikonfigurasi atau gagal, berkas tetap memakai penyimpanan lokal.
- Backup database: `php artisan backup:database` membuat `.sql.gz` di
  `BACKUP_PATH` (default `storage/backups`); retensi diatur
  `BACKUP_RETENSI_HARI` (default 30 hari, `0` = simpan semua).

## Status saat ini

- **Modul selesai sampai batch 19B**: SPMI & AMI lengkap (batch 8), SIAKAD
  tahap 1 (batch 10), skripsi/yudisium/wisuda dan laporan akademik (batch 11),
  kuota KRS/preflight Feeder/audit log (batch 12), MBKM/RPL/blok akademik
  (batch 13), templat dokumen cetak dan PDF (batch 14), QRIS statis dan jurnal
  akuntansi (batch 15), website/CMS dan berita, perpustakaan lengkap   (batch 17A-17C), laporan pengajaran dan BKD (batch 18), mahasiswa pindahan dan
  konversi (batch 19A-19B), dan LKD beserta verifikasi asesor (batch 21). Poles tampilan jilid 2 (standar Stripe, tabel SPMI
  jadi kartu di HP, urutan widget dasbor, dan PDF) menyusul di branch `poles2`.
- **LKD (Lembar Kinerja Dosen) tersedia sejak batch 21.** Menu **Lembar BKD**
  berganti label menjadi **Lembar BKD dan LKD** (rute tetap `bkd.lembar`).
  LKD mencakup realisasi per tahun akademik dengan verifikasi asesor (super
  admin dan admin SDM) serta batas pemenuhan 16 SKS.
- **E-learning/LMS belum ada di kode saat ini dan ditunda.** Belum ada modul
  kelas daring, materi, tugas, kuis, atau forum. LMS hanya disebut sebagai contoh
  isi standar mutu, bukan fitur aplikasi.
- **PDDIKTI Feeder 3.x belum diuji dengan akun Feeder asli.** Format endpoint
  (`ws/live2.php`, JSON POST, `act=GetToken` dan method per data) serta nama
  method di `config/feeder.php` masih asumsi. Saat mencoba di kampus, cek dulu
  dengan tombol **Tes Koneksi Feeder**, lalu sesuaikan nama method di
  `config/feeder.php` bila berbeda. Laporan CSV PDDikti di menu PMB tetap
  tersedia sebagai cadangan.
- **Uji migrasi di server MySQL sudah dijalankan** (termasuk perbaikan migrasi
  batch 8 agar aman diulang). Pengujian otomatis di repo memakai SQLite
  in-memory.
- **Poles tampilan jilid 2 sudah dilakukan**: standar desain Stripe di
  `DESIGN.md` (display weight 300, tracking negatif, body 15px, angka `tnum`,
  tombol pill, kartu hairline), 6 tema tetap berjalan dengan default
  `hijau_hutan`, tabel SPMI/AMI/RTM menjadi kartu di HP, widget Ringkasan
  Perpustakaan tampil sebelum Ringkasan SPMI & AMI, label QR eksemplar 22 mm
  pada kartu 34 mm, dan template surat membungkus URL panjang.
- Belum termasuk: manajemen pengguna dan reset kata sandi lewat email, slip
  gaji/pajak/BPJS, payment gateway otomatis (QRIS statis tersedia; verifikasi
  bukti bayar tetap manual), penjadwalan otomatis dan pengelolaan ruang
  terpusat, integrasi API PDDikti resmi (laporan masih CSV dan ekspor ringkas
  SPMI, bukan API), antrean/notifikasi email otomatis, barcode/RFID
  perpustakaan (label memakai QR), dan integrasi denda perpustakaan ke modul
  keuangan.

## Keputusan yang masih terbuka

Beberapa keputusan bisnis dibiarkan seperti sekarang sampai ada arahan pemilik
kampus: kata sandi awal akun mahasiswa (tanggal lahir `DDMMYYYY`), pembayaran
daftar ulang PMB yang masih diverifikasi manual oleh admin PMB, serta format
nomor pendaftaran PMB bawaan.
