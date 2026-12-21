<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Templat Dokumen Cetak dan PDF
    |--------------------------------------------------------------------------
    |
    | Pilihan templat dipakai oleh semua surat, laporan, kuitansi, dan invoice.
    | Semua warna dan font bersifat lokal. Tidak ada aset dari CDN.
    |
    */

    'templat_surat' => [
        'klasik_resmi' => [
            'label' => 'Klasik Resmi Berkops',
            'deskripsi' => 'Kop surat simetris, garis ganda, judul rata tengah, dan tanda tangan konvensional.',
        ],
        'modern_minimalis' => [
            'label' => 'Modern Minimalis',
            'deskripsi' => 'Kop rata kiri dengan bilah aksen, judul tegas, dan tata letak lega.',
        ],
        'elegan_bingkai' => [
            'label' => 'Elegan Berbingkai',
            'deskripsi' => 'Bingkai ganda dengan sudut aksen, tipografi serif, dan nuansa dokumen resmi.',
        ],
    ],

    'templat_keuangan' => [
        'klasik_kotak' => [
            'label' => 'Klasik Kotak Kwitansi',
            'deskripsi' => 'Kotak kwitansi berbingkai dengan blok keterangan, area terbilang, dan tanda tangan.',
        ],
        'modern_tabel' => [
            'label' => 'Modern Tabel',
            'deskripsi' => 'Rincian berbentuk tabel rapi dengan ringkasan total dan blok pembayaran modern.',
        ],
        'elegan_bingkai' => [
            'label' => 'Elegan Berbingkai',
            'deskripsi' => 'Bingkai ganda, tipografi serif, dan aksen warna pada nomor serta total.',
        ],
    ],

    'aksen' => [
        'tema' => [
            'label' => 'Ikuti Tema Aplikasi',
            'primer' => null,
            'gelap' => null,
            'lembut' => null,
            'garis' => null,
            'emas' => '#B8874B',
        ],
        'hijau_hutan' => [
            'label' => 'Hijau Hutan',
            'primer' => '#234B39',
            'gelap' => '#153024',
            'lembut' => '#F0F5F0',
            'garis' => '#C5D9CA',
            'emas' => '#B8874B',
        ],
        'biru_navy' => [
            'label' => 'Biru Navy',
            'primer' => '#1F3A56',
            'gelap' => '#102435',
            'lembut' => '#EEF3F8',
            'garis' => '#C2D5E6',
            'emas' => '#B08A5A',
        ],
        'marun' => [
            'label' => 'Marun',
            'primer' => '#6B2737',
            'gelap' => '#3E131D',
            'lembut' => '#F9EFF0',
            'garis' => '#E8C5CA',
            'emas' => '#B8874B',
        ],
        'cokelat' => [
            'label' => 'Cokelat',
            'primer' => '#5A3D2B',
            'gelap' => '#352316',
            'lembut' => '#F8F2EB',
            'garis' => '#E1CBB5',
            'emas' => '#B8874B',
        ],
        'abu_netral' => [
            'label' => 'Abu Netral',
            'primer' => '#334155',
            'gelap' => '#1E293B',
            'lembut' => '#F1F5F9',
            'garis' => '#CBD5E1',
            'emas' => '#9A7B4F',
        ],
    ],

    'default_aksen' => 'hijau_hutan',

    'footer_bawaan' => 'Dokumen resmi diterbitkan secara elektronik oleh sistem informasi kampus.',

    'pembayaran' => [
        'catatan' => 'Pembayaran paling lambat pada tanggal jatuh tempo. Cantumkan nomor tagihan pada berita transfer.',
        'rekening' => 'Rekening resmi kampus',
        'qris_nanti' => 'Area QRIS',
    ],

];
