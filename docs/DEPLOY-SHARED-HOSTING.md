# Deploy ERP Kampus ke Shared Hosting cPanel

Panduan ini menjelaskan cara memasang aplikasi di shared hosting cPanel tanpa Docker,
tanpa Redis, tanpa Horizon, tanpa Octane, tanpa websocket, dan tanpa worker permanen.

Semua antrean memakai database (`QUEUE_CONNECTION=database`).
Cache dan session juga memakai database.
Penjadwalan memakai cron `php artisan schedule:run`.
Antrean diproses memakai cron `php artisan queue:work --stop-when-empty`.

## 1. Prasyarat hosting

Pastikan hosting menyediakan:

- PHP 8.3 atau lebih baru (Laravel 13 membutuhkan PHP 8.3+).
- MySQL 8 (atau MariaDB 10.6+).
- Composer, atau akses Terminal cPanel. Bila tidak ada, lihat langkah 7b.
- Ekstensi PHP: `openssl`, `pdo_mysql`, `mbstring`, `tokenizer`, `xml`, `ctype`, `json`,
  `bcmath`, `fileinfo`, `curl`, `dom`, `session`, `filter`, `hash`, `zip`, `iconv`.
  Semua ekstensi ini umum tersedia di cPanel. Tidak ada ekstensi eksotis.
- Akses cron (Cron Jobs di cPanel).

Aplikasi tidak membutuhkan Node.js di server. Aset frontend sudah dibangun dan
disimpan di `public/build`, sehingga folder itu wajib ikut ter-upload.

## 2. Siapkan berkas di komputer lokal

```bash
composer install --no-dev --optimize-autoloader
npm ci
RAYON_NUM_THREADS=1 npm run build
php artisan test
```

Pastikan folder `public/build` ada dan berisi `manifest.json`.

Buat arsip ZIP dari seluruh isi proyek. Jangan sertakan folder berikut:

- `.git`
- `node_modules`
- `.env` (buat baru di server)
- `storage/logs/*.log`

Folder `vendor` boleh ikut di ZIP bila server tidak punya Composer.
Folder `public/build` wajib ikut.

## 3. Unggah dan ekstrak

1. Masuk cPanel, buka **File Manager**.
2. Buka folder home, misalnya `/home/namaUser/`.
3. Unggah ZIP, lalu klik **Extract**.
4. Hasil akhir sebaiknya: `/home/namaUser/erp-kampus/` berisi `app`, `public`, `vendor`, dan seterusnya.
5. Hapus ZIP setelah ekstrak.

Nama folder `erp-kampus` dipakai di contoh ini. Ganti dengan nama folder Anda.

## 4. Arahkan document root ke folder public

Ada dua cara. Pilih satu. Cara A lebih aman dan lebih mudah diperbarui.

### Cara A: symlink public_html ke public (disarankan)

Buka **Terminal** cPanel, lalu jalankan:

```bash
cd /home/namaUser
mv public_html public_html_lama
ln -s /home/namaUser/erp-kampus/public public_html
```

Buka domain di browser. Bila muncul halaman login, langkah ini berhasil.

Bila hosting menolak `ln -s`, gunakan Cara B.

### Cara B: pindahkan isi public ke public_html

Cara ini dipakai bila symlink tidak diizinkan atau document root tidak bisa diubah.

1. Pindahkan isi folder `erp-kampus/public` ke `public_html`:
   - `.htaccess`
   - `index.php`
   - `favicon.ico`
   - `robots.txt`
   - folder `build` (hasil Vite)
   - folder `uploads` (buat bila belum ada, beserta `.gitkeep`)
2. Edit `public_html/index.php`, sesuaikan dua baris path:

```php
require __DIR__.'/../erp-kampus/vendor/autoload.php';

$app = require_once __DIR__.'/../erp-kampus/bootstrap/app.php';
```

3. Pastikan `public_html/.htaccess` masih ada. Isinya memblokir akses ke berkas di luar `index.php`.
4. Folder `erp-kampus` boleh tetap di home. Jangan taruh `.env` di dalam `public_html`.

Dengan Cara B, setiap pembaruan aset frontend, jalankan
`RAYON_NUM_THREADS=1 npm run build` lalu salin ulang isi `public/` ke `public_html/`.

