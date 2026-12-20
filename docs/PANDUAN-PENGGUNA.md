# Panduan Singkat Pengguna ERP Kampus

Panduan ini merangkum tugas utama tiap peran. Semua menu tampil di sidebar sesuai
hak akses. Kata sandi demo: `Kampus123!` (ganti setelah instalasi).

## Super Admin

- **Pengaturan Sistem**: isi nama institusi, jenis perguruan tinggi, alamat,
  telepon, email, logo, format NIM, tahun akademik aktif, default denda
  perpustakaan, dan kehadiran minimal (%). Identitas ini dipakai di judul halaman, kop cetak, dan halaman login.
- **Master Data**: kelola fakultas (opsional), program studi, tahun akademik,
  mahasiswa, dosen, dan mata kuliah. Di form **Tahun Akademik** isi juga
  **Kalender Proses Akademik**: masa buka/tutup KRS, masa input nilai, dan
  tanggal pengesahan nilai (kunci otomatis). Tanggal proses tampil di kalender
  akademik. Kosongkan bila proses belum diatur (dianggap terbuka).
- **Impor Data**: unduh templat CSV, isi, lalu unggah untuk mahasiswa, dosen, atau
  mata kuliah. Baris yang salah dilaporkan per baris tanpa membatalkan baris lain.
- **Backup Database**: klik **Buat Backup Sekarang** untuk arsip `.sql.gz`, lalu
  **Unduh** bila perlu menyimpan salinan di luar server. Backup harian otomatis
  diatur lewat cron cPanel (lihat panduan deploy).
- Semua menu modul lain juga dapat dibuka untuk pemantauan.

## Admin Akademik

- Kelola master data akademik dan **Impor Data** CSV, termasuk **Kalender
  Proses Akademik** di form **Tahun Akademik** (masa KRS, masa input nilai,
  tanggal pengesahan nilai/kunci otomatis).
- Kurikulum, kelas kuliah, persetujuan/pemantauan KRS, dan pengaturan bobot
  nilai. Di **Pemantauan KRS** detail mahasiswa, admin akademik dapat **Buka
  Paksa Masa KRS** dengan alasan; override tercatat di log.
- **Pengaturan Nilai**: atur batas nilai, bobot IP, dan syarat kehadiran
  minimal (default 75%).
- **Cuti Akademik**: masukkan pengajuan atas nama mahasiswa, setujui/tolak,
  batalkan, atau proses **Aktif Kembali**. Persetujuan mengubah status mahasiswa
  menjadi cuti; cuti ganda pada periode/semester yang sama ditolak. Mahasiswa
  berstatus cuti/lulus/DO tidak dapat mengisi KRS.
- **Riwayat Status**: lihat semua perubahan status mahasiswa yang tercatat
  otomatis (tanggal mulai/selesai, alasan, nomor SK, pencatat).
- **Kelas Kuliah**: pantau status nilai (Draft, Menunggu pengesahan, Terkunci).
  Nilai yang diajukan dosen dapat disahkan dan dikunci dari halaman Nilai Kelas;
  setelah terkunci, perubahan hanya lewat **Revisi Nilai**.
- **Revisi Nilai**: setujui atau tolak permintaan revisi nilai. Nilai lama dan
  nilai baru, alasan, peminta, penyetuju, dan waktu tercatat di log audit.
- **Rekap Presensi** per kelas tersedia dari detail kelas/nilai: hadir, izin,
  sakit, alfa, total pertemuan, persentase, status aman/peringatan/tidak
  memenuhi, serta ekspor CSV/XLSX. Ambang kehadiran hanya menandai syarat ujian,
  tidak memblokir ujian.
- Akreditasi prodi dan institusi hanya bisa dilihat (read-only). Perubahan
  dilakukan oleh super admin, admin PMB, atau admin SPMI.
- Seluruh halaman SPMI & AMI (standar, dokumen, PPEPP, AMI, RTM, akreditasi,
  laporan) dapat dilihat untuk pemantauan; tombol ubah hanya untuk super admin
  dan admin SPMI.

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

## Admin SPMI & AMI

- **Dasbor SPMI**: ringkasan standar aktif, dokumen berlaku, siklus PPEPP
  berjalan, temuan AMI terbuka/selesai, akreditasi yang perlu perhatian, serta
  jadwal audit dan RTM mendatang.
- **Standar Mutu**: kelola standar, indikator, target, kategori, unit penanggung
  jawab, dan status aktif.
- **Dokumen Mutu**: unggah dan perbarui dokumen (kebijakan, manual, standar,
  SOP, renstra, laporan), atur status (draf/berlaku/revisi/kadaluarsa/arsip),
  unduh berkas, dan sinkronkan ke Google Drive bila diaktifkan.
- **Siklus PPEPP**: buat siklus per tahun akademik, tambah item standar,
  isi realisasi dan evaluasi, tindakan koreksi/pengendalian, verifikasi, lalu
  tarik tindak lanjut menjadi rencana peningkatan. Cetak PDF siklus tersedia.
- **AMI**: atur periode & lingkup, auditor, jadwal audit, instrumen penilaian,
  temuan audit, tindakan koreksi, dan verifikasi ketua auditor. Temuan otomatis
  selesai bila semua tindakan koreksi diterima; riwayat tercatat otomatis.
- **Laporan AMI**: rekap periode, temuan, dan skor kesesuaian dalam PDF/CSV/XLSX.
- **RTM**: jadwal, agenda, peserta, notulen, lampiran, keputusan/tindak lanjut,
  cetak PDF, dan ekspor CSV.
