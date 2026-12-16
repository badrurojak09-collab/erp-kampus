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
        <a href="{{ auth()->user()->isMahasiswa() ? route('transkrip.pdf') : route('transkrip.mahasiswa.pdf', $mahasiswa) }}"
           class="rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-100">
            Unduh PDF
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
