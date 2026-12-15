<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Identitas Institusi
    |--------------------------------------------------------------------------
    |
    | Nilai awal pengaturan sistem. Setelah halaman Pengaturan Sistem disimpan,
    | nilai di tabel pengaturan_sistem yang dipakai di kop surat, judul halaman,
    | dan halaman cetak.
    |
    */

    'nama_institusi' => 'ERP Kampus',
    'jenis_perguruan_tinggi' => 'universitas',

    'jenis' => [
        'universitas' => 'Universitas',
        'sekolah_tinggi' => 'Sekolah Tinggi',
        'politeknik' => 'Politeknik',
        'akademi' => 'Akademi',
    ],

    'alamat' => 'Jl. Pendidikan No. 1, Bandung',
    'telepon' => '022-000000',
    'email' => 'info@kampus.test',

    // Default format NIM dan denda perpustakaan untuk instalasi baru.
    'format_nim' => '{tahun}{kode_prodi}{urut}',
    'denda_perpustakaan' => 1000,

];
