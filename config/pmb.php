<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Seleksi PMB
    |--------------------------------------------------------------------------
    |
    | Skor akhir = skor rapor x bobot rapor / 100 + skor tes x bobot tes / 100.
    | Nilai ini hanya dipakai saat baris pengaturan PMB pertama dibuat. Setelah
    | itu admin PMB dapat mengubah bobot, periode daftar ulang, dan biaya daftar
    | ulang lewat menu PMB > Pengaturan.
    |
    */

    'bobot_rapor' => 40,
    'bobot_tes' => 60,

    // Persentase kuota cadangan per prodi. Minimal 1 orang bila kuota > 0.
    'cadangan_persen' => 20,

    /*
    |--------------------------------------------------------------------------
    | Berkas Pendaftaran
    |--------------------------------------------------------------------------
    */

    'batas_berkas_kb' => 2048,
    'mime_berkas' => 'pdf,jpg,jpeg,png',

    /*
    |--------------------------------------------------------------------------
    | Penomoran
    |--------------------------------------------------------------------------
    */

    'format_nomor' => 'PMB-{tahun}-{gelombang}-{urut}',
    'digit_urut_nomor' => 4,
    'format_nim' => '{tahun}{kode_prodi}{urut}',
    'digit_urut_nim' => 3,

    /*
    |--------------------------------------------------------------------------
    | Akreditasi
    |--------------------------------------------------------------------------
    */

    // Akreditasi prodi ditandai "segera berakhir" bila habis dalam sekian bulan.
    'akreditasi_peringatan_bulan' => 6,

];
