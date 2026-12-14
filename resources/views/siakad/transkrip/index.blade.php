@extends('layouts.app')

@section('judul', 'Transkrip Akademik')

@section('konten')
    @include('siakad.khs._identitas')

    <div class="mt-4 flex flex-wrap justify-end gap-2">
        <a href="{{ auth()->user()->isMahasiswa() ? route('transkrip.cetak') : route('transkrip.mahasiswa.cetak', $mahasiswa) }}"
           target="_blank"
           class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
            Cetak Transkrip
        </a>
    </div>

    <div class="mt-4 rounded-lg border border-slate-200 bg-white px-5 py-4 text-sm text-slate-600 shadow-sm">
        Predikat kelulusan saat ini:
        <strong class="text-slate-900">{{ $predikat ?? 'Belum ditentukan' }}</strong>
        @if ($ipk !== null)
            (IPK {{ number_format($ipk, 2, ',', '.') }})
        @endif
    </div>

    @include('siakad.khs._tabel', ['tampilkanIps' => true])
@endsection
