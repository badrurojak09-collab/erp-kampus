# ERP Kampus

Aplikasi ERP kampus untuk kampus di Indonesia, mencakup master data akademik,
SIAKAD, keuangan, SDM, penunjang, PMB, dan akreditasi. Mendukung universitas,
sekolah tinggi, politeknik, dan akademi (fakultas opsional).

- Laravel 13 (PHP 8.3+)
- Blade + Tailwind CSS 4
- MySQL 8
- Peran memakai `spatie/laravel-permission`
- Siap untuk shared hosting cPanel tanpa Redis, Horizon, Octane, websocket, Docker,
  atau worker permanen

Panduan deploy ada di [docs/DEPLOY-SHARED-HOSTING.md](docs/DEPLOY-SHARED-HOSTING.md).

## Fitur potongan ini

1. Login, logout, dan ubah kata sandi.
2. Peran: `super_admin`, `admin_akademik`, `admin_keuangan`, `admin_sdm`, `pustakawan`, `admin_umum`, `admin_pmb`, `admin_spmi`, `operator_prodi`, `dosen`, `mahasiswa`.
3. CRUD master data dengan pencarian, pagination, dan konfirmasi hapus:
   - Fakultas
   - Program Studi
   - Tahun Akademik
   - Mahasiswa
   - Dosen
   - Mata Kuliah
4. Dasbor: jumlah mahasiswa aktif, dosen aktif, program studi, mata kuliah, dan
   5 mahasiswa terbaru.
5. Seluruh antarmuka dan pesan validasi dalam Bahasa Indonesia.
   Zona waktu `Asia/Jakarta`, locale `id`, tanggal format Indonesia.
6. Data contoh: 2 fakultas, 4 prodi, 2 tahun akademik, 8 dosen, 20 mahasiswa,
   20 mata kuliah, dan 1 pengguna per peran.

## Modul SIAKAD (potongan 2)

- Kurikulum per prodi, mata kuliah prasyarat lebih dari satu, dan bobot SKS.
- Kelas kuliah per tahun akademik dengan dosen, ruang, jadwal, dan kapasitas.
  Jadwal dosen dan ruang yang bentrok ditolak saat validasi.
- KRS mahasiswa dengan aturan batas SKS (berdasarkan IPK), prasyarat lulus,
  kelas penuh, bentrok jadwal, dan satu mata kuliah satu kali.
  Status: draf, diajukan, disetujui, ditolak.
- Persetujuan KRS oleh dosen wali, dengan alasan penolakan.
- Absensi 16 pertemuan (hadir, sakit, izin, alfa) dan rekap persentase kehadiran.
- Nilai per komponen (Tugas, UTS, UAS, Praktik) dengan bobot total 100%,
  nilai akhir dan huruf mutu otomatis, IPS/IPK otomatis, batas nilai dapat diatur.
- KHS dan transkrip dalam tampilan siap cetak (print browser, tanpa pustaka PDF).
- Otorisasi: operator prodi hanya prodi sendiri, dosen hanya kelas yang diampu,
  mahasiswa hanya KRS dan nilai miliknya.

Batas SKS dan predikat kelulusan diatur di `config/siakad.php`.

## Modul Keuangan (potongan 3)

- Jenis tagihan (SPP/UKT, uang gedung, praktikum, SKS, wisuda, denda, lainnya)
  dengan aturan denda persen atau nominal.
- Tarif per prodi dan angkatan, ditambah tarif khusus per mahasiswa.
- Generate tagihan massal per tahun akademik, jenis, prodi, dan angkatan.
  Tagihan dobel dicegah dengan kunci unik periode. Proses memakai chunk dan
  satu transaksi database.
- Tagihan mahasiswa: rincian, potongan, denda otomatis setelah jatuh tempo,
  status belum bayar/sebagian/lunas.
