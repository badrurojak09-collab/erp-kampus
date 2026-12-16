@extends('layouts.app')

@section('judul', 'Kartu Hasil Studi')

@section('konten')
    @include('siakad.khs._identitas')

    <div class="mt-4 flex flex-wrap justify-end gap-2">
        <a href="{{ auth()->user()->isMahasiswa() ? route('khs.cetak') : route('khs.mahasiswa.cetak', $mahasiswa) }}"
           class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700" target="_blank">
            Cetak KHS
        </a>
        <a href="{{ auth()->user()->isMahasiswa() ? route('khs.pdf') : route('khs.mahasiswa.pdf', $mahasiswa) }}"
           class="rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-100">
            Unduh PDF
        </a>
    </div>

    @include('siakad.khs._tabel', ['tampilkanIps' => true])
@endsection
