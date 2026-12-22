@extends('layouts.publik')

@php
    $perpus = \App\Models\PengaturanSistem::aktif()->perpustakaanConfig();
@endphp

@section('judul', 'OPAC · '.$perpus['nama_perpustakaan'])

@section('konten')
    <div class="space-y-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-indigo-700">Katalog Publik (OPAC)</p>
            <h1 class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">{{ $perpus['nama_perpustakaan'] }}</h1>
            <p class="mt-1 text-sm text-slate-600">Cari koleksi buku berdasarkan judul, pengarang, ISBN, kategori klasifikasi, dan cek ketersediaan eksemplar secara langsung.</p>
        </div>

        @include('perpustakaan.katalog._daftar', ['publik' => true])
    </div>
@endsection