- Pembayaran transfer, tunai, virtual account, atau e-wallet. Bisa dicicil
  beberapa kali, diverifikasi admin keuangan, dan otomatis memperbarui status.
- Kuitansi bernomor urut per tahun, siap cetak lewat browser. Mahasiswa dapat
  membuka kuitansi miliknya.
- Beasiswa dan keringanan dalam bentuk persen atau nominal, terikat tahun
  akademik, otomatis memotong tagihan.
- Daftar tunggakan per mahasiswa dan per prodi. Tunggakan memblokir pengajuan
  KRS. Admin keuangan dapat memberi override dengan alasan tercatat.
- Laporan penerimaan per bulan, prodi, dan jenis tagihan, total tunggakan,
  tagihan jatuh tempo, dengan filter periode dan ekspor CSV.

Jatuh tempo bawaan dan prefix kuitansi diatur di `config/keuangan.php`.

## Modul SDM dan Presensi (potongan 4)

- Satu tabel `pegawai` untuk dosen dan tenaga kependidikan: NIP/NIDN, jenis
  kelamin, tanggal lahir, alamat, telepon, email, status kepegawaian
  (tetap/kontrak/honorer), tanggal masuk, unit kerja, dan satu jabatan utama.
- Tabel `dosen` dari potongan 1 tetap menjadi sumber data akademik. Relasi ke
  kelas, KRS, dan honor tidak berubah. Tabel `pegawai` ditautkan lewat kolom
  `dosen.pegawai_id` yang boleh kosong, jadi data dosen lama tetap sah tanpa
  migrasi data paksa.
- CRUD unit kerja (fakultas, prodi, bagian) dan jabatan.
- Riwayat jabatan (jabatan, unit, tanggal mulai/selesai) dan riwayat pendidikan
  (jenjang, jurusan, institusi, tahun lulus) per pegawai.
- Presensi harian: jam masuk, jam pulang, status hadir/telat/izin/sakit/cuti/
  dinas luar/alfa. Pengisian massal per tanggal oleh admin SDM, rekap bulanan
  dengan jumlah telat dan alfa.
- Cuti: jenis cuti (tahunan, sakit, melahirkan, besar, izin), saldo per tahun,
  pengajuan dengan tanggal dan alasan, persetujuan atau penolakan dengan alasan.
  Saldo terpotong otomatis saat disetujui, dalam satu transaksi dengan kunci baris.
  Jenis cuti tanpa saldo (izin) tidak memotong saldo.
- Honor mengajar: jam mengajar per semester dihitung dari kelas pada modul
  SIAKAD (jam per minggu x 16 pertemuan). Tarif per jam atau per SKS diatur
  admin, lengkap dengan riwayat tarif. Rekap honor per dosen per semester dan
  per bulan (honor semester dibagi 6 bulan).
- Modul ini hanya rekap honor mengajar, bukan slip gaji lengkap. Potongan pajak,
  BPJS, tunjangan, dan komponen penggajian lain tidak dihitung.

Jumlah pertemuan dan bulan per semester diatur di `config/sdm.php`.

## Modul Penunjang (potongan 5)

- Perpustakaan:
  - Data buku (judul, pengarang, penerbit, tahun, ISBN, kategori, jumlah salinan,
    stok tersedia) dengan pencarian judul, pengarang, dan ISBN.
  - Anggota perpustakaan dari mahasiswa, dosen, atau pegawai.
  - Peminjaman dan pengembalian oleh pustakawan. Stok salinan berkurang saat
    dipinjam dan bertambah saat dikembalikan. Satu anggota tidak dapat meminjam
    melebihi batas pinjam. Denda keterlambatan dihitung otomatis per hari.
  - Denda per hari, batas pinjam, dan lama pinjam diatur pustakawan di menu
    **Perpustakaan > Pengaturan**. Nilai awalnya ada di `config/perpustakaan.php`.
  - Katalog buku dapat dilihat semua pengguna. Dosen dan mahasiswa dapat melihat
    pinjaman miliknya sendiri. Hanya pustakawan dan super admin yang memproses
    peminjaman.