## 4b. Deploy di domain utama (document root = public_html)

Bila hosting tidak mengizinkan document root diubah dan symlink ditolak, domain utama
memakai `public_html` sebagai document root. Jangan taruh seluruh proyek di dalam
`public_html`. Letakkan kode di luar folder itu.

Struktur yang aman:

```text
/home/namaUser/erp-kampus/        <- seluruh proyek, .env, vendor, app
/home/namaUser/public_html/       <- hanya isi folder public
    index.php
    .htaccess
    build/
    uploads/
```

Langkah:

1. Ekstrak proyek ke `/home/namaUser/erp-kampus` (di luar `public_html`).
2. Salin **isi** folder `erp-kampus/public` ke `public_html`. Jangan salin foldernya,
   salin isinya: `.htaccess`, `index.php`, `favicon.ico`, `robots.txt`, `build/`, dan
   `uploads/` bila ada.
3. Edit `public_html/index.php`. Arahkan autoload dan bootstrap ke folder proyek:

```php
require __DIR__.'/../erp-kampus/vendor/autoload.php';

$app = require_once __DIR__.'/../erp-kampus/bootstrap/app.php';
```

4. Pastikan `public_html/.htaccess` tetap ada. Berkas ini mengarahkan semua permintaan
   ke `index.php` dan memblokir berkas lain.
5. Buka domain. Halaman login harus muncul.
6. Setiap kali aset frontend berubah, jalankan `RAYON_NUM_THREADS=1 npm run build`,
   lalu salin ulang isi `public/build` ke `public_html/build`.

Dengan struktur ini, `.env`, `app`, `config`, `database`, `storage`, dan `vendor` berada
di luar document root. Browser tidak dapat membukanya lewat URL, termasuk
`https://domain.com/.env` atau `https://domain.com/../erp-kampus/.env`.

Jangan mengarahkan document root ke folder proyek. Bila itu terjadi, `.env` dapat
dibaca browser. `.htaccess` di root proyek membantu, tetapi bukan pengaman utama.

### Catatan subdomain di dalam public_html

Folder subdomain yang diletakkan di dalam `public_html` ikut dapat diakses lewat
`domain.com/sub`. Ini termasuk berkas sensitif bila foldernya berisi proyek utuh,
misalnya `domain.com/sub/.env`.

Jadi:

- Taruh folder subdomain di luar `public_html`, misalnya
  `/home/namaUser/subdomain-anda`, lalu arahkan document root subdomain ke
  folder `public` di dalamnya. Di cPanel, ini diatur di **Domains > Manage**.
- Bila folder subdomain tetap harus di dalam `public_html`, tutup aksesnya dengan
  `.htaccess` di folder tersebut:

```apache
Require all denied
```

- Jangan pernah menaruh `.env`, `vendor`, atau folder proyek di dalam `public_html`.

## 5. Buat database MySQL

1. Buka **MySQL Databases** di cPanel.
2. Buat database, misalnya `namaUser_erp`.
3. Buat user database dan kata sandi yang kuat.
4. Tambahkan user ke database dengan hak **ALL PRIVILEGES**.
5. Catat: nama database, nama user, kata sandi, dan host. Host biasanya `localhost`.

## 6. Buat berkas .env

1. Salin `.env.example` menjadi `.env` lewat File Manager, atau:

```bash
cd /home/namaUser/erp-kampus
cp .env.example .env
```

2. Isi nilai berikut:

```dotenv
APP_NAME="ERP Kampus"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://domain-anda.ac.id
APP_TIMEZONE=Asia/Jakarta

APP_LOCALE=id
APP_FALLBACK_LOCALE=id

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=namaUser_erp
DB_USERNAME=namaUser_erp
DB_PASSWORD=kata-sandi-database

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
```

3. Buat `APP_KEY`:

```bash
php artisan key:generate --force
```

Jangan memakai `APP_KEY` dari komputer lokal. Setiap server harus punya kunci sendiri.

4. Pastikan `APP_DEBUG=false` di server.

Bila Terminal tidak menyediakan `php`, pakai path PHP cPanel, contoh:

```bash
/usr/local/bin/php artisan key:generate --force
```

Bisa juga gunakan **MultiPHP Manager** untuk memilih PHP 8.3, lalu cek dengan `php -v`.

