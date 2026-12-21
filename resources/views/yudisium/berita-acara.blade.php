@extends('layouts.cetak')

@section('judul', 'Berita Acara Yudisium '.($mahasiswa?->nim ?? ''))

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $sistem->dokumenConfig();
        $kota = $sistem->alamat ? trim(explode(',', $sistem->alamat)[count(explode(',', $sistem->alamat)) - 1]) : 'Bandung';
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>Berita Acara Yudisium</h1>
        <p class="judul-nomor">Periode {{ $yudisium->periode }} &middot; {{ $yudisium->tahunAkademik?->label }}</p>
    </div>

    <div class="isi">
        <p>Berdasarkan hasil rapat yudisium tanggal {{ $yudisium->tanggal_yudisium?->locale('id')->translatedFormat('d F Y') ?? '-' }}, mahasiswa berikut dinyatakan lulus yudisium:</p>
        <table class="tabel-identitas" style="margin-left:14px">
            <tr><td class="label">Nama</td><td class="titik">:</td><td><strong>{{ $mahasiswa?->nama ?? '-' }}</strong></td></tr>
            <tr><td class="label">NIM</td><td class="titik">:</td><td>{{ $mahasiswa?->nim ?? '-' }}</td></tr>
            <tr><td class="label">Program Studi</td><td class="titik">:</td><td>{{ $mahasiswa?->prodi?->nama ?? '-' }}</td></tr>
            <tr><td class="label">IPK</td><td class="titik">:</td><td><strong>{{ $ipk === null ? '-' : number_format($ipk, 2, ',', '.') }}</strong></td></tr>
            <tr><td class="label">Total SKS Lulus</td><td class="titik">:</td><td>{{ $sksLulus }}</td></tr>
            <tr><td class="label">Gelar / Predikat</td><td class="titik">:</td><td>{{ $yudisium->gelar ?? $predikat ?? '-' }}</td></tr>
            <tr><td class="label">Nomor Ijazah</td><td class="titik">:</td><td>{{ $yudisium->nomor_ijazah ?? '-' }}</td></tr>
            <tr><td class="label">Nomor SK</td><td class="titik">:</td><td>{{ $yudisium->nomor_sk ?? '-' }}</td></tr>
        </table>
        @if ($yudisium->catatan)
            <div class="kotak"><strong>Catatan:</strong> {{ $yudisium->catatan }}</div>
        @endif
    </div>

    @php
        $penandatangan = [[
            'tempat_tanggal' => $kota.', '.($yudisium->tanggal_yudisium?->locale('id')->translatedFormat('d F Y') ?? now()->locale('id')->translatedFormat('d F Y')),
            'jabatan' => 'Ketua Yudisium',
            'nama' => 'Biro Akademik dan Kemahasiswaan',
        ]];
    @endphp
    @include('partials.ttd', ['qrDataUri' => $qrDataUri ?? null, 'verifikasiUrl' => $verifikasiUrl ?? null, 'penandatangan' => $penandatangan, 'labelQr' => 'Verifikasi keaslian berita acara'])
@endsection