- Inventaris aset: CRUD aset kampus (kode, nama, kategori, lokasi, penanggung
  jawab, tanggal dan harga perolehan, kondisi baik/rusak ringan/rusak berat,
  status tersedia/dipakai/dihapuskan), mutasi lokasi dan penanggung jawab dengan
  riwayat, serta laporan jumlah dan nilai aset per kategori.
- Surat menyurat: surat masuk dan surat keluar dengan pencarian dan filter jenis,
  sifat, serta status. Surat keluar mendapat nomor otomatis berurutan per kode
  surat per tahun (contoh `001/UND/2026`). Berkas scan PDF/JPG/PNG dapat diunggah
  (opsional, disimpan di `public/uploads/surat`). Template surat keterangan aktif
  kuliah dan surat keterangan lulus mengambil data dari SIAKAD dan siap dicetak
  lewat browser.
- Pengumuman internal dengan target semua pengguna, peran tertentu, atau program
  studi tertentu. Hanya pengumuman berstatus terbit yang berada dalam periode
  tanggal yang tampil. Pengumuman aktif yang cocok dengan target muncul di
  dasbor dan halaman Pengumuman tiap pengguna.
- Dasbor menambah ringkasan penunjang: jumlah buku, pinjaman aktif, pinjaman
  terlambat, jumlah aset aktif per kondisi, surat bulan ini, dan pengumuman aktif.

## Modul PMB dan Akreditasi (potongan 6)

- Pendaftaran online publik di `/pmb` (tanpa login): data calon, NIK, NISN,
  jenis kelamin, tanggal lahir, asal dan jurusan sekolah, kota, orang tua,
  alamat, email, telepon, pilihan prodi 1 dan 2, serta lampiran opsional ijazah,
  rapor, dan foto (PDF/JPG/PNG, maksimal 2 MB per berkas sesuai
  `config/pmb.php`).
- Gelombang pendaftaran (tanggal buka, tanggal tutup, kuota pendaftar, daya
  tampung lulus per prodi) dan jalur masuk (reguler, prestasi, beasiswa,
  transfer) dengan biaya pendaftaran masing-masing. Pendaftaran otomatis ditolak
  bila gelombang belum buka, sudah tutup, nonaktif, atau kuota penuh.
- Nomor pendaftaran otomatis berurutan per tahun dan gelombang, contoh
  `PMB-2026-01-0001`. Calon mengecek status di `/pmb/status` dengan nomor
  pendaftaran dan tanggal lahir, tanpa login.
- Seleksi: admin PMB memverifikasi pendaftar, mengisi skor rapor dan skor tes,
  sistem menghitung skor akhir dengan bobot yang diatur di menu **Pengaturan
  PMB**, membuat peringkat per prodi pilihan pertama, lalu menetapkan lulus,
  cadangan, atau tidak lulus. Kuota lulus memakai daya tampung per prodi;
  cadangan otomatis 20% dari daya tampung (minimal 1). Status juga bisa diubah
  manual di halaman detail pendaftar. Hasil tampil di halaman cek status.
- Daftar ulang: calon lulus konfirmasi lewat halaman cek status dalam periode
  daftar ulang, lalu admin PMB memverifikasi pembayaran biaya daftar ulang.
  Sistem otomatis membuat NIM (format `{tahun}{kode_prodi}{urut}` contoh
  `2026TI001`, diatur di `config/pmb.php`), akun mahasiswa (email pendaftar,
  kata sandi awal tanggal lahir format `DDMMYYYY`, peran `mahasiswa`), dan data
  di tabel `mahasiswa` lengkap dengan prodi, angkatan, dan tanggal masuk. Calon
  lulus yang tidak konfirmasi sampai tanggal selesai daftar ulang ditandai
  gugur.
