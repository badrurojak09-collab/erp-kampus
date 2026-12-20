# ERP Kampus

ERP kampus untuk perguruan tinggi di Indonesia: universitas, sekolah tinggi,
politeknik, dan akademi (fakultas opsional). Mencakup master data akademik,
SIAKAD, keuangan, SDM, PMB, penunjang, SPMI & AMI, PDDIKTI Feeder, dan website
kampus dinamis.

Repo: <https://github.com/badrurojak09-collab/erp-kampus>

## Ringkasan

- **Tampilan**: tema krem/ivory dengan aksen hijau hutan (bawaan), 5 pilihan
  warna aksen yang diatur dari Pengaturan Sistem, responsif untuk HP, tablet,
  laptop, dan PC. Tabel bergulir horizontal dengan header tetap terbaca dan
  petunjuk geser di layar kecil.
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

- [docs/PANDUAN-PENGGUNA.md](docs/PANDUAN-PENGGUNA.md) — panduan singkat per peran.
- [docs/DEPLOY-SHARED-HOSTING.md](docs/DEPLOY-SHARED-HOSTING.md) — panduan deploy cPanel.

## Modul

Menu di sidebar muncul sesuai hak akses pengguna.

### Dasbor

- Ringkasan sesuai peran: mahasiswa (jadwal hari ini, status KRS, tagihan belum
  lunas, pengumuman), dosen (kelas diampu, jadwal, honor), admin keuangan
  (tunggakan, pembayaran terbaru), admin SDM (presensi hari ini, cuti menunggu),
  admin PMB (pendaftar per gelombang), serta ringkasan akademik, penunjang,
  SPMI, dan mutu.

### Master Data

- Fakultas (menu disembunyikan otomatis bila belum ada data fakultas),
  Program Studi, Tahun Akademik, Mahasiswa, Dosen, Mata Kuliah.
- Ekspor CSV/XLSX daftar mahasiswa.
- **Impor Data** CSV untuk mahasiswa, dosen, dan mata kuliah (unduh templat,
  validasi per baris, laporan baris gagal).

### SIAKAD

- Kurikulum per prodi dengan prasyarat dan bobot SKS.
- Kelas kuliah per tahun akademik (dosen, ruang, jadwal, kapasitas, validasi
  bentrok).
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
- KHS, transkrip, dan cetak/PDF hanya menghitung nilai yang sudah disahkan
  (nilai belum disahkan ditandai "Belum disahkan" dan tidak masuk IPS/IPK);
  pengaturan batas nilai dan syarat kehadiran.

### Keuangan

- Jenis tagihan, tarif per prodi/angkatan, tarif khusus, dan beasiswa/keringanan.
- Generate tagihan massal, rincian tagihan, potongan, denda otomatis, status
  belum bayar/sebagian/lunas.
- Pencatatan dan verifikasi pembayaran (transfer, tunai, virtual account,
  e-wallet), cicilan, kuitansi bernomor urut dengan cetak/PDF.
- Tunggakan per mahasiswa/prodi, blokir KRS, dan override dengan alasan.
- Laporan penerimaan, pembayaran, tunggakan: filter periode/prodi/jenis,
  cetak/PDF, CSV, dan XLSX.
- Mahasiswa dapat melihat **Tagihan Saya** dan **Kuitansi Saya**.

### SDM

- Unit kerja, jabatan, data pegawai (dosen dan tenaga kependidikan), riwayat
  jabatan dan pendidikan.
- Presensi harian dan rekap bulanan; cuti dengan jenis, saldo, pengajuan,
  persetujuan/penolakan, dan rekomendasi.
- Honor mengajar per semester/bulan, tarif honor dan riwayatnya, cetak/PDF,
  CSV/XLSX. Modul ini hanya rekap honor, bukan slip gaji lengkap.

### PMB

- Halaman publik `/pmb` untuk pendaftaran dan `/pmb/status` untuk cek status
  serta konfirmasi daftar ulang (tanpa login).
- Gelombang pendaftaran, jalur masuk, data pendaftar, verifikasi, skor seleksi,
  peringkat per prodi, penetapan lulus/cadangan/tidak lulus.