## 7. Pasang dependensi PHP

### 7a. Composer tersedia

```bash
cd /home/namaUser/erp-kampus
composer install --no-dev --optimize-autoloader
```

### 7b. Composer tidak tersedia

1. Jalankan `composer install --no-dev --optimize-autoloader` di komputer lokal.
2. Unggah ulang folder `vendor` ke server lewat File Manager.
3. Pastikan folder `vendor/autoload.php` ada.

Aplikasi tidak membutuhkan paket dev (PHPUnit, Boost) di server. Paket dev tidak dipakai saat produksi.

## 8. Migrasi dan data awal

```bash
php artisan migrate --force
php artisan db:seed --force
```

Bila database sudah berisi data nyata dan Anda hanya ingin peran dasar:

```bash
php artisan db:seed --class=PeranDanPenggunaSeeder --force
```

Perintah `migrate:fresh` akan menghapus semua tabel. Jangan pakai di server produksi.

Setelah seed, ganti kata sandi akun demo lewat menu **Ubah Kata Sandi**.
Daftar akun demo ada di `README.md`.

## 9. Izin folder

Folder `storage` dan `bootstrap/cache` harus dapat ditulis oleh PHP. Folder
`storage/backups` (atau folder lain di `BACKUP_PATH`) juga harus dapat ditulis
bila backup database dijalankan dari aplikasi.

Lewat File Manager cPanel:

1. Klik kanan folder `storage`, pilih **Change Permissions**, isi `775`.
2. Ulangi untuk `bootstrap/cache`.
3. Terapkan `775` ke semua subfolder di dalamnya, dan `664` untuk berkas.

Lewat Terminal:

```bash
cd /home/namaUser/erp-kampus
find storage bootstrap/cache -type d -exec chmod 775 {} \;
find storage bootstrap/cache -type f -exec chmod 664 {} \;
```

Bila hosting memakai PHP-FPM dengan user berbeda, gunakan `777` hanya untuk
`storage/framework/{cache,sessions,views}` dan `storage/logs`, lalu hubungi hosting.

## 10. Cron penjadwal (scheduler)

Buka **Cron Jobs** di cPanel, tambahkan satu cron setiap menit:

```bash
* * * * * cd /home/namaUser/erp-kampus && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
```

Ganti `/usr/local/bin/php` dengan path PHP yang benar. Cek dengan `which php` di Terminal.

## 11. Cron antrean (queue)

Tambahkan cron kedua setiap menit. Cron ini memproses antrean lalu berhenti sendiri
(`--stop-when-empty`), jadi tidak ada worker permanen.

```bash
* * * * * cd /home/namaUser/erp-kampus && /usr/local/bin/php artisan queue:work --stop-when-empty --tries=3 --max-time=50 >> storage/logs/queue.log 2>&1
```

Bila hosting hanya mengizinkan satu cron per menit, gabungkan di satu baris:

```bash
* * * * * cd /home/namaUser/erp-kampus && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1 && /usr/local/bin/php artisan queue:work --stop-when-empty --tries=3 --max-time=50 >> storage/logs/queue.log 2>&1
```

Pantau `storage/logs/queue.log` dan tabel `failed_jobs`. Antrean gagal dapat diulang dengan:

```bash
php artisan queue:retry all
```

## 11a. Cron backup database (sekali sehari)

Tambahkan cron lewat **Cron Jobs** di cPanel untuk membuat backup otomatis harian.
Contoh setiap hari pukul 02.00:

```bash
0 2 * * * cd /home/namaUser/erp-kampus && /usr/local/bin/php artisan backup:database >> storage/logs/backup.log 2>&1
```

- Arsip berformat `backup-YYYYMMDD-HHMMSS.sql.gz` disimpan di `storage/backups`.
  Atur folder lain lewat `BACKUP_PATH` di `.env` (sebaiknya di luar `public_html`).
- Retensi arsip diatur `BACKUP_RETENSI_HARI` (default 30 hari; isi `0` untuk
  menyimpan semua arsip). Pastikan ruang disk mencukupi.
- Super admin dapat melihat daftar arsip, membuat backup manual, dan mengunduh
  arsip di menu **Akun > Backup Database**.
