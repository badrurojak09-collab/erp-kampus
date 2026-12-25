# Audit PDF

## Galeri Cetak PDF

Super admin dapat membuka `/galeri-cetak` dari menu Pengaturan Sistem. Halaman ini menampilkan pratinjau PDF dalam iframe setinggi 420px, dikelompokkan per modul, dengan badge jumlah halaman. Badge merah berarti dokumen pendek menjadi lebih dari satu halaman.

Filter template tersedia di kanan atas. Pilih template untuk melihat semua dokumen yang memakai template tersebut.

## Perintah Artisan

Jalankan:

```bash
php artisan pdf:audit
php artisan pdf:audit --template=elegan_bingkai
php artisan pdf:audit --json
```

Perintah merender semua dokumen contoh, lalu memeriksa:
- jumlah halaman
- footer resmi satu kali
- kop tanpa baris jenis institusi

Jika ada yang gagal, exit code bukan 0.

## Checklist dokumen cetak baru

1. Pakai `layouts.cetak` dan `partials.kop`.
2. Jangan pakai tinggi tetap atau min-height besar pada bingkai.
3. Bingkai harus membungkus konten dan tidak pecah ke halaman berikutnya.
4. Cek hasil di Galeri Cetak PDF.
5. Jalankan `php artisan pdf:audit`.