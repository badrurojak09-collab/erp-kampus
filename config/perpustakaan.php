<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Nilai Awal Pengaturan Perpustakaan
    |--------------------------------------------------------------------------
    |
    | Nilai ini hanya dipakai saat baris pengaturan pertama dibuat. Setelah itu
    | pustakawan dapat mengubah denda per hari, batas pinjam, dan lama pinjam
    | lewat menu Perpustakaan > Pengaturan.
    |
    */

    'denda_per_hari' => 1000,
    'denda_maksimal' => 50000,
    'maks_pinjam' => 3,
    'lama_pinjam_hari' => 7,
    'maks_perpanjangan' => 2,
    'blokir_denda_melebihi' => 50000,
    'blokir_terlambat_hari' => 14,
    'batas_ambil_reservasi_hari' => 3,

];