- Akreditasi: data akreditasi prodi (peringkat, lembaga, nomor SK, tanggal SK,
  masa berlaku, berkas SK) dan akreditasi institusi. Sistem menandai **Segera
  Berakhir** bila masa berlaku habis dalam 6 bulan, **Kritis** bila kurang dari
  3 bulan, dan **Kedaluwarsa** bila sudah lewat. Semua peran internal dapat
  melihat halaman Akreditasi; pengelolaan penuh ada di modul SPMI & AMI
  (potongan 8).
- Laporan PDDikti: halaman ringkasan dan unduhan CSV data mahasiswa (NIM, nama,
  prodi, angkatan, status, tanggal masuk), dosen (NIDN, nama, prodi, status),
  dan prodi (nama, jenjang, akreditasi).
- Data contoh PMB: 3 gelombang, 4 jalur, 14 calon dengan semua status (baru,
  terverifikasi, lulus, cadangan, tidak lulus, daftar ulang, gugur), akreditasi
  4 prodi (satu mendekati kedaluwarsa), dan akreditasi institusi. Seeder juga
  menambah 1 mahasiswa hasil daftar ulang.

## Modul Penyelesaian (potongan 7)

- Fakultas opsional: prodi boleh langsung di bawah institusi (`fakultas_id`
  nullable). Menu dan istilah fakultas disembunyikan otomatis bila belum ada data
  fakultas. Halaman, filter, rekap, dan cetak tetap berjalan tanpa fakultas.
- Pengaturan sistem (super admin): nama institusi, jenis perguruan tinggi
  (universitas/sekolah tinggi/politeknik/akademi), alamat, telepon, email, logo
  opsional (`public/uploads/sistem`), format NIM, tahun akademik aktif, dan
  default denda perpustakaan. Nilai dipakai di judul halaman, sidebar,
  halaman login, kop surat/cetak, format NIM PMB, dan denda default perpustakaan.
- Dasbor per role: mahasiswa (jadwal hari ini, status KRS, tagihan belum lunas,
  pengumuman), dosen (kelas diampu, jadwal, honor mengajar), admin keuangan
  (tunggakan, pembayaran terbaru), admin SDM (presensi hari ini, cuti menunggu
  persetujuan), admin PMB (jumlah pendaftar per gelombang). Ringkasan lama tetap ada.
- Cetak/PDF lewat tampilan cetak browser (`window.print()`): KHS, transkrip,
  kuitansi, surat keterangan, laporan keuangan, dan laporan honor. Semua memakai
  kop institusi dari pengaturan sistem.
- Ekspor CSV: pembayaran dan tunggakan (laporan keuangan, filter periode/prodi/
  jenis), honor per dosen (filter tahun/prodi), rekap presensi (filter bulan/unit/
  prodi), daftar mahasiswa (filter prodi/status/kata kunci), dan daftar pegawai
  (filter prodi/unit/status). Operator prodi dibatasi ke prodinya sendiri.
- Backup database: `php artisan backup:database` membuat arsip `.sql.gz` ke
  folder `BACKUP_PATH` (default `storage/backups`), mendukung MySQL dan SQLite.
  Halaman **Backup Database** untuk super admin berisi daftar arsip, tombol buat,
  dan unduh. Retensi arsip diatur `BACKUP_RETENSI_HARI` (default 30 hari, 0 = simpan semua).
- Impor data CSV untuk mahasiswa, dosen, dan mata kuliah: unduh templat, unggah,
  validasi per baris, dan laporan baris gagal tanpa membatalkan baris lain.
  Hanya `super_admin` dan `admin_akademik`.
- Keamanan dan kenyamanan: login dibatasi 5 percobaan gagal per email+IP,
  konfirmasi sebelum hapus data penting, halaman error 403/404/500 mandiri yang rapi
  (tidak bergantung database maupun layout).

## Modul SPMI & AMI (potongan 8)