- **Akreditasi**: kelola riwayat akreditasi prodi dan institusi, berkas SK,
  status peringatan (aman, segera, kritis, kedaluwarsa), daftar prodi, serta
  persiapan reakreditasi berupa Borang/LED dan butir penilaian pemenuhan.
- **Laporan Mutu**: laporan capaian, temuan, dan akreditasi dalam PDF, CSV, dan XLSX.
- **Master Data Mutu**: kelola acuan yang dipakai seluruh modul SPMI & AMI
  (kelompok standar, peringkat/lembaga akreditasi, jenis dokumen, kategori
  temuan, pilihan jawaban checklist beserta nilai, jenis borang/LED, status
  akreditasi). Isi urutan, aktif/nonaktif, catatan, dan dasar hukum. Perubahan
  langsung dipakai di form dan label tanpa ubah kode.
- **Rujukan aturan**: isi kolom **Dasar Hukum / Rujukan** di standar, indikator,
  dokumen, instrumen AMI, borang, akreditasi, checklist, dan master data.
  Contoh: `Permendiktisaintek 39/2025`, `Pedoman SPMI 2026`, `IAPS 5.1`,
  `LAM-SAMA 4/2025`. Rujukan tampil di daftar/detail dan PDF laporan.
- **Templat Mutu**: pilih templat siap pakai lalu klik **Muat templat**.
  Data yang sudah ada tidak ditimpa; sistem melaporkan jumlah ditambah dan
  dilewati. Untuk checklist pilih periode tujuan (atau bank), untuk borang
  pilih prodi (atau institusi). Anda juga dapat menyimpan templat dari data
  standar/checklist kampus, membuat templat manual, dan menghapus templat.
- **Checklist AMI**: buat butir pertanyaan per standar/indikator dengan jenis
  jawaban pilihan (dari master), skala, angka, atau teks; atur bobot, wajib
  bukti, urutan, dan aktif. Salin butir antar periode atau ambil dari templat.
  Instrumen AMI lama tetap dapat dipakai.
- **Impor & Ekspor Mutu**: unduh templat XLSX/CSV/JSON, ekspor data standar,
  checklist, borang, dan master acuan, lalu unggah kembali. Hasil impor
  menampilkan jumlah berhasil/gagal dan alasan per baris. Tersedia juga
  **Ekspor Ringkas** CSV/JSON untuk pelaporan internal dan persiapan
  sinkronisasi (belum API resmi PDDikti).

Admin lain (misalnya admin akademik) dapat melihat menu Master Data Mutu,
Templat Mutu, Checklist AMI, dan Impor & Ekspor Mutu dalam mode baca saja.

## Admin PMB

- Gelombang, jalur masuk, data pendaftar, seleksi, pengaturan PMB, dan laporan
  PDDikti (CSV).
- Akreditasi prodi dan institusi (juga dapat dikelola admin SPMI dan super admin).
- Daftar ulang: verifikasi pembayaran agar sistem membuat NIM dan akun mahasiswa.
- Halaman publik `/pmb` untuk pendaftaran dan `/pmb/status` untuk cek status/daftar ulang.

## Operator Prodi

- Melihat master data dan mengelola data prodinya sendiri.
- Melihat dan mengekspor daftar mahasiswa/pegawai, laporan keuangan, honor, dan
  presensi yang dibatasi ke prodinya.
- **Cuti Akademik**, **Riwayat Status**, **Revisi Nilai**, dan **Rekap
  Presensi** kelas prodi: dapat melihat dan (untuk revisi nilai) memberi
  persetujuan/penolakan sebatas prodinya; persetujuan cuti tetap oleh admin
  akademik.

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
- **Nilai Kelas**: isi nilai di dalam masa input nilai, lalu **Ajukan Nilai**
  setelah semua nilai terisi. Setelah disahkan admin/operator prodi, nilai
  terkunci dan tidak dapat diubah langsung; ajukan perubahan lewat formulir
  **Ajukan Revisi Nilai** (nilai baru dan alasan).
- **Rekap Presensi** kelas yang diampu: lihat status aman/peringatan/tidak
  memenuhi terhadap ambang kehadiran, ekspor CSV/XLSX, dan peringatan di detail
  kelas.
- **Informasi Mutu**: melihat ringkasan standar, dokumen, dan akreditasi
  (halaman admin SPMI tidak dapat diakses).

## Mahasiswa

- Dasbor menampilkan jadwal hari ini, status KRS, tagihan belum lunas, dan pengumuman.
- KRS, KHS (cetak), transkrip (cetak), tagihan, dan kuitansi milik sendiri.
- KRS hanya dapat diisi/diajukan di dalam masa KRS dan saat berstatus aktif;
  di luar masa KRS atau saat cuti akan muncul pesan penolakan. Nilai kehadiran
  per kelas tampil sebagai penanda syarat ujian.
- **Cuti Akademik**: ajukan cuti, lihat status pengajuan milik sendiri, dan
  batalkan pengajuan yang masih berstatus diajukan.
- KHS dan transkrip hanya menghitung nilai yang sudah disahkan; nilai yang
  belum disahkan ditandai **Belum disahkan** dan tidak masuk IPS/IPK.
- **Informasi Mutu**: melihat informasi standar, dokumen, dan akreditasi
  (halaman admin SPMI tidak dapat diakses).

## Catatan Umum

- Tombol **Cetak / PDF** membuka halaman siap cetak; gunakan menu cetak browser
  atau **Simpan sebagai PDF**.
- Ekspor CSV dapat dibuka dengan Excel/LibreOffice; pemisah kolom titik koma (`;`).
- Semua penghapusan data penting meminta konfirmasi terlebih dahulu.
