@extends('layouts.cetak')

@section('judul', 'Berita Acara Yudisium '.($mahasiswa?->nim ?? ''))

@section('konten')
    @include('partials.kop')
    <h1 class="mt-6 text-center text-lg font-bold uppercase">Berita Acara Yudisium</h1>
    <p class="mt-1 text-center text-sm text-slate-600">Periode {{ $yudisium->periode }} &middot; {{ $yudisium->tahunAkademik?->label }}</p>

    <div class="mt-8 space-y-4 text-sm leading-relaxed">
        <p>Berdasarkan hasil rapat yudisium tanggal {{ $yudisium->tanggal_yudisium?->locale('id')->translatedFormat('d F Y') ?? '-' }}, mahasiswa berikut dinyatakan lulus yudisium:</p>
        <table class="ml-4 text-sm">
            <tr><td class="w-44 py-0.5">Nama</td><td class="py-0.5">: <strong>{{ $mahasiswa?->nama ?? '-' }}</strong></td></tr>
            <tr><td class="py-0.5">NIM</td><td class="py-0.5">: {{ $mahasiswa?->nim ?? '-' }}</td></tr>
            <tr><td class="py-0.5">Program Studi</td><td class="py-0.5">: {{ $mahasiswa?->prodi?->nama ?? '-' }}</td></tr>
            <tr><td class="py-0.5">IPK</td><td class="py-0.5">: {{ $ipk === null ? '-' : number_format($ipk, 2, ',', '.') }}</td></tr>
            <tr><td class="py-0.5">Total SKS Lulus</td><td class="py-0.5">: {{ $sksLulus }}</td></tr>
            <tr><td class="py-0.5">Gelar / Predikat</td><td class="py-0.5">: {{ $yudisium->gelar ?? $predikat ?? '-' }}</td></tr>
            <tr><td class="py-0.5">Nomor Ijazah</td><td class="py-0.5">: {{ $yudisium->nomor_ijazah ?? '-' }}</td></tr>
            <tr><td class="py-0.5">Nomor SK</td><td class="py-0.5">: {{ $yudisium->nomor_sk ?? '-' }}</td></tr>
        </table>
        @if ($yudisium->catatan)
            <p>Catatan: {{ $yudisium->catatan }}</p>
        @endif
    </div>

    <div class="mt-10 flex flex-wrap items-end justify-between gap-6 text-sm">
        <div class="text-xs text-slate-600">
            @if ($qrDataUri)
                <p class="mb-1 font-medium text-slate-800">Verifikasi keaslian berita acara</p>
                <img src="{{ $qrDataUri }}" alt="QR verifikasi" width="110" height="110" class="h-24 w-24">
                <p class="mt-1 max-w-xs break-all text-[9px]">{{ $verifikasiUrl }}</p>
            @endif
        </div>
        <div class="text-center">
            <p>{{ $yudisium->tanggal_yudisium?->locale('id')->translatedFormat('d F Y') ?? now()->locale('id')->translatedFormat('d F Y') }}</p>
            <p>Ketua Yudisium</p>
            <div class="h-20"></div>
            <p class="font-semibold underline">Biro Akademik dan Kemahasiswaan</p>
        </div>
    </div>
@endsection