- Uji sekali manual sebelum mengandalkan cron:
  `php artisan backup:database` lalu periksa `storage/logs/backup.log`.
- Salin arsip penting ke luar server secara berkala; backup di server yang sama
  tidak melindungi dari kerusakan server.

## 11b. Catatan modul SIAKAD

Modul SIAKAD tidak menambah layanan baru. Tidak ada Redis, worker permanen, atau cron tambahan.
Semua data akademik (kurikulum, kelas, KRS, absensi, nilai) disimpan di MySQL.

Setelah update aplikasi, jalankan migrasi dan seed data contoh bila diperlukan:

```bash
php artisan migrate --force
php artisan db:seed --force
```

Catatan operasional:

- Kurikulum dan mata kuliah prasyarat diatur di menu **Master Data > Mata Kuliah**.
- Kelas kuliah memakai tahun akademik aktif. Pastikan satu tahun akademik ditandai aktif.
- Batas nilai dan bobot IP diatur di menu **SIAKAD > Pengaturan Nilai** oleh admin akademik.
- Batas SKS per semester diatur di `config/siakad.php`. Ubah berkas itu, lalu jalankan
  `php artisan optimize:clear` dan `php artisan optimize`.
- KHS dan transkrip dicetak atau diunduh sebagai PDF memakai Dompdf (`PdfService`)
  dengan templat dokumen aktif. Font dan aset lokal, tanpa CDN.
- Absensi memakai 16 pertemuan per kelas. Ubah `pertemuan_maksimal` di `config/siakad.php` bila perlu.
- Modul mahasiswa pindahan, MBKM, RPL, skripsi, dan yudisium menyimpan berkas
  di disk `unggahan` (`public/uploads`). Pastikan folder itu dapat ditulis.

Data contoh menambahkan kelas semester lalu dan semester aktif, KRS dengan status draf,
diajukan, dan disetujui, absensi 3 pertemuan, serta nilai satu semester penuh.
Jangan jalankan `db:seed` berulang di data produksi tanpa memeriksa seeder.

## 11c. Catatan modul keuangan

Modul keuangan juga tidak menambah layanan baru. Tagihan, pembayaran, kuitansi,
dan beasiswa disimpan di MySQL. Kuitansi, tagihan/invoice, dan laporan dicetak
atau diunduh sebagai PDF memakai Dompdf (`PdfService`) sesuai templat dokumen aktif.

- Peran baru `admin_keuangan` dibuat oleh `PeranDanPenggunaSeeder`.
  Akun demo: `keuangan@kampus.test`. Ganti kata sandinya setelah instalasi.
- Atur jenis tagihan, tarif, dan beasiswa di menu **Keuangan**.
- Jatuh tempo bawaan dan prefix nomor kuitansi diatur di `config/keuangan.php`.
- Generate tagihan massal berjalan di request web dan memakai chunk. Untuk
  ribuan mahasiswa, jalankan di luar jam sibuk.
- Denda dihitung saat halaman dibuka, bukan disimpan. Karena itu tidak perlu cron
  tambahan untuk denda.
- Blokir KRS berasal dari tagihan yang belum lunas. Override dicatat beserta
  alasan dan admin yang memberi override.
- QRIS statis (tanpa payment gateway): gambar QRIS diunggah di **Pengaturan
  QRIS** atau **Pengaturan Sistem** ke `public/uploads/qris`. Bukti bayar QRIS
  dari mahasiswa disimpan di `public/uploads/qris/bukti`. Pembayaran non-QRIS
  dicatat manual oleh admin keuangan; bukti QRIS diverifikasi manual lewat menu
  **Verifikasi QRIS**.
- Templat surat, templat kuitansi/invoice, warna aksen, footer, dan logo
  dokumen diatur super admin di **Pengaturan Sistem** (`config/dokumen.php`).
  Setelah mengubah templat, jalankan `php artisan optimize:clear` bila mengubah
  berkas konfigurasi.

Jangan menjalankan `db:seed` berulang di data produksi. Seeder keuangan membuat
tagihan dan pembayaran contoh.

## 11d. Catatan modul SDM dan presensi

Modul SDM tidak menambah layanan baru. Unit kerja, jabatan, pegawai, presensi,
cuti, dan tarif honor disimpan di MySQL. Tidak ada Redis, worker permanen, atau
cron tambahan.