- **Standar Mutu**: 8 Standar Nasional Pendidikan beserta indikator dan target,
  kategori, unit penanggung jawab, tahun berlaku, dan status aktif. CRUD penuh.
- **Dokumen Mutu**: kode, judul, jenis (kebijakan, manual, standar, formulir,
  SOP, renstra, laporan, lainnya), versi, tahun, tanggal terbit, status (draf,
  berlaku, revisi, kadaluarsa, arsip), pemilik, ringkasan, prodi/unit kerja,
  unggah berkas lokal atau Google Drive, unduh, dan arsip.
- **Siklus PPEPP**: siklus per tahun akademik dengan item per standar/indikator,
  target, realisasi, capaian, analisis evaluasi, rekomendasi, tindakan koreksi,
  pengendalian, tindak lanjut, verifikasi, dan tarik tindak lanjut menjadi
  rencana peningkatan. Status siklus: direncanakan, berjalan, dievaluasi, selesai.
- **AMI**: periode dan lingkup audit (prodi, unit kerja, standar), auditor
  (termasuk ketua auditor), jadwal tugas audit, instrumen penilaian dengan
  jawaban sesuai/sebagian/tidak sesuai/tidak berlaku dan bobot, temuan audit
  (mayor/minor/observasi), tindakan koreksi, verifikasi ketua auditor yang
  otomatis menutup temuan bila semua tindakan diterima, serta riwayat temuan.
- **RTM**: jadwal, agenda, peserta, notulen, lampiran, keputusan/tindak lanjut
  dengan penanggung jawab, tenggat, dan status. Tersedia cetak PDF dan ekspor CSV.
- **Akreditasi**: riwayat lebih dari satu per prodi dan institusi, berkas SK,
  status data, peringatan aman/segera/kritis/kedaluwarsa, daftar prodi dengan
  status terbaru, serta persiapan reakreditasi berupa daftar Borang/LED dan
  butir penilaian pemenuhan (ada/tidak, lampiran, catatan) dengan persentase
  kelengkapan.
- **Dasbor SPMI** dan **Laporan Mutu**: ringkasan standar, dokumen, siklus,
  temuan, akreditasi, jadwal audit, dan RTM; laporan capaian, temuan, dan
  akreditasi dalam PDF, CSV, dan XLSX.
- **Hak akses**: `super_admin` dan `admin_spmi` mengelola penuh seluruh modul
  SPMI & AMI. Peran admin lain hanya dapat melihat (read-only). Dosen dan
  mahasiswa mendapat halaman **Informasi Mutu** dan ditolak (403) di halaman
  admin SPMI. Menu SPMI & AMI hanya muncul untuk peran yang berhak.
- **Data contoh**: 8 SNP beserta indikator, 6 dokumen mutu, 1 siklus PPEPP
  berjalan, 2 periode AMI dengan auditor/jadwal/instrumen/temuan/tindakan,
  1 RTM dengan tindak lanjut, riwayat akreditasi, borang/LED, dan butir
  penilaian. Pengaturan sistem diisi nama **STMIK AL-FATH** bila masih default.

Panduan singkat pemakaian per role ada di [docs/PANDUAN-PENGGUNA.md](docs/PANDUAN-PENGGUNA.md).

## Modul SPMI & AMI fleksibel (potongan 9)

- **Master Data Mutu** (`spmi.master.index`): CRUD acuan untuk kelompok standar
  (8 SNP Dikti + kategori lama), peringkat dan lembaga akreditasi, jenis/status
  dokumen, kategori/status temuan, pilihan jawaban checklist AMI beserta nilai,
  jenis borang/LED, status akreditasi, dan status alur lain. Setiap data punya
  urutan, aktif/nonaktif, catatan, dan dasar hukum. Enum lama di model membaca
  master lebih dulu dengan fallback aman; data lama di-backfill oleh migrasi.