- Daftar ulang otomatis membuat NIM, akun mahasiswa, dan data mahasiswa.
- Pengaturan PMB (bobot skor, periode dan biaya daftar ulang).

### Penunjang

- **Perpustakaan**: data buku, anggota (termasuk sinkron mahasiswa aktif),
  peminjaman/pengembalian dengan stok dan denda keterlambatan, pengaturan
  perpustakaan, katalog umum, serta pinjaman saya untuk dosen dan mahasiswa.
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
  peringatan masa berlaku, borang/LED dan butir penilaian pemenuhan).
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

### PDDIKTI Feeder

- Halaman **Sinkron PDDIKTI** (`/sinkron-pddikti`) khusus `super_admin`:
  pilih modul (prodi, mahasiswa, dosen, mata kuliah, kelas, KRS, nilai,
  lulusan), satu tombol **Sinkron Sekarang**, tombol **Lanjutkan Sinkron**
  untuk sisa data (chunk default 25 item per modul), riwayat dan log per
  modul, serta **Mapping ID Feeder** manual.
- URL endpoint, kode PT, username, dan password Feeder diisi di **Pengaturan
  Sistem** (password disimpan terenkripsi). Tersedia tombol **Tes Koneksi
  Feeder** dan opsi aktif/nonaktif.
- **Laporan PDDikti** untuk `admin_pmb`: unduh CSV data mahasiswa, dosen, dan
  prodi sebagai cadangan sebelum sinkron Feeder berjalan.

### Website

- Landing page dinamis di `/`: identitas, sambutan, visi/misi, sejarah,
  keunggulan, program studi, foto, dan pengumuman terbaru.
- Menu **Konten Website** untuk super admin mengubah konten, logo, foto, dan
  sosial media tanpa mengubah kode.

### Akun & Pengaturan Sistem

- **Ubah Kata Sandi** untuk semua pengguna.
- **Pengaturan Sistem** (super admin): nama institusi, jenis perguruan tinggi
  (universitas/sekolah tinggi/politeknik/akademi), alamat, telepon, email,
  logo, tema warna aksen, tahun akademik aktif, format NIM, default denda
  perpustakaan, default pertemuan per semester, batas cuti melahirkan,
  kredensial Google Drive (service account JSON + shared drive ID), serta
  kredensial PDDIKTI Feeder.
- **Backup Database** (super admin): buat arsip `.sql.gz`, daftar arsip,
  unduh; didukung perintah `php artisan backup:database` untuk cron.

## Teknologi

- Laravel 13 (`laravel/framework` ^13.17; terpasang 13.46.0), PHP 8.3 atau
  lebih baru (diuji di PHP 8.4).
- Blade + Tailwind CSS 4 + Vite 8.
- MySQL 8 atau MariaDB 10.6+ untuk produksi; SQLite in-memory untuk pengujian.
- `spatie/laravel-permission` untuk peran dan hak akses.
- `dompdf/dompdf` untuk PDF (surat, kuitansi, KHS, transkrip, laporan
  keuangan, honor, RTM, AMI, SPMI) dan `bacon/bacon-qr-code` untuk QR
  verifikasi surat.
- `openspout/openspout` untuk ekspor/impor XLSX (SPMI & AMI, daftar mahasiswa,
  laporan keuangan, honor, dan rekap presensi SIAKAD).
- Google Drive lewat service account (JSON) dan REST API Google, tanpa SDK
  berat; kunci disimpan terenkripsi di database.

## Peran pengguna

