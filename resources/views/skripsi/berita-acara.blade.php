@extends('layouts.cetak')

@section('judul', 'Berita Acara Sidang '.($mahasiswa?->nim ?? ''))

@section('konten')
    @include('partials.kop')
    <h1 class="mt-6 text-center text-lg font-bold uppercase">Berita Acara Sidang Skripsi</h1>
    <p class="mt-1 text-center text-sm text-slate-600">Nomor: {{ $skripsi->nomor_surat ?? 'BA/'.$skripsi->id.'/'.($skripsi->tahunAkademik?->tahun ?? now()->year) }}</p>

    <div class="mt-6 space-y-4 text-sm leading-relaxed">
        <p>Pada hari ini, {{ $skripsi->tanggal_sidang?->locale('id')->translatedFormat('l, d F Y') ?? '-' }} pukul {{ $skripsi->jam_sidang ?? '-' }} WIB di {{ $skripsi->ruang_sidang ?? '-' }}, telah dilaksanakan sidang skripsi:</p>

        <table class="ml-4 text-sm">
            <tr><td class="w-44 py-0.5">Nama Mahasiswa</td><td class="py-0.5">: <strong>{{ $mahasiswa?->nama ?? '-' }}</strong></td></tr>
            <tr><td class="py-0.5">NIM</td><td class="py-0.5">: {{ $mahasiswa?->nim ?? '-' }}</td></tr>
            <tr><td class="py-0.5">Program Studi</td><td class="py-0.5">: {{ $mahasiswa?->prodi?->nama ?? '-' }}</td></tr>
            <tr><td class="py-0.5">Judul Skripsi</td><td class="py-0.5">: {{ $skripsi->judul }}</td></tr>
        </table>

        <table class="mt-4 w-full border-collapse text-sm">
            <thead>
                <tr class="border-b border-slate-300 text-left">
                    <th class="py-1.5">Peran</th>
                    <th class="py-1.5">Nama Dosen</th>
                </tr>
            </thead>
            <tbody>
                <tr class="border-b border-slate-100"><td class="py-1.5">Pembimbing 1</td><td class="py-1.5">{{ $skripsi->pembimbing1?->nama ?? '-' }}</td></tr>
                @if ($skripsi->pembimbing2)
                    <tr class="border-b border-slate-100"><td class="py-1.5">Pembimbing 2</td><td class="py-1.5">{{ $skripsi->pembimbing2->nama }}</td></tr>
                @endif
                @if ($skripsi->penguji1)
                    <tr class="border-b border-slate-100"><td class="py-1.5">Penguji 1</td><td class="py-1.5">{{ $skripsi->penguji1->nama }}</td></tr>
                @endif
                @if ($skripsi->penguji2)
                    <tr class="border-b border-slate-100"><td class="py-1.5">Penguji 2</td><td class="py-1.5">{{ $skripsi->penguji2->nama }}</td></tr>
                @endif
                @if ($skripsi->penguji3)
                    <tr class="border-b border-slate-100"><td class="py-1.5">Penguji 3</td><td class="py-1.5">{{ $skripsi->penguji3->nama }}</td></tr>
                @endif
            </tbody>
        </table>

        <p>Hasil sidang: nilai akhir <strong>{{ $skripsi->nilai_akhir !== null ? number_format((float) $skripsi->nilai_akhir, 2, ',', '.') : '-' }}</strong>@if ($skripsi->nilai_huruf) dengan huruf mutu <strong>{{ $skripsi->nilai_huruf }}</strong>@endif.</p>
        @if ($skripsi->catatan)
            <p>Catatan: {{ $skripsi->catatan }}</p>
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
            <p>{{ $skripsi->tanggal_sidang?->locale('id')->translatedFormat('d F Y') ?? now()->locale('id')->translatedFormat('d F Y') }}</p>
            <p>Ketua Sidang / Penguji</p>
            <div class="h-16"></div>
            <p class="font-semibold underline">{{ $skripsi->penguji1?->nama ?? ($skripsi->pembimbing1?->nama ?? 'Biro Akademik') }}</p>
        </div>
    </div>
@endsection
