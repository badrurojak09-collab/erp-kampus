@extends('layouts.cetak')

@section('judul', 'Surat Keputusan Pindah '.$pindahan->nama)

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $dokumen ?? $sistem->dokumenConfig();
        $kota = $sistem->alamat ? trim(explode(',', $sistem->alamat)[count(explode(',', $sistem->alamat)) - 1]) : 'Bandung';
        $tanggalSk = ($pindahan->tanggal_sk ?? now())->locale('id')->translatedFormat('d F Y');
        $prodiTujuan = $pindahan->prodi;
        $ketuaNama = trim((string) ($prodiTujuan?->ketua_prodi_nama ?? ''));
        $ketuaGelar = trim(ltrim((string) ($prodiTujuan?->ketua_prodi_gelar ?? ''), ', '));
        if ($ketuaNama !== '' && $ketuaGelar !== '' && ! str_ends_with(mb_strtolower($ketuaNama), mb_strtolower($ketuaGelar))) {
            $ketuaNama .= ', '.$ketuaGelar;
        }
        $ketuaNidn = trim((string) ($prodiTujuan?->ketua_prodi_nidn ?? ''));
        $nimBaru = $pindahan->mahasiswa?->nim ?? '-';
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>Surat Keputusan Pindah Mahasiswa</h1>
        <p class="judul-nomor">Nomor: {{ $pindahan->nomor_sk ?? '-' }}</p>
        <p class="judul-keterangan">Ditetapkan {{ $tanggalSk }}</p>
    </div>

    <p class="paragraf">
        Yang bertanda tangan di bawah ini Ketua Program Studi {{ $prodiTujuan?->nama ?? '-' }}
        {{ $sistem->nama_institusi }} menerangkan bahwa permohonan pindah mahasiswa berikut telah <strong>DISETUJUI</strong>:
    </p>

    <table class="tabel-identitas">
        <tr><td class="label">Nama Lengkap</td><td class="titik">:</td><td><strong>{{ $pindahan->nama }}</strong></td></tr>
        <tr><td class="label">NIK</td><td class="titik">:</td><td>{{ $pindahan->nik }}</td></tr>
        <tr><td class="label">NISN</td><td class="titik">:</td><td>{{ $pindahan->nisn }}</td></tr>
        <tr><td class="label">Jenis Kelamin</td><td class="titik">:</td><td>{{ \App\Models\MahasiswaPindahan::JENIS_KELAMIN[$pindahan->jenis_kelamin] ?? $pindahan->jenis_kelamin }}</td></tr>
        <tr><td class="label">Tanggal Lahir</td><td class="titik">:</td><td>{{ $pindahan->tanggal_lahir?->locale('id')->translatedFormat('d F Y') ?? '-' }}</td></tr>
        <tr><td class="label">Perguruan Tinggi Asal</td><td class="titik">:</td><td><strong>{{ $pindahan->perguruan_tinggi_asal }}</strong></td></tr>
        <tr><td class="label">Program Studi Asal</td><td class="titik">:</td><td>{{ $pindahan->prodi_asal }} ({{ $pindahan->jenjang_asal }})</td></tr>
        <tr><td class="label">NIM Asal</td><td class="titik">:</td><td>{{ $pindahan->nim_asal }}</td></tr>
        <tr><td class="label">Semester / IPK Asal</td><td class="titik">:</td><td>Semester {{ $pindahan->semester_asal }} &middot; IPK {{ number_format((float) $pindahan->ipk_asal, 2, ',', '.') }}</td></tr>
        <tr><td class="label">Program Studi Tujuan</td><td class="titik">:</td><td><strong>{{ $prodiTujuan?->nama ?? '-' }}</strong> ({{ $prodiTujuan?->jenjang ?? '-' }})</td></tr>
        <tr><td class="label">Fakultas</td><td class="titik">:</td><td>{{ $prodiTujuan?->fakultas?->nama ?? '-' }}</td></tr>
        <tr><td class="label">Angkatan</td><td class="titik">:</td><td>{{ $pindahan->angkatan }}</td></tr>
        <tr><td class="label">Tahun Akademik Masuk</td><td class="titik">:</td><td>{{ $pindahan->tahunAkademik?->label ?? '-' }}</td></tr>
        <tr><td class="label">NIM Baru</td><td class="titik">:</td><td><strong>{{ $nimBaru }}</strong></td></tr>
    </table>

    <p class="paragraf">
        Yang bersangkutan diterima sebagai mahasiswa pindahan di Program Studi {{ $prodiTujuan?->nama ?? '-' }}
        dengan NIM baru <strong>{{ $nimBaru }}</strong>. NIM asal <strong>{{ $pindahan->nim_asal }}</strong>
        tetap tercatat pada arsip pengajuan pindahan dan tidak menggantikan NIM baru.
    </p>

    <p class="paragraf">
        Demikian surat keputusan ini dibuat untuk dipergunakan sebagaimana mestinya.
    </p>

    @php
        $penandatangan = [[
            'tempat_tanggal' => $kota.', '.$tanggalSk,
            'jabatan' => $ketuaNama !== ''
                ? 'Ketua Program Studi '.($prodiTujuan?->nama ?? '')
                : 'Pimpinan '.$sistem->nama_institusi,
            'nama' => $ketuaNama !== '' ? $ketuaNama : 'Biro Akademik dan Kemahasiswaan',
            'keterangan' => $ketuaNama !== ''
                ? ($ketuaNidn !== '' ? 'NIDN '.$ketuaNidn : $sistem->nama_institusi)
                : $sistem->label_jenis,
        ]];
    @endphp
    @include('partials.ttd', ['penandatangan' => $penandatangan])
@endsection
