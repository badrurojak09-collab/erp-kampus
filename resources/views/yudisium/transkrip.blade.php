@extends('layouts.cetak')

@section('judul', 'Transkrip Final '.($mahasiswa?->nim ?? ''))

@section('konten')
    @include('partials.kop')
    <h1 class="mt-6 text-center text-lg font-bold uppercase">Transkrip Nilai Akademik Final</h1>

    <div class="mt-4">
        @include('siakad.khs._identitas')
    </div>

    <div class="mt-2">
        @include('siakad.khs._tabel', ['tampilkanIps' => true])
    </div>

    <div class="mt-6 rounded-lg border border-slate-300 px-4 py-3 text-sm">
        <p>IPK Akhir: <strong>{{ $ipk === null ? '-' : number_format($ipk, 2, ',', '.') }}</strong></p>
        <p>Total SKS Lulus: <strong>{{ $sksLulus }}</strong></p>
        <p>Predikat Kelulusan: <strong>{{ $predikat ?? $yudisium->gelar ?? 'Belum ditentukan' }}</strong></p>
        <p>Nomor Ijazah: <strong>{{ $yudisium->nomor_ijazah ?? '-' }}</strong></p>
    </div>

    <div class="mt-8 flex flex-wrap items-end justify-between gap-6 text-xs text-slate-600">
        <div>
            @if ($qrDataUri)
                <p class="mb-1 font-medium text-slate-800">Verifikasi keaslian transkrip</p>
                <img src="{{ $qrDataUri }}" alt="QR verifikasi" width="100" height="100" class="h-24 w-24">
                <p class="mt-1 max-w-xs break-all text-[9px]">{{ $verifikasiUrl }}</p>
            @endif
        </div>
        <p>Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB.</p>
    </div>
@endsection