- Peran baru `admin_sdm` dibuat oleh `PeranDanPenggunaSeeder`.
  Akun demo: `sdm@kampus.test`. Ganti kata sandinya setelah instalasi.
- Tabel `pegawai` menampung dosen dan tenaga kependidikan. Tabel `dosen` tetap
  menjadi sumber data akademik dan ditautkan lewat `dosen.pegawai_id`.
- Akun pengguna dosen dibuat otomatis oleh `AkunDosenService`. Kata sandi awal
  memakai tanggal lahir format `DDMMYYYY`; bila tanggal lahir kosong, fallback
  yang dipakai adalah `Kampus123!`.
  Jalankan `php artisan migrate --force`; kolom baru boleh kosong sehingga data
  dosen lama tidak rusak.
- Isi unit kerja dan jabatan lebih dulu, lalu data pegawai. Satu pegawai memakai
  satu jabatan utama (`pegawai.jabatan_id`). Riwayat jabatan disimpan terpisah.
- Presensi diisi massal per tanggal di menu **SDM > Presensi**. Rekap bulanan
  menghitung hadir, telat, izin, sakit, cuti, dinas luar, dan alfa.
- Saldo cuti diatur per pegawai per tahun di menu **SDM > Cuti**. Saldo hanya
  dipotong saat pengajuan disetujui. Persetujuan memakai transaksi dan kunci
  baris saldo, jadi aman bila dua admin memproses bersamaan.
- Hanya `super_admin` dan `admin_sdm` yang dapat menyetujui cuti. Dosen tidak
  dapat menyetujui cutinya sendiri; aturan ini ditegakkan di route dan policy.
- Honor mengajar dihitung dari kelas pada tahun akademik yang dipilih, bukan
  dari data yang disimpan. Tarif aktif diatur di menu **SDM > Honor Mengajar >
  Atur Tarif**. Tarif lama tetap tersimpan sebagai riwayat.
- Jumlah pertemuan per semester dan bulan per semester diatur di
  `config/sdm.php`. Setelah mengubahnya, jalankan `php artisan optimize:clear`
  lalu `php artisan optimize`.
- Modul ini tidak menghitung pajak, BPJS, atau slip gaji. Hanya rekap honor.
- **Laporan Pengajaran** dan **BKD/LKD** (Lembar BKD dan LKD, kegiatan BKD,
  kegiatan LKD, verifikasi LKD, rekap BKD) ada di sidebar. Bobot SKS BKD
  (pembimbing utama, pembimbing pendamping, penguji, tugas tambahan) diatur di
  **Pengaturan Sistem**; nama dan gelar ketua prodi diambil dari profil program
  studi. Rekap BKD dapat difilter semua prodi oleh admin akademik/admin SDM,
  sedangkan operator prodi dibatasi ke prodinya. Ekspor tersedia dalam
  PDF/XLSX/CSV. LKD memakai migrasi `lkd_kegiatan`; pemenuhan dihitung maksimal
  16 SKS dan verifikasi hanya dapat dilakukan super admin dan admin SDM.
- Tidak ada unggahan berkas baru untuk presensi dan cuti (surat dokter atau
  bukti cuti belum diunggah).

Seeder SDM membuat 12 pegawai (8 dosen dan 4 tenaga kependidikan), presensi satu
bulan berjalan, empat pengajuan cuti dengan status berbeda, saldo cuti, dan tarif
honor. Jangan jalankan `db:seed` berulang di data produksi.

## 11e. Catatan modul penunjang

Modul penunjang (perpustakaan, inventaris aset, surat menyurat, pengumuman) tidak
menambah layanan baru. Tidak ada Redis, worker permanen, atau cron tambahan.

- Peran baru `pustakawan` dan `admin_umum` dibuat oleh `PeranDanPenggunaSeeder`.
  Akun demo: `pustakawan@kampus.test` dan `umum@kampus.test`. Ganti kata sandinya
  setelah instalasi. `super_admin` tetap dapat membuka semua menu.
