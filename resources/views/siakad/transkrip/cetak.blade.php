@extends('layouts.cetak')

@section('judul', 'Transkrip '.$mahasiswa->nim)

@section('konten')
    @include('partials.kop')
    <h1 class="mt-6 text-center text-lg font-bold uppercase">Transkrip Akademik</h1>

    <div class="mt-6">
        @include('siakad.khs._identitas')
    </div>

    <div class="mt-4">
        @include('siakad.khs._tabel', ['tampilkanIps' => true])
    </div>

    <div class="mt-6 rounded-lg border border-slate-300 px-4 py-3 text-sm">
        <p>IPK Akhir: <strong>{{ $ipk === null ? '-' : number_format($ipk, 2, ',', '.') }}</strong></p>
        <p>Total SKS Lulus: <strong>{{ $sksLulus }}</strong></p>
        <p>Predikat Kelulusan: <strong>{{ $predikat ?? 'Belum ditentukan' }}</strong></p>
    </div>

    <p class="mt-8 text-xs text-slate-500">Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB.</p>
@endsection