| Peran | Fokus akses |
| --- | --- |
| `super_admin` | Semua modul, Pengaturan Sistem, Website, PDDIKTI Feeder, Backup Database, pengelolaan SPMI & AMI |
| `admin_akademik` | Master data penuh, impor data, SIAKAD penuh (kalender proses, cuti akademik, riwayat status, pengesahan & revisi nilai, rekap presensi); SPMI/akreditasi baca saja |
| `operator_prodi` | Lihat master data; data akademik, keuangan, SDM, honor, presensi sebatas prodinya |
| `dosen` | Kelas diampu, absensi, nilai (ajukan & revisi), rekap presensi kelas, persetujuan KRS, presensi/cuti/honor sendiri, Informasi Mutu |
| `mahasiswa` | KRS, KHS, transkrip, cuti akademik, tagihan/kuitansi sendiri, surat keterangan, pinjaman perpustakaan, Informasi Mutu |
| `admin_keuangan` | Modul keuangan penuh |
| `admin_sdm` | Modul SDM penuh |
| `pustakawan` | Modul perpustakaan penuh |
| `admin_umum` | Inventaris aset, surat menyurat, pengumuman |
| `admin_pmb` | Modul PMB, akreditasi, laporan PDDikti CSV |
| `admin_spmi` | Modul SPMI, AMI, RTM, akreditasi, dan semua fitur mutu fleksibel |