- Perpustakaan:
  - Denda per hari, batas pinjam, lama pinjam, denda maksimal, dan ambang blokir
    disimpan di tabel `pengaturan_perpustakaan` dan diatur lewat menu
    **Perpustakaan > Pengaturan**. Nilai awalnya ada di `config/perpustakaan.php`.
  - Peminjaman, pengembalian, perpanjangan, reservasi FIFO, dan pembayaran denda
    memakai transaksi database dan kunci baris pada stok buku, jadi stok tidak
    bisa minus bila dua petugas memproses bersamaan.
  - Label QR eksemplar dicetak ke PDF A4 (QR 22 mm pada kartu 34 mm). Kartu
    anggota dan bukti pinjam juga PDF.
  - Laporan perpustakaan tersedia dalam 6 jenis dengan ekspor XLSX/CSV.
    Notifikasi perpustakaan bersifat internal dalam aplikasi (tanpa email/WA).
  - Katalog OPAC publik ada di `/opac` (tanpa login). Dosen dan mahasiswa
    melihat katalog, pinjaman, reservasi, kartu, dan notifikasi sendiri tanpa
    hak ubah.
  - Denda perpustakaan dicatat di modul perpustakaan dan belum terintegrasi ke
    modul keuangan.
- Inventaris aset: mutasi lokasi dan penanggung jawab disimpan di `mutasi_aset`.
  Laporan nilai aset per kategori menghitung seluruh aset; nilai aset aktif
  tidak memasukkan aset berstatus dihapuskan.
- Surat menyurat:
  - Nomor surat keluar dibuat otomatis dengan format `001/KODE/TAHUN`, berurutan
    per kode surat per tahun. Nomor surat masuk diisi manual.
  - Berkas scan opsional disimpan di disk `unggahan` folder `public/uploads/surat`.
    Pastikan folder `public/uploads` dapat ditulis (permission `775`).
  - Template surat keterangan aktif kuliah dan lulus dicetak atau diunduh
    sebagai PDF (Dompdf) mengikuti templat dokumen aktif; tersedia juga
    pengajuan surat oleh mahasiswa dan verifikasi publik lewat QR/token.
- Pengumuman: hanya berstatus terbit dan dalam periode tanggal yang tampil.
  Pengumuman aktif yang cocok dengan target muncul di dasbor tiap pengguna.
- Tidak ada antrean atau penjadwalan baru.

Seeder penunjang membuat 12 buku, 9 anggota, 6 peminjaman (termasuk yang
terlambat), 12 aset beserta mutasi, 10 surat, dan 6 pengumuman. Jangan jalankan
`db:seed` berulang di data produksi.

## 11f. Catatan modul PMB dan akreditasi

Modul PMB, daftar ulang, akreditasi, dan laporan PDDikti tidak menambah layanan
baru. Tidak ada Redis, worker permanen, atau cron tambahan.

- Peran baru `admin_pmb` dibuat oleh `PeranDanPenggunaSeeder`. Akun demo:
  `pmb@kampus.test` (kata sandi `Kampus123!`). Ganti kata sandinya setelah
  instalasi. `super_admin` tetap dapat membuka semua menu.
- Halaman publik `/pmb` (formulir pendaftaran) dan `/pmb/status` (cek status dan
  konfirmasi daftar ulang) dapat diakses tanpa login. Pastikan proteksi password
  directory cPanel tidak menutup kedua alamat tersebut.
- Lampiran pendaftar (ijazah, rapor, foto; PDF/JPG/PNG maksimal 2 MB) disimpan
  di disk `unggahan` folder `public/uploads/pmb/{tahun}`. Pastikan folder
  `public/uploads` dapat ditulis (permission `775`). Batas ukuran dan tipe berkas
  diatur di `config/pmb.php`; sesuaikan juga `upload_max_filesize` dan
  `post_max_size` PHP bila perlu.
- Bobot skor, periode daftar ulang, dan biaya daftar ulang disimpan di tabel
  `pengaturan_pmb` dan diatur lewat menu **PMB > Pengaturan PMB**. Nilai awal ada
  di `config/pmb.php` dan `PengaturanPmbSeeder`.
- Saat daftar ulang diverifikasi admin PMB, sistem membuat akun mahasiswa dengan
  email pendaftar dan kata sandi awal tanggal lahir format `DDMMYYYY`, lalu
  membuat NIM otomatis format `{tahun}{kode_prodi}{urut}` (contoh `2026TI001`)
  dan data mahasiswa. Minta mahasiswa segera mengubah kata sandi.
