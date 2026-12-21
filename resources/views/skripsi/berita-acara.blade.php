@extends('layouts.cetak')

@section('judul', 'Berita Acara Sidang '.($mahasiswa?->nim ?? ''))

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $sistem->dokumenConfig();
        $kota = $sistem->alamat ? trim(explode(',', $sistem->alamat)[count(explode(',', $sistem->alamat)) - 1]) : 'Bandung';
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>Berita Acara Sidang Skripsi</h1>
        <p class="judul-nomor">Nomor: {{ $skripsi->nomor_surat ?? 'BA/'.$skripsi->id.'/'.($skripsi->tahunAkademik?->tahun ?? now()->year) }}</p>
    </div>

    <div class="isi">
        <p>Pada hari ini, {{ $skripsi->tanggal_sidang?->locale('id')->translatedFormat('l, d F Y') ?? '-' }} pukul {{ $skripsi->jam_sidang ?? '-' }} WIB di {{ $skripsi->ruang_sidang ?? '-' }}, telah dilaksanakan sidang skripsi:</p>

        <table class="tabel-identitas" style="margin-left:14px">
            <tr><td class="label">Nama Mahasiswa</td><td class="titik">:</td><td><strong>{{ $mahasiswa?->nama ?? '-' }}</strong></td></tr>
            <tr><td class="label">NIM</td><td class="titik">:</td><td>{{ $mahasiswa?->nim ?? '-' }}</td></tr>
            <tr><td class="label">Program Studi</td><td class="titik">:</td><td>{{ $mahasiswa?->prodi?->nama ?? '-' }}</td></tr>
            <tr><td class="label">Judul Skripsi</td><td class="titik">:</td><td>{{ $skripsi->judul }}</td></tr>
        </table>

        <h2 class="bagian-judul">Tim Penguji dan Pembimbing</h2>
        <table class="tabel-data">
            <thead>
                <tr><th style="width:30%">Peran</th><th>Nama Dosen</th></tr>
            </thead>
            <tbody>
                <tr><td>Pembimbing 1</td><td>{{ $skripsi->pembimbing1?->nama ?? '-' }}</td></tr>
                @if ($skripsi->pembimbing2)
                    <tr><td>Pembimbing 2</td><td>{{ $skripsi->pembimbing2->nama }}</td></tr>
                @endif
                @if ($skripsi->penguji1)
                    <tr><td>Penguji 1</td><td>{{ $skripsi->penguji1->nama }}</td></tr>
                @endif
                @if ($skripsi->penguji2)
                    <tr><td>Penguji 2</td><td>{{ $skripsi->penguji2->nama }}</td></tr>
                @endif
                @if ($skripsi->penguji3)
                    <tr><td>Penguji 3</td><td>{{ $skripsi->penguji3->nama }}</td></tr>
                @endif
            </tbody>
        </table>

        <div class="kotak kotak-tegas">
            Hasil sidang: nilai akhir <strong>{{ $skripsi->nilai_akhir !== null ? number_format((float) $skripsi->nilai_akhir, 2, ',', '.') : '-' }}</strong>@if ($skripsi->nilai_huruf) dengan huruf mutu <strong>{{ $skripsi->nilai_huruf }}</strong>@endif.
        </div>
        @if ($skripsi->catatan)
            <div class="kotak"><strong>Catatan:</strong> {{ $skripsi->catatan }}</div>
        @endif
    </div>

    @php
        $penandatangan = [[
            'tempat_tanggal' => $kota.', '.($skripsi->tanggal_sidang?->locale('id')->translatedFormat('d F Y') ?? now()->locale('id')->translatedFormat('d F Y')),
            'jabatan' => 'Ketua Sidang / Penguji',
            'nama' => $skripsi->penguji1?->nama ?? ($skripsi->pembimbing1?->nama ?? 'Biro Akademik'),
        ]];
    @endphp
    @include('partials.ttd', ['qrDataUri' => $qrDataUri ?? null, 'verifikasiUrl' => $verifikasiUrl ?? null, 'penandatangan' => $penandatangan, 'labelQr' => 'Verifikasi keaslian berita acara'])
@endsection
