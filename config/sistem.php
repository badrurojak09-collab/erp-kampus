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

    /*
    |--------------------------------------------------------------------------
    | Default Konten Landing Page
    |--------------------------------------------------------------------------
    |
    | Dipakai bila bagian konten website belum diisi oleh admin. Penanda :nama
    | diganti dengan nama institusi.
    |
    */

    'konten' => [
        'tagline' => 'Membangun generasi unggul dan berdaya saing',
        'sambutan' => 'Selamat datang di :nama. Kami berkomitmen menyelenggarakan pendidikan yang bermutu, inklusif, dan relevan dengan kebutuhan masyarakat.',
        'visi' => 'Menjadi perguruan tinggi unggul yang menghasilkan lulusan berkompeten dan berakhlak mulia.',
        'misi' => "Menyelenggarakan pendidikan yang bermutu dan relevan.\nMengembangkan penelitian dan pengabdian kepada masyarakat.\nMembentuk lulusan yang berkarakter dan siap kerja.",
        'sejarah' => ':nama hadir untuk melayani kebutuhan pendidikan tinggi masyarakat. Sejak awal, kami terus mengembangkan layanan akademik dan kemahasiswaan yang terbuka bagi seluruh lapisan masyarakat.',
        'keunggulan' => [
            'Dosen berpengalaman di bidangnya',
            'Kurikulum relevan dengan kebutuhan dunia kerja',
            'Layanan akademik terintegrasi dalam satu sistem',
        ],
    ],

];