- Calon lulus yang tidak konfirmasi daftar ulang sampai tanggal selesai ditandai
  gugur otomatis saat halaman PMB atau halaman cek status dibuka.
- Laporan PDDikti diunduh sebagai CSV lewat browser di menu **PMB > Laporan
  PDDikti**. Tidak ada berkas laporan yang disimpan di server.
- Seeder PMB membuat 3 gelombang, 4 jalur, 14 calon dengan semua status, data
  akreditasi 4 prodi, akreditasi institusi, dan 1 mahasiswa hasil daftar ulang.
  Jangan jalankan `db:seed` berulang di data produksi.

## 11g. Catatan modul penyelesaian (potongan 7)

- **Fakultas opsional**: tabel `prodi.fakultas_id` dibuat nullable lewat migrasi.
  Prodi boleh langsung di bawah institusi. Menu dan istilah fakultas hilang otomatis
  bila tabel `fakultas` kosong, jadi sekolah tinggi, politeknik, dan akademi dapat
  langsung memakai aplikasi tanpa data fakultas. Seeder tetap membuat contoh kampus
  dengan fakultas.
- **Pengaturan Sistem**: menu **Akun > Pengaturan Sistem** khusus `super_admin`.
  Logo (JPG/PNG maksimal 1 MB) disimpan di disk `unggahan` folder
  `public/uploads/sistem`; pastikan `public/uploads` dapat ditulis. Nilai format NIM
  di sini menggantikan `config/pmb.php` untuk NIM PMB berikutnya (data NIM lama tidak
  berubah), dan denda perpustakaan menjadi default bila pengaturan perpustakaan
  belum pernah disimpan. Pengaturan Sistem juga memuat 6 tema aksen, bobot SKS
  BKD, mode blok akademik, templat dokumen PDF (surat, kuitansi/invoice, aksen,
  footer, logo), serta QRIS statis (selain menu **Pengaturan QRIS** milik admin
  keuangan).
- **Backup database**: konfigurasi ada di `config/backup.php` (`BACKUP_PATH`,
  `BACKUP_RETENSI_HARI`). Perintah `php artisan backup:database` membutuhkan ekstensi
  PHP `zlib` dan `pdo` sesuai database. Untuk MySQL, gunakan user database yang
  punya hak baca (`SELECT`, `SHOW VIEW`, `LOCK TABLES`) agar dump lengkap.
- **Impor CSV**: menu **Master Data > Impor Data** untuk `super_admin` dan
  `admin_akademik`. Batas unggah 2 MB mengikuti `upload_max_filesize` dan
  `post_max_size` PHP. Tidak ada berkas impor yang disimpan di server; laporan baris
  gagal ditampilkan sekali di halaman setelah unggah.
- **Halaman error**: `resources/views/errors/{403,404,500}.blade.php` berdiri sendiri
  tanpa database atau Vite, sehingga tetap tampil walau database bermasalah.
  Pastikan `APP_DEBUG=false` di produksi agar halaman error rapi yang dipakai.
- **Login**: percobaan gagal dibatasi 5 kali per kombinasi email+IP. Cache pembatas
  memakai database (tabel `cache`), jadi cron `schedule:run` atau pembersihan cache
  tetap disarankan.
- Tidak ada layanan baru (tetap tanpa Redis, Horizon, Octane, websocket, Docker).

## 12. Optimasi produksi

```bash
php artisan optimize
```

Perintah ini menyimpan cache konfigurasi, route, dan view. Setelah mengubah `.env`,
jalankan:

```bash
php artisan optimize:clear
php artisan optimize
```

Jangan mengubah `.env` tanpa membersihkan cache konfigurasi.

## 13. Upload berkas tanpa symlink

Aplikasi menyediakan disk `unggahan` di `config/filesystems.php`.
Berkas disimpan langsung ke `public/uploads`, sehingga URL `/uploads/...` tetap bekerja
walau hosting tidak mengizinkan `php artisan storage:link`.

Kode contoh menyimpan berkas:

```php
Storage::disk('unggahan')->putFile('berkas', $request->file('berkas'));
```

