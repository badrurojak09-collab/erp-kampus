@extends('layouts.cetak')

@section('judul', 'KHS '.$mahasiswa->nim)

@section('konten')
    @include('partials.kop')
    <h1 class="mt-6 text-center text-lg font-bold uppercase">Kartu Hasil Studi</h1>

    <div class="mt-6">
        @include('siakad.khs._identitas')
    </div>

    <div class="mt-4">
        @include('siakad.khs._tabel', ['tampilkanIps' => true])
    </div>

    <p class="mt-8 text-xs text-slate-500">
        Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB.
    </p>
@endsection