Semua peran internal dapat melihat halaman Akreditasi (baca saja). Pengelolaan
penuh SPMI & AMI hanya `super_admin` dan `admin_spmi`; peran admin lain hanya
membaca. Pengelolaan PMB dan laporan PDDikti hanya `super_admin` dan
`admin_pmb`. Halaman publik `/`, `/pmb`, `/pmb/status`, `/login`, dan
verifikasi surat dapat diakses tanpa login.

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
yang sama. Akun mahasiswa terhubung ke data mahasiswa NIM `2023TI001`.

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
   `npm ci && npm run build`. Folder `public/build` wajib ikut diunggah;
   server tidak perlu Node.js.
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
7. Setelah mengubah `.env` atau kode:
   ```bash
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
- **Cron dan antrean**: tidak ada worker permanen; `queue:work` berhenti sendiri
  setelah antrean kosong.

## Pengujian dan seeder

```bash
php artisan test
php artisan test --compact
vendor/bin/pint           # format kode PHP
```

Pengujian memakai SQLite in-memory (lihat `phpunit.xml`) dan tidak memerlukan
database terpisah. Migrasi tetap kompatibel dengan MySQL 8. Total 44 seeder
di `database/seeders` dijalankan berurutan lewat `DatabaseSeeder`.

Seeder dapat dijalankan terpisah, misalnya:

```bash
php artisan db:seed --class=PeranDanPenggunaSeeder
php artisan db:seed --class=SpmiSeeder
php artisan db:seed --class=SpmiFleksibelSeeder
php artisan db:seed --class=SiakadTahap1Seeder
php artisan migrate:fresh --seed          # reset total, khusus lokal/uji
```

Jangan menjalankan `db:seed` berulang di data produksi tanpa memeriksa seeder
karena beberapa seeder membuat data contoh.

## Struktur folder penting

| Lokasi | Isi |
| --- | --- |
| `routes/web.php` | Rute inti: beranda, login, master data, pengaturan, feeder, website, backup |
| `routes/siakad.php`, `keuangan.php`, `sdm.php`, `penunjang.php`, `pmb.php`, `spmi.php` | Rute per modul |
| `app/Http/Controllers` | Controller halaman, CRUD, ekspor/impor, cetak/PDF |
| `app/Services` | Logika bisnis: penilaian, keuangan, PMB, Feeder, Google Drive, PDF, QR |
| `app/Models` | Model Eloquent, relasi, soft delete |
| `app/Support/MenuNavigasi.php` | Susunan menu sidebar per peran |
| `database/migrations` | Skema tabel dan foreign key |
| `database/seeders` | Data contoh Indonesia (44 seeder) |
| `resources/views` | Tampilan Blade per modul |
| `resources/css/app.css`, `resources/js/app.js` | Gaya dan interaksi ringan (menu, tabel gulir) |
| `public/build` | Hasil build Vite yang di-commit |
| `config/feeder.php`, `google_drive.php`, `tema.php`, `sistem.php`, `backup.php` | Konfigurasi integrasi dan tampilan |
| `docs/DEPLOY-SHARED-HOSTING.md` | Panduan deploy cPanel |
| `docs/PANDUAN-PENGGUNA.md` | Panduan singkat pemakaian per peran |

## Upload berkas dan backup

- Disk `unggahan` (`config/filesystems.php`) menyimpan berkas langsung ke
  `public/uploads`, tanpa perlu `php artisan storage:link`. Subfolder:
  `pmb/{tahun}` (lampiran PMB), `surat` (scan surat), `sistem` (logo),
  `konten` (foto website), `cuti-akademik` (lampiran cuti mahasiswa). Pastikan
  `public/uploads` dapat ditulis.
- Dokumen SPMI dan scan surat dapat disimpan ke lokal atau Google Drive
  (service account JSON + ID shared drive di Pengaturan Sistem). Bila Google
  Drive belum dikonfigurasi atau gagal, berkas tetap memakai penyimpanan lokal.
- Backup database: `php artisan backup:database` membuat `.sql.gz` di
  `BACKUP_PATH` (default `storage/backups`); retensi diatur
  `BACKUP_RETENSI_HARI` (default 30 hari, `0` = simpan semua).

## Status saat ini

- **PDDIKTI Feeder 3.x belum diuji dengan akun Feeder asli.** Format endpoint
  (`ws/live2.php`, JSON POST, `act=GetToken` dan method per data) serta nama
  method di `config/feeder.php` masih asumsi. Saat mencoba di kampus, cek dulu
  dengan tombol **Tes Koneksi Feeder**, lalu sesuaikan nama method di
  `config/feeder.php` bila berbeda. Laporan CSV PDDikti di menu PMB tetap
  tersedia sebagai cadangan.
- **Uji migrasi di server MySQL sudah dijalankan** (termasuk perbaikan migrasi
  batch 8 agar aman diulang). Pengujian otomatis di repo memakai SQLite
  in-memory.
- **SIAKAD tahap 1 sudah ditambahkan (batch 10)**: kalender proses akademik,
  cuti akademik dan riwayat status mahasiswa, kunci/revisi nilai dengan log
  audit, serta rekap presensi dan syarat kehadiran. Seeder demo
  `SiakadTahap1Seeder` mengisi tanggal proses, cuti, nilai terkunci, revisi
  nilai, dan presensi contoh. Perubahan migrasi baru ada di
  `2026_12_30_000001_fitur_siakad_tahap1.php` dan aman dijalankan ulang di
  MySQL.
- **Poles tampilan tabel mobile sudah dilakukan**: tabel bergulir horizontal
  dengan header tidak terpotong, sel dapat turun baris, tombol aksi tidak
  menumpuk, filter/form membungkus rapi, dan halaman cetak dapat digulir di HP.
- **Modul perpustakaan belum lengkap**: baru mencakup data buku, anggota,
  peminjaman/pengembalian, denda keterlambatan, pengaturan, katalog, dan
  pinjaman saya. Belum ada reservasi buku, barcode/RFID, pembayaran denda
  terintegrasi ke keuangan, atau laporan perpustakaan lanjutan.
- **E-learning/LMS belum ada di kode saat ini.** Belum ada modul kelas daring,
  materi, tugas, kuis, atau forum. LMS hanya disebut sebagai contoh isi standar
  mutu, bukan fitur aplikasi.
- Belum termasuk: manajemen pengguna dan reset kata sandi lewat email, slip
  gaji/pajak/BPJS, payment gateway otomatis (keuangan dan daftar ulang PMB
  masih diverifikasi manual), audit log, penjadwalan otomatis dan pengelolaan
  ruang terpusat, integrasi API PDDikti resmi (laporan masih CSV dan ekspor
  ringkas SPMI, bukan API), serta antrean/notifikasi email otomatis.

## Keputusan yang masih terbuka

Beberapa keputusan bisnis dibiarkan seperti sekarang sampai ada arahan pemilik
kampus: kuota pendaftar vs daya tampung lulus per prodi, persentase cadangan PMB
(20%), kata sandi awal akun mahasiswa (tanggal lahir `DDMMYYYY`), peringatan
akreditasi berjenjang, pembayaran daftar ulang manual oleh admin PMB, serta
format NIM dan nomor pendaftaran bawaan.