Folder `public/uploads` harus ada dan dapat ditulis (permission `775`).

Bila memakai Cara B (kode di `~/erp-kampus`, situs di `~/public_html`), set
`UPLOADS_ROOT=/home/USER/public_html/uploads` di `.env` agar berkas unggahan
(logo, QRIS, bukti bayar, lampiran) disimpan langsung ke folder yang dilayani
web. Tanpa variabel ini, berkas tersimpan di `~/erp-kampus/public/uploads` dan
tidak muncul sampai dipindahkan manual. Ganti `USER` dengan username cPanel
Anda; jangan hardcode path home siapa pun di kode.
Subfolder `pmb/{tahun}`, `surat`, `sistem`, `konten`, `cuti-akademik`, `qris`,
`qris/bukti`, `pindahan`, `mbkm`, `rpl`, `skripsi`, dan `yudisium` dibuat otomatis
saat unggahan pertama, tetapi sebaiknya siapkan sekalian agar izinnya benar.
Disk `public` dan `php artisan storage:link` hanya opsi tambahan, bukan keharusan.

## 14. Perbarui ke versi baru

1. Cadangkan database lewat **phpMyAdmin > Export** atau jalankan
   `php artisan backup:database` lalu unduh arsipnya dari menu Backup Database.
2. Cadangkan `.env` dan folder `public/uploads` (termasuk `public/uploads/sistem`).
3. Perbarui kode di server dengan `git pull origin main` (atau unggah kode baru ke
   folder sementara, lalu timpa folder aplikasi). Jangan menimpa `.env` dan
   `public/uploads`.
4. Bila ada perubahan tampilan, di komputer/cloud jalankan
   `RAYON_NUM_THREADS=1 npm run build`, lalu unggah/salin `public/build` ke server.
5. Jalankan:

```bash
cd /home/namaUser/erp-kampus
git pull origin main
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear
php artisan optimize
```

   `composer install` hanya perlu bila dependensi berubah. `composer dump-autoload`
   belum perlu selama belum ada file kelas yang pindah folder.
6. Bila memakai Cara B, salin ulang isi `public/` (terutama `build`) ke `public_html/`.
7. Buka aplikasi, uji login, dan cek `storage/logs/laravel.log`.

Bila ada masalah setelah update, kembalikan folder aplikasi dari cadangan dan
jalankan `php artisan optimize:clear`.

## 15. Masalah umum

| Gejala | Penyebab umum | Solusi |
| --- | --- | --- |
| Halaman putih atau error 500 | `APP_KEY` kosong, izin folder, atau `vendor` tidak lengkap | Isi `.env`, cek `storage/logs/laravel.log`, unggah `vendor` |
| Error "No application encryption key" | `APP_KEY` kosong | `php artisan key:generate --force` |
| Aset CSS/JS 404 | `public/build` tidak ter-upload | Unggah folder `public/build` |
| Error 419 saat login | Session tidak dapat ditulis | Cek izin `storage/framework/sessions`, jalankan `optimize:clear` |
| Error koneksi database | Kredensial `.env` salah | Cocokkan nama database dan user cPanel |
| Perubahan `.env` tidak berlaku | Cache konfigurasi lama | `php artisan optimize:clear` |
| Antrean tidak jalan | Cron queue belum ada | Tambahkan cron langkah 11 |
| Gambar upload tidak tampil | Folder `public/uploads` tidak ada atau tidak bisa ditulis | Buat folder, atur permission `775` |
| Backup gagal dibuat | Folder backup tidak dapat ditulis atau ekstensi `zlib` tidak ada | Atur permission `775` pada `storage/backups`/`BACKUP_PATH`, cek `php -m` |
| Halaman error 500 polos | `APP_DEBUG=true` atau view error tidak ter-upload | Set `APP_DEBUG=false`, pastikan `resources/views/errors` ikut ter-upload |

## 16. Pengamanan tambahan

- `.htaccess` di root proyek memblokir akses ke `.env`, `vendor`, `storage`, dan folder lain
  bila document root salah diarahkan ke root proyek.
- Letakkan aplikasi di luar `public_html`.
- Gunakan HTTPS dari AutoSSL cPanel.
- Ganti semua kata sandi akun demo setelah instalasi.
