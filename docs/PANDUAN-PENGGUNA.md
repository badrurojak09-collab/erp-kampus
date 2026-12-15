# Panduan Singkat Pengguna ERP Kampus

Panduan ini merangkum tugas utama tiap peran. Semua menu tampil di sidebar sesuai
hak akses. Kata sandi demo: `Kampus123!` (ganti setelah instalasi).

## Super Admin

- **Pengaturan Sistem**: isi nama institusi, jenis perguruan tinggi, alamat,
  telepon, email, logo, format NIM, tahun akademik aktif, dan default denda
  perpustakaan. Identitas ini dipakai di judul halaman, kop cetak, dan halaman login.
- **Master Data**: kelola fakultas (opsional), program studi, tahun akademik,
  mahasiswa, dosen, dan mata kuliah.
- **Impor Data**: unduh templat CSV, isi, lalu unggah untuk mahasiswa, dosen, atau
  mata kuliah. Baris yang salah dilaporkan per baris tanpa membatalkan baris lain.
- **Backup Database**: klik **Buat Backup Sekarang** untuk arsip `.sql.gz`, lalu
  **Unduh** bila perlu menyimpan salinan di luar server. Backup harian otomatis
  diatur lewat cron cPanel (lihat panduan deploy).
- Semua menu modul lain juga dapat dibuka untuk pemantauan.

## Admin Akademik

- Kelola master data akademik dan **Impor Data** CSV.
- Kurikulum, kelas kuliah, persetujuan/pemantauan KRS, pengaturan bobot nilai.
- Akreditasi prodi dan institusi (juga bisa diubah admin PMB).

## Admin Keuangan

- Jenis tagihan, tarif, beasiswa, generate tagihan, verifikasi pembayaran,
  tunggakan & blokir KRS, dan kuitansi.
- **Laporan Keuangan**: filter periode/prodi/jenis, lalu **Cetak / PDF** atau
  ekspor CSV penerimaan, pembayaran, dan tunggakan.

## Admin SDM

- Unit kerja, jabatan, data pegawai, presensi harian, cuti, dan honor mengajar.
- **Honor Mengajar**: rekap per semester/bulan, **Ekspor CSV**, dan **Cetak / PDF**.
- **Presensi**: rekap bulanan dengan **Ekspor CSV**.
- **Data Pegawai**: **Ekspor CSV** daftar pegawai.
- Fakultas opsional di form unit kerja hanya muncul bila data fakultas sudah ada.

## Admin PMB

- Gelombang, jalur masuk, data pendaftar, seleksi, pengaturan PMB, dan laporan
  PDDikti (CSV).
- Daftar ulang: verifikasi pembayaran agar sistem membuat NIM dan akun mahasiswa.
- Halaman publik `/pmb` untuk pendaftaran dan `/pmb/status` untuk cek status/daftar ulang.

## Operator Prodi

- Melihat master data dan mengelola data prodinya sendiri.
- Melihat dan mengekspor daftar mahasiswa/pegawai, laporan keuangan, honor, dan
  presensi yang dibatasi ke prodinya.

## Pustakawan

- Data buku, anggota, peminjaman/pengembalian, dan pengaturan perpustakaan
  (denda default mengikuti Pengaturan Sistem bila belum diubah).

## Admin Umum

- Inventaris aset, surat masuk/keluar, template surat keterangan (cetak browser),
  dan pengumuman.

## Dosen

- Dasbor menampilkan kelas diampu, jadwal hari ini, dan honor mengajar.
- Kelas kuliah, absensi, nilai, persetujuan KRS bimbingan, presensi/cuti/honor
  milik sendiri.

## Mahasiswa

- Dasbor menampilkan jadwal hari ini, status KRS, tagihan belum lunas, dan pengumuman.
- KRS, KHS (cetak), transkrip (cetak), tagihan, dan kuitansi milik sendiri.

## Catatan Umum

- Tombol **Cetak / PDF** membuka halaman siap cetak; gunakan menu cetak browser
  atau **Simpan sebagai PDF**.
- Ekspor CSV dapat dibuka dengan Excel/LibreOffice; pemisah kolom titik koma (`;`).
- Semua penghapusan data penting meminta konfirmasi terlebih dahulu.
