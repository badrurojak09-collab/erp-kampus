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

    /*
    | Daftar modul yang dikirim ke Feeder. Kunci array adalah nama modul yang
    | dipakai di aplikasi. Ubah label/keterangan bebas tanpa mengubah kode.
    */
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
    | - Ambil token: act=<metode.token> dengan username dan password.
    | - Panggil method: act=<nama method>, token, lalu parameter method.
    | - Balasan sukses: {"error_code":0,"data":...}. Balasan gagal: error_code
    |   bukan 0 dan error_desc berisi pesan asli Feeder.
    |
    | Bila versi Feeder kampus berbeda, cukup sesuaikan nama method di bawah.
    | kunci_id dipakai untuk membaca ID dari balasan insert/update.
    */
    'metode' => [
        'token' => 'GetToken',
        'tes_koneksi' => 'GetProdi',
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

    /*
    | Nama field payload yang dikirim ke Feeder per modul.
    | Kunci kiri = nama kolom/logika lokal di aplikasi.
    | Nilai kanan = nama parameter yang diminta API Feeder.
    | Ubah nilai kanan di sini bila versi Feeder kampus memakai nama berbeda.
    */
    'field' => [
        'prodi' => [
            'kode_prodi' => 'kode_program_studi',
            'nama' => 'nama_program_studi',
            'jenjang' => 'id_jenjang_pendidikan',
            'status' => 'status',
        ],
        'mahasiswa' => [
            'nim' => 'nim',
            'nama' => 'nama_mahasiswa',
            'jenis_kelamin' => 'jenis_kelamin',
            'tanggal_lahir' => 'tanggal_lahir',
            'prodi' => 'id_prodi',
            'angkatan' => 'angkatan',
            'email' => 'email',
            'no_hp' => 'telepon',
            'status' => 'status_mahasiswa',
        ],
        'dosen' => [
            'nidn' => 'nidn',
            'nama' => 'nama_dosen',
            'email' => 'email',
            'tanggal_lahir' => 'tanggal_lahir',
            'prodi' => 'id_prodi',
            'status' => 'status',
        ],
        'mata_kuliah' => [
            'kode' => 'kode_mata_kuliah',
            'nama' => 'nama_mata_kuliah',
            'sks' => 'sks_mata_kuliah',
            'prodi' => 'id_prodi',
        ],
        'kelas' => [
            'mata_kuliah' => 'id_mata_kuliah',
            'tahun_akademik' => 'id_semester',
            'dosen' => 'id_dosen',
            'kode_kelas' => 'kode_kelas',
            'nama_kelas' => 'nama_kelas',
            'kuota' => 'kuota',
        ],
        'krs' => [
            'mahasiswa' => 'id_mahasiswa',
            'kelas' => 'id_kelas_kuliah',
            'tahun_akademik' => 'id_semester',
            'status' => 'status',
        ],
        'nilai' => [
            'kelas' => 'id_kelas_kuliah',
            'mahasiswa' => 'id_mahasiswa',
            'tahun_akademik' => 'id_semester',
            'nilai_angka' => 'nilai_angka',
            'nilai_huruf' => 'nilai_huruf',
            'nilai_indeks' => 'nilai_indeks',
        ],
        'lulusan' => [
            'mahasiswa' => 'id_mahasiswa',
            'prodi' => 'id_prodi',
            'tanggal_lulus' => 'tanggal_lulus',
        ],
    ],

    /*
    | Pemetaan status mahasiswa lokal ke kode status Feeder.
    */
    'status_mahasiswa' => [
        'aktif' => 'A',
        'cuti' => 'C',
        'lulus' => 'L',
        'doa' => 'D',
    ],

    /*
    | Aturan pemeriksaan data sebelum sinkron (preflight).
    | - nik_panjang: jumlah digit NIK yang benar.
    | - sks_min / sks_max: rentang SKS mata kuliah yang dianggap wajar.
    | - maks_temuan: batas baris temuan yang ditampilkan per kategori.
    */
    'preflight' => [
        'nik_panjang' => 15,
        'sks_min' => 1,
        'sks_max' => 6,
        'maks_temuan' => 500,
    ],
];