- **Rujukan aturan**: kolom `dasar_hukum` (teks bebas) di standar, indikator,
  dokumen, instrumen AMI, borang, akreditasi prodi/institusi, checklist, dan
  master data. Tampil di form, daftar/detail, serta PDF laporan capaian dan
  akreditasi.
- **Templat Mutu** (`spmi.templat.index`): 6 templat bawaan (8 SNP Dikti +
  indikator, checklist AMI generik, kerangka borang IAPS 5.1 dan IAPT 4.1,
  peringkat akreditasi terbaru, lembaga BAN-PT + LAM umum). Tombol **Muat
  templat** menambah data yang belum ada dan melewati yang sudah ada tanpa
  menimpa, lalu melaporkan jumlah ditambah/dilewati. Admin dapat menyimpan
  templat dari data standar/checklist sendiri, membuat templat manual (JSON),
  dan menghapus templat.
- **Checklist AMI** (`ami.checklist.index`): butir pertanyaan bebas per
  standar/indikator dengan jenis jawaban pilihan (dari master), skala, angka,
  atau teks; bobot, wajib bukti, urutan, aktif, dan dasar hukum. Butir dapat
  disimpan di bank atau periode, disalin antar periode, dan diambil dari
  templat. Instrumen AMI lama tetap berjalan.
- **Impor & Ekspor Mutu** (`spmi.impor.index`): unduh templat dan ekspor data
  standar+indikator, checklist, borang, dan master acuan dalam XLSX, CSV, dan
  JSON (OpenSpout). Impor memvalidasi per baris dan menampilkan laporan
  berhasil/gagal beserta alasan tiap baris.
- **Ekspor Ringkas SPMI**: CSV/JSON berisi institusi, standar, dokumen, siklus,
  AMI, akreditasi, checklist, dan master acuan untuk pelaporan internal serta
  persiapan sinkronisasi. Ini belum merupakan API resmi PDDikti.
- **Hak akses**: `super_admin` dan `admin_spmi` mengelola; peran admin lain
  hanya membaca; dosen dan mahasiswa tetap 403 di halaman admin SPMI.
- **Data contoh**: master acuan awal, 6 templat bawaan, 4 butir checklist AMI
  pada periode aktif, dan rujukan aturan pada data SPMI/akreditasi contoh.

## Hak akses

| Peran | Dasbor | Lihat master data | Ubah master data |
| --- | --- | --- | --- |
| `super_admin` | Ya | Ya | Ya |
| `admin_akademik` | Ya | Ya | Ya |
| `admin_keuangan` | Ya | Tidak | Tidak (modul keuangan penuh) |
| `admin_sdm` | Ya | Ya | Ya (modul SDM penuh) |
| `pustakawan` | Ya | Tidak | Tidak (modul perpustakaan penuh) |
| `admin_umum` | Ya | Tidak | Tidak (inventaris, surat, pengumuman) |
| `admin_pmb` | Ya | Tidak | Tidak (modul PMB dan akreditasi penuh) |
| `admin_spmi` | Ya | Tidak | Tidak (modul SPMI, AMI, dan akreditasi penuh) |
| `operator_prodi` | Ya | Ya | Tidak |
| `dosen` | Ya | Tidak | Tidak |
| `mahasiswa` | Ya | Tidak | Tidak |

Semua peran internal dapat melihat menu Akreditasi (read-only), sedangkan
`super_admin`, `admin_pmb`, dan `admin_spmi` dapat mengelola akreditasi.
Pengelolaan penuh SPMI & AMI hanya untuk `super_admin` dan `admin_spmi`; peran
admin lain read-only. Dosen dan mahasiswa hanya melihat halaman **Informasi
Mutu**. Pengelolaan PMB dan laporan PDDikti hanya untuk `super_admin` dan
`admin_pmb`. Halaman publik `/pmb` dan `/pmb/status` dapat diakses tanpa login.

## Akun demo

