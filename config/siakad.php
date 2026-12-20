<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Batas SKS Maksimal per Semester
    |--------------------------------------------------------------------------
    |
    | Diurutkan dari IPK tertinggi. Aturan pertama yang cocok dipakai.
    | Bila mahasiswa belum punya IPK (semester pertama), batas tertinggi dipakai.
    |
    */

    'batas_sks' => [
        ['min_ipk' => 3.00, 'sks' => 24],
        ['min_ipk' => 2.50, 'sks' => 21],
        ['min_ipk' => 2.00, 'sks' => 18],
        ['min_ipk' => 0.00, 'sks' => 15],
    ],

    /*
    |--------------------------------------------------------------------------
    | Predikat Kelulusan
    |--------------------------------------------------------------------------
    */

    'predikat' => [
        ['min_ipk' => 3.51, 'label' => 'Dengan Pujian (Cumlaude)'],
        ['min_ipk' => 3.01, 'label' => 'Sangat Memuaskan'],
        ['min_ipk' => 2.76, 'label' => 'Memuaskan'],
        ['min_ipk' => 0.00, 'label' => 'Cukup'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Syarat Minimal SKS Kelulusan Yudisium
    |--------------------------------------------------------------------------
    */

    'sks_kelulusan' => (int) env('SKS_KELULUSAN', 144),

    /*
    |--------------------------------------------------------------------------
    | Jumlah Pertemuan per Semester
    |--------------------------------------------------------------------------
    */

    'pertemuan_maksimal' => 16,

];
