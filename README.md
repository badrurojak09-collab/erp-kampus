# ERP Kampus

Aplikasi ERP kampus untuk kampus di Indonesia. Potongan ini berisi fondasi aplikasi
dan master data akademik.

- Laravel 13 (PHP 8.3+)
- Blade + Tailwind CSS 4
- MySQL 8
- Peran memakai `spatie/laravel-permission`
- Siap untuk shared hosting cPanel tanpa Redis, Horizon, Octane, websocket, Docker,
  atau worker permanen

Panduan deploy ada di [docs/DEPLOY-SHARED-HOSTING.md](docs/DEPLOY-SHARED-HOSTING.md).

## Fitur potongan ini

1. Login, logout, dan ubah kata sandi.
2. Peran: `super_admin`, `admin_akademik`, `operator_prodi`, `dosen`, `mahasiswa`.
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

## Hak akses

| Peran | Dasbor | Lihat master data | Ubah master data |
| --- | --- | --- | --- |
| `super_admin` | Ya | Ya | Ya |
| `admin_akademik` | Ya | Ya | Ya |
| `operator_prodi` | Ya | Ya | Tidak |
| `dosen` | Ya | Tidak | Tidak |
| `mahasiswa` | Ya | Tidak | Tidak |

## Akun demo

Kata sandi semua akun: `Kampus123!`

| Peran | Email |
| --- | --- |
| Super Admin | `superadmin@kampus.test` |
| Admin Akademik | `admin.akademik@kampus.test` |
| Operator Prodi | `operator.prodi@kampus.test` |
| Dosen | `dosen@kampus.test` |
| Mahasiswa | `mahasiswa@kampus.test` |

Akun dosen terhubung ke data dosen NIDN `0512038501`.
Akun mahasiswa terhubung ke data mahasiswa NIM `2023TI001`.

Ganti kata sandi akun demo setelah aplikasi dipasang di server.

## Menjalankan secara lokal

Prasyarat: PHP 8.3+, Composer, MySQL 8, Node.js 20+ (hanya untuk membangun aset).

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

## Belum termasuk di potongan ini

- Manajemen pengguna dan reset kata sandi lewat email
- KRS, jadwal kuliah, nilai, dan keuangan
- Import/export Excel
- Audit log
- Modul lain di luar master data