Kata sandi semua akun: `Kampus123!`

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

Akun dosen terhubung ke data dosen NIDN `0512038501` dan ke data pegawai dengan NIP yang sama.
Akun mahasiswa terhubung ke data mahasiswa NIM `2023TI001`.

Ganti kata sandi akun demo setelah aplikasi dipasang di server.

## Menjalankan secara lokal

Prasyarat: PHP 8.4+, Composer, MySQL 8, Node.js 20+ (hanya untuk membangun aset).

```bash
# 1. Dependensi PHP
composer install

# 2. Dependensi frontend dan build aset
npm install
npm run build

# 3. Siapkan environment
cp .env.example .env
php artisan key:generate
```

Sesuaikan `.env` untuk lokal:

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
```

Buat database `erp_kampus` di MySQL, lalu:

```bash
php artisan migrate:fresh --seed
php artisan serve
```

Buka `http://localhost:8000`.

Untuk pengembangan tampilan, jalankan `npm run dev` di terminal terpisah.

## Pengujian

```bash
php artisan test
```

Pengujian memakai SQLite in-memory (lihat `phpunit.xml`), jadi tidak perlu database terpisah.
Migrasi tetap kompatibel dengan MySQL 8.

## Struktur penting

| Lokasi | Isi |
| --- | --- |
| `app/Http/Controllers` | Controller halaman dan CRUD |
| `app/Http/Requests` | Validasi lewat FormRequest |
| `app/Models` | Model Eloquent dengan relasi dan soft delete |
| `database/migrations` | Skema tabel dengan foreign key |
| `database/seeders` | Data contoh Indonesia |
| `resources/views` | Tampilan Blade |
| `lang/id` | Pesan validasi dan autentikasi Bahasa Indonesia |
| `docs/DEPLOY-SHARED-HOSTING.md` | Panduan deploy cPanel |

## Aset frontend untuk hosting

Hasil build Vite disimpan di `public/build` dan ikut di-commit. Server tidak perlu
Node.js atau Vite. Setelah mengubah tampilan, jalankan `npm run build` lalu commit
folder `public/build`.

## Upload berkas

Disk `unggahan` di `config/filesystems.php` menyimpan berkas ke `public/uploads`.
Disk ini tidak memerlukan `php artisan storage:link`, cocok untuk shared hosting.
Lampiran PMB disimpan di `public/uploads/pmb/{tahun}`, scan surat di
`public/uploads/surat`. Pastikan folder `public/uploads` dapat ditulis.

## Belum termasuk

- Manajemen pengguna dan reset kata sandi lewat email
- Slip gaji, potongan pajak, BPJS, dan komponen penggajian lain (modul SDM
  hanya merekap honor mengajar)
- Impor XLSX untuk data akademik/SDM (impor tersebut masih CSV; modul SPMI & AMI sudah mendukung XLSX, CSV, dan JSON)
- Payment gateway otomatis (pembayaran masih dicatat manual oleh admin keuangan)
- Audit log
- Penjadwalan otomatis dan pengelolaan ruang terpusat
- Payment gateway PMB (biaya daftar ulang masih diverifikasi manual oleh admin PMB)
- Integrasi langsung ke API PDDikti (laporan berupa unduhan CSV; ekspor ringkas SPMI/AMI hanya untuk persiapan, belum API resmi)
- Antrean/notifikasi email otomatis untuk pengumuman atau tagihan

## Keputusan yang masih terbuka

Beberapa keputusan bisnis sengaja dibiarkan seperti sekarang sampai ada arahan
pemilik kampus: kuota pendaftar vs daya tampung lulus per prodi, persentase
cadangan PMB (20%), kata sandi awal akun mahasiswa (tanggal lahir `DDMMYYYY`),
peringatan akreditasi berjenjang, pembayaran daftar ulang manual oleh admin PMB,
serta format NIM dan nomor pendaftaran bawaan.
