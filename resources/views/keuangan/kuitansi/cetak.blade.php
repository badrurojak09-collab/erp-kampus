@extends('layouts.cetak')

@section('judul', 'Kuitansi '.$kuitansi->nomor)

@section('konten')
    <h1 class="text-center text-lg font-bold uppercase">Kuitansi Pembayaran</h1>
    <p class="text-center text-sm text-slate-600">{{ config('app.name') }}</p>

    <div class="mt-8">
        @include('keuangan.kuitansi._isi', ['kuitansi' => $kuitansi])
    </div>

    <p class="mt-10 text-xs text-slate-500">
        Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB.
    </p>
@endsection
