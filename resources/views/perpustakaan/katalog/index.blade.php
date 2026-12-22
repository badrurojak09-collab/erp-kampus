@extends('layouts.app')

@section('judul', 'Katalog Buku')

@section('konten')
    @include('perpustakaan.katalog._daftar', ['publik' => false])
@endsection
