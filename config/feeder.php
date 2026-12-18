<?php

return [
    /*
    | URL default hanya contoh. URL asli diisi per kampus di Pengaturan Sistem.
    */
    'default_url' => env('FEEDER_URL', 'http://localhost:8082/ws/live2.php'),

    'timeout' => (int) env('FEEDER_TIMEOUT', 30),

    /*
    | Jumlah item per modul untuk satu kali kirim. Sisa item dapat dilanjutkan
    | lewat tombol "Lanjutkan Sinkron", cocok untuk shared hosting.
    */
    'chunk' => (int) env('FEEDER_CHUNK', 25),

    'modul' => [
        'prodi' => ['label' => 'Program Studi', 'keterangan' => 'Kode, nama, dan jenjang program studi.'],
        'mahasiswa' => ['label' => 'Mahasiswa', 'keterangan' => 'NIM, nama, jenis kelamin, tanggal lahir, angkatan, prodi.'],
        'dosen' => ['label' => 'Dosen', 'keterangan' => 'NIDN, nama, email, tanggal lahir, prodi.'],
        'mata_kuliah' => ['label' => 'Mata Kuliah', 'keterangan' => 'Kode, nama, SKS, dan prodi mata kuliah.'],
        'kelas' => ['label' => 'Kelas Kuliah', 'keterangan' => 'Kelas per semester: mata kuliah, dosen, dan kode kelas.'],
        'krs' => ['label' => 'KRS', 'keterangan' => 'KRS yang sudah disetujui per kelas.'],
        'nilai' => ['label' => 'Nilai', 'keterangan' => 'Nilai akhir, huruf, dan indeks dari KRS yang disetujui.'],
        'lulusan' => ['label' => 'Lulusan', 'keterangan' => 'Mahasiswa berstatus lulus.'],
    ],

    /*
    | Asumsi Feeder 3.x (ws/live2.php, JSON POST):
    | - Ambil token: act=GetToken dengan username dan password.
    | - Panggil method: act=<nama method>, token, lalu parameter method.
    | - Balasan sukses: {"error_code":0,"data":...}. Balasan gagal: error_code
    |   bukan 0 dan error_desc berisi pesan asli Feeder.
    |
    | Bila versi Feeder kampus berbeda, cukup sesuaikan nama method di bawah.
    | kunci_id dipakai untuk membaca ID dari balasan insert/update.
    */
    'metode' => [
        'prodi' => [
            'insert' => 'InsertProdi',
            'update' => 'UpdateProdi',
            'get' => 'GetProdi',
            'kunci_lokal' => 'kode_prodi',
            'kunci_remote' => 'kode_program_studi',
            'kunci_id' => 'id_prodi',
        ],
        'mahasiswa' => [
            'insert' => 'InsertMahasiswa',
            'update' => 'UpdateMahasiswa',
            'get' => 'GetListMahasiswa',
            'kunci_lokal' => 'nim',
            'kunci_remote' => 'nim',
            'kunci_id' => 'id_mahasiswa',
        ],
        'dosen' => [
            'insert' => 'InsertDosen',
            'update' => 'UpdateDosen',
            'get' => 'GetListDosen',
            'kunci_lokal' => 'nidn',
            'kunci_remote' => 'nidn',
            'kunci_id' => 'id_dosen',
        ],
        'mata_kuliah' => [
            'insert' => 'InsertMataKuliah',
            'update' => 'UpdateMataKuliah',
            'get' => 'GetListMataKuliah',
            'kunci_lokal' => 'kode',
            'kunci_remote' => 'kode_mata_kuliah',
            'kunci_id' => 'id_mata_kuliah',
        ],
        'kelas' => [
            'insert' => 'InsertKelasKuliah',
            'update' => 'UpdateKelasKuliah',
            'get' => null,
            'kunci_lokal' => null,
            'kunci_remote' => null,
            'kunci_id' => 'id_kelas_kuliah',
        ],
        'krs' => [
            'insert' => 'InsertKrsMahasiswa',
            'update' => 'UpdateKrsMahasiswa',
            'get' => null,
            'kunci_lokal' => null,
            'kunci_remote' => null,
            'kunci_id' => 'id_krs',
        ],
        'nilai' => [
            'insert' => 'InsertNilaiPerkuliahanKelas',
            'update' => 'UpdateNilaiPerkuliahanKelas',
            'get' => null,
            'kunci_lokal' => null,
            'kunci_remote' => null,
            'kunci_id' => 'id_nilai',
        ],
        'lulusan' => [
            'insert' => 'InsertLulusan',
            'update' => 'UpdateLulusan',
            'get' => null,
            'kunci_lokal' => null,
            'kunci_remote' => null,
            'kunci_id' => 'id_lulusan',
        ],
    ],
];
