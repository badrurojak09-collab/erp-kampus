@extends('layouts.cetak')

@section('judul', 'KHS '.$mahasiswa->nim)

@section('konten')
    <h1 class="text-center text-lg font-bold uppercase">Kartu Hasil Studi</h1>
    <p class="text-center text-sm text-slate-600">{{ config('app.name') }}</p>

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
