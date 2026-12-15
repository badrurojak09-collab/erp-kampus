@extends('layouts.cetak')

@section('judul', 'Kuitansi '.$kuitansi->nomor)

@section('konten')
    @include('partials.kop')
    <h1 class="mt-6 text-center text-lg font-bold uppercase">Kuitansi Pembayaran</h1>

    <div class="mt-8">
        @include('keuangan.kuitansi._isi', ['kuitansi' => $kuitansi])
    </div>

    <p class="mt-10 text-xs text-slate-500">
        Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB.
    </p>
@endsection
