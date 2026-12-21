@extends('layouts.cetak')

@section('judul', 'Transkrip '.$mahasiswa->nim)

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $sistem->dokumenConfig();
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>Transkrip Akademik</h1>
        <p class="judul-keterangan">Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB</p>
    </div>

    @include('siakad.khs._identitas-cetak')

    @include('siakad.khs._tabel-cetak', ['tampilkanIps' => true])

    <div class="kotak kotak-tegas" style="margin-top:10px">
        <table class="tabel-identitas" style="margin:0">
            <tr><td class="label" style="width:28%">IPK Akhir</td><td class="titik">:</td><td><strong>{{ $ipk === null ? '-' : number_format($ipk, 2, ',', '.') }}</strong></td></tr>
            <tr><td class="label">Total SKS Lulus</td><td class="titik">:</td><td><strong>{{ $sksLulus }}</strong></td></tr>
            <tr><td class="label">Predikat Kelulusan</td><td class="titik">:</td><td><strong>{{ $predikat ?? 'Belum ditentukan' }}</strong></td></tr>
        </table>
    </div>
@endsection
