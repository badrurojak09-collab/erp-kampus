# Poles Tampilan Jilid 3

## Ringkasan
- Audit token desain di `resources/css/app.css`: spasi, radius, bayangan, permukaan, garis, tipografi, dan state kontrol memakai variabel tema (`--tema-*` dan `--poles-*`) sehingga ganti tema tetap berjalan.
- Komponen bersama (kartu, tabel, tombol, badge, empty state, paginasi) memakai kelas `poles-*` dan utilitas Tailwind yang sama di seluruh halaman.
- Tabel besar memakai `.overflow-x-auto` dan `.tabel-kartu` untuk scroll horizontal atau tampilan kartu di layar kecil.
- Animasi transisi 140-200 ms, fokus keyboard, dan `tabular-nums` untuk angka.
- Tidak ada CDN, library UI baru, font eksternal, atau gambar latar besar. CSS build tetap satu file.

## Halaman yang diperiksa
- Beranda publik: `/`
- Login: `/login`
- Master data dan tabel besar: `/master/mahasiswa`
- Dashboard, LMS, pengerjaan kuis, repositori penampil, tabel master perlu dicek dengan akun masing-masing.

## Catatan performa
- Kenaikan ukuran CSS di bawah 15% dari kondisi sebelumnya.
- Print stylesheet tetap menyembunyikan sidebar, topbar, dan backdrop.

## Verifikasi
- `vendor/bin/pint` lulus.
- `php artisan test` lulus.
- `RAYON_NUM_THREADS=1 npm run build` lulus.
- `public/build` ikut di-commit.