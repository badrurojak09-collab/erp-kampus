@extends('layouts.cetak')

@section('judul', 'Bukti Pengajuan Pindahan '.$pindahan->nama)

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $dokumen ?? $sistem->dokumenConfig();
        $kota = $sistem->alamat ? trim(explode(',', $sistem->alamat)[count(explode(',', $sistem->alamat)) - 1]) : 'Bandung';
        $tanggalCetak = ($pindahan->created_at ?? now())->locale('id')->translatedFormat('d F Y');
        $nomorPengajuan = 'PND-'.str_pad((string) $pindahan->id, 4, '0', STR_PAD_LEFT);
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>Bukti Pengajuan Pindahan Mahasiswa</h1>
        <p class="judul-nomor">Nomor Pengajuan: {{ $nomorPengajuan }}</p>
        <p class="judul-keterangan">Tanggal Pengajuan: {{ $tanggalCetak }} &middot; Status: {{ $pindahan->label_status }}</p>
    </div>

    <h2 class="bagian-judul">A. Identitas Calon Mahasiswa</h2>
    <table class="tabel-identitas">
        <tr><td class="label">Nama Lengkap</td><td class="titik">:</td><td><strong>{{ $pindahan->nama }}</strong></td></tr>
        <tr><td class="label">NIK</td><td class="titik">:</td><td>{{ $pindahan->nik }}</td></tr>
        <tr><td class="label">NISN</td><td class="titik">:</td><td>{{ $pindahan->nisn }}</td></tr>
        <tr><td class="label">Jenis Kelamin</td><td class="titik">:</td><td>{{ \App\Models\MahasiswaPindahan::JENIS_KELAMIN[$pindahan->jenis_kelamin] ?? $pindahan->jenis_kelamin }}</td></tr>
        <tr><td class="label">Tanggal Lahir</td><td class="titik">:</td><td>{{ $pindahan->tanggal_lahir?->locale('id')->translatedFormat('d F Y') ?? '-' }}</td></tr>
        <tr><td class="label">Nomor HP</td><td class="titik">:</td><td>{{ $pindahan->no_hp }}</td></tr>
        <tr><td class="label">Email</td><td class="titik">:</td><td>{{ $pindahan->email }}</td></tr>
        <tr><td class="label">Alamat</td><td class="titik">:</td><td>{{ $pindahan->alamat }}</td></tr>
    </table>

    <h2 class="bagian-judul">B. Asal Perguruan Tinggi</h2>
    <table class="tabel-identitas">
        <tr><td class="label">Perguruan Tinggi Asal</td><td class="titik">:</td><td><strong>{{ $pindahan->perguruan_tinggi_asal }}</strong></td></tr>
        <tr><td class="label">Program Studi Asal</td><td class="titik">:</td><td>{{ $pindahan->prodi_asal }} ({{ $pindahan->jenjang_asal }})</td></tr>
        <tr><td class="label">NIM Asal</td><td class="titik">:</td><td>{{ $pindahan->nim_asal }}</td></tr>
        <tr><td class="label">Semester Asal</td><td class="titik">:</td><td>{{ $pindahan->semester_asal }}</td></tr>
        <tr><td class="label">IPK Asal</td><td class="titik">:</td><td>{{ number_format((float) $pindahan->ipk_asal, 2, ',', '.') }}</td></tr>
        <tr><td class="label">Akreditasi Prodi Asal</td><td class="titik">:</td><td>{{ $pindahan->akreditasi_prodi_asal ?: '-' }}</td></tr>
    </table>

    <h2 class="bagian-judul">C. Tujuan Pindah</h2>
    <table class="tabel-identitas">
        <tr><td class="label">Program Studi Tujuan</td><td class="titik">:</td><td><strong>{{ $pindahan->prodi?->nama ?? '-' }}</strong> ({{ $pindahan->prodi?->jenjang ?? '-' }})</td></tr>
        <tr><td class="label">Fakultas</td><td class="titik">:</td><td>{{ $pindahan->prodi?->fakultas?->nama ?? '-' }}</td></tr>
        <tr><td class="label">Angkatan</td><td class="titik">:</td><td>{{ $pindahan->angkatan }}</td></tr>
        <tr><td class="label">Tahun Akademik Masuk</td><td class="titik">:</td><td>{{ $pindahan->tahunAkademik?->label ?? '-' }}</td></tr>
        <tr><td class="label">Alasan Pindah</td><td class="titik">:</td><td>{{ $pindahan->alasan_pindah }}</td></tr>
    </table>

    <h2 class="bagian-judul">D. Kelengkapan Berkas</h2>
    <table class="tabel-identitas">
        <tr><td class="label">Transkrip Nilai</td><td class="titik">:</td><td>{{ $pindahan->transkrip ? 'Tersedia' : 'Belum diunggah' }}</td></tr>
        <tr><td class="label">Surat Pindah</td><td class="titik">:</td><td>{{ $pindahan->surat_pindah ? 'Tersedia' : 'Belum diunggah' }}</td></tr>
        <tr><td class="label">Akreditasi Prodi Asal</td><td class="titik">:</td><td>{{ $pindahan->akreditasi ? 'Tersedia' : 'Tidak diunggah (opsional)' }}</td></tr>
        @if ($pindahan->nomor_sk)
            <tr><td class="label">Nomor SK</td><td class="titik">:</td><td>{{ $pindahan->nomor_sk }}</td></tr>
        @endif
        @if ($pindahan->tanggal_sk)
            <tr><td class="label">Tanggal SK</td><td class="titik">:</td><td>{{ $pindahan->tanggal_sk->locale('id')->translatedFormat('d F Y') }}</td></tr>
        @endif
        @if ($pindahan->mahasiswa)
            <tr><td class="label">NIM Baru</td><td class="titik">:</td><td><strong>{{ $pindahan->mahasiswa->nim }}</strong></td></tr>
        @endif
    </table>

    <div class="kotak kotak-tegas" style="margin-top:10px">
        Dokumen ini merupakan bukti pengajuan pindahan yang dicetak dari sistem informasi akademik.
        Status pengajuan saat dokumen dicetak: <strong>{{ $pindahan->label_status }}</strong>.
    </div>

    @php
        $penandatangan = [[
            'tempat_tanggal' => $kota.', '.now()->locale('id')->translatedFormat('d F Y'),
            'jabatan' => 'Pemohon',
            'nama' => $pindahan->nama,
            'keterangan' => 'NIM asal '.$pindahan->nim_asal,
        ]];
    @endphp
    @include('partials.ttd', ['penandatangan' => $penandatangan])
@endsection
