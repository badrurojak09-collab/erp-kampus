<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Folder Backup Database
    |--------------------------------------------------------------------------
    |
    | Folder tujuan arsip backup (.sql.gz). Bisa diarahkan ke luar web root
    | lewat BACKUP_PATH di .env, pastikan folder dapat ditulis oleh PHP.
    |
    */

    'path' => env('BACKUP_PATH') ?: storage_path('backups'),

    // Hapus arsip yang lebih tua dari jumlah hari ini saat backup berikutnya.
    // Isi 0 untuk menyimpan semua arsip.
    'retensi_hari' => (int) env('BACKUP_RETENSI_HARI', 30),

];
