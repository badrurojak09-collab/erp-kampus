<?php

namespace Database\Seeders\Demo;

use Random\Engine\Mt19937;
use Random\Randomizer;

class DemoNamaGenerator
{
    private Randomizer $rng;

    private array $depanLaki = [
        'Adi', 'Agus', 'Ahmad', 'Andi', 'Arief', 'Budi', 'Cahyo', 'Dedi', 'Deni', 'Dimas',
        'Eko', 'Fajar', 'Galih', 'Hendra', 'Irfan', 'Joko', 'Kurniawan', 'Lukman', 'Mulyadi', 'Nanang',
        'Oka', 'Prasetyo', 'Rizky', 'Sigit', 'Teguh', 'Umar', 'Wahyu', 'Yudi', 'Zainal', 'Arif',
        'Bayu', 'Candra', 'Dwi', 'Eka', 'Fikri', 'Gilang', 'Heri', 'Ivan', 'Jaya', 'Khoirul',
        'Lutfi', 'Maman', 'Nanda', 'Oki', 'Panji', 'Rian', 'Sandi', 'Toni', 'Ujang', 'Yusuf',
        'Zaki', 'Agung', 'Bagus', 'Catur', 'Darmawan', 'Edi', 'Feri', 'Gunawan', 'Hari', 'Iwan',
    ];

    private array $depanPerempuan = [
        'Ani', 'Bunga', 'Citra', 'Dewi', 'Eka', 'Fitri', 'Gita', 'Hesti', 'Indah', 'Juariyah',
        'Kartika', 'Lestari', 'Maya', 'Nadia', 'Oktavia', 'Putri', 'Rina', 'Sari', 'Tuti', 'Utami',
        'Vina', 'Wulan', 'Yuni', 'Zahra', 'Amelia', 'Bella', 'Cindy', 'Diana', 'Elsa', 'Fani',
        'Gina', 'Hana', 'Irma', 'Jihan', 'Kiki', 'Lina', 'Mega', 'Nina', 'Ola', 'Puspita',
        'Qonita', 'Rani', 'Sinta', 'Tia', 'Umi', 'Vera', 'Wati', 'Yulia', 'Zulfa', 'Ayu',
        'Bintang', 'Cantika', 'Dinda', 'Evi', 'Farah', 'Ghea', 'Hilda', 'Intan', 'Juwita', 'Kania',
    ];

    private array $belakang = [
        'Santoso', 'Wijaya', 'Pratama', 'Saputra', 'Hidayat', 'Nugroho', 'Kusuma', 'Setiawan', 'Wibowo', 'Permana',
        'Firmansyah', 'Ramadhan', 'Maulana', 'Hakim', 'Abdullah', 'Rahman', 'Ismail', 'Syahputra', 'Lubis', 'Siregar',
        'Nasution', 'Simanjuntak', 'Situmorang', 'Tampubolon', 'Harahap', 'Pane', 'Ginting', 'Karo', 'Sembiring', 'Tarigan',
        'Sinaga', 'Hutabarat', 'Manurung', 'Siahaan', 'Pasaribu', 'Silalahi', 'Nainggolan', 'Purba', 'Sagala', 'Damanik',
        'Hasibuan', 'Ritonga', 'Lubis', 'Batubara', 'Tanoto', 'Salim', 'Wijaya', 'Gunawan', 'Susanto', 'Hartono',
        'Kurniawan', 'Purnomo', 'Wahyudi', 'Suryanto', 'Budiman', 'Saputro', 'Prasetyo', 'Utomo', 'Sulistyo', 'Handoko',
    ];

    private array $namaTerpakai = [];

    public function __construct(int $seed = 20261227)
    {
        $this->rng = new Randomizer(new Mt19937($seed));
    }

    public function depan(string $jk): string
    {
        $daftar = $jk === 'L' ? $this->depanLaki : $this->depanPerempuan;

        return $daftar[$this->rng->getInt(0, count($daftar) - 1)];
    }

    public function belakang(): string
    {
        return $this->belakang[$this->rng->getInt(0, count($this->belakang) - 1)];
    }

    public function nama(string $jk): string
    {
        for ($t = 0; $t < 20; $t++) {
            $nama = $this->depan($jk).' '.$this->belakang();
            if (! isset($this->namaTerpakai[$nama])) {
                $this->namaTerpakai[$nama] = true;

                return $nama;
            }
        }

        $nama = $this->depan($jk).' '.$this->belakang();

        return $nama.' '.$this->rng->getInt(1, 9999);
    }

    public function namaOrtu(string $jk): string
    {
        // Tidak dilacak agar tidak menguras daftar nama utama.
        $depan = $jk === 'L'
            ? $this->depanLaki[$this->rng->getInt(0, count($this->depanLaki) - 1)]
            : $this->depanPerempuan[$this->rng->getInt(0, count($this->depanPerempuan) - 1)];

        return $depan.' '.$this->belakang[$this->rng->getInt(0, count($this->belakang) - 1)];
    }
}
