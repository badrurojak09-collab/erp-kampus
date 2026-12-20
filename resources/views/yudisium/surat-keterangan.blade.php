@extends('layouts.cetak')

@section('judul', 'Surat Keterangan Lulus '.($mahasiswa?->nim ?? ''))

@section('konten')
    @include('partials.kop')
    <h1 class="mt-6 text-center text-lg font-bold uppercase">Surat Keterangan Lulus Yudisium</h1>
    <p class="mt-1 text-center text-sm text-slate-600">Nomor: {{ $yudisium->nomor_sk ?: 'SK/'.$yudisium->id.'/'.($yudisium->tahunAkademik?->tahun ?? now()->year) }}</p>

    <div class="mt-8 space-y-4 text-sm leading-relaxed">
        <p>Yang bertanda tangan di bawah ini menerangkan bahwa:</p>
        <table class="ml-6 text-sm">
            <tr><td class="w-44 py-0.5">Nama</td><td class="py-0.5">: <strong>{{ $mahasiswa?->nama ?? '-' }}</strong></td></tr>
            <tr><td class="py-0.5">NIM</td><td class="py-0.5">: {{ $mahasiswa?->nim ?? '-' }}</td></tr>
            <tr><td class="py-0.5">Program Studi</td><td class="py-0.5">: {{ $mahasiswa?->prodi?->nama ?? '-' }}</td></tr>
            @if ($mahasiswa?->prodi?->fakultas)
                <tr><td class="py-0.5">Fakultas</td><td class="py-0.5">: {{ $mahasiswa->prodi->fakultas->nama }}</td></tr>
            @endif
            <tr><td class="py-0.5">IPK</td><td class="py-0.5">: {{ $ipk === null ? '-' : number_format($ipk, 2, ',', '.') }}</td></tr>
            <tr><td class="py-0.5">Total SKS</td><td class="py-0.5">: {{ $sksLulus }}</td></tr>
            <tr><td class="py-0.5">Predikat</td><td class="py-0.5">: {{ $predikat ?? $yudisium->gelar ?? '-' }}</td></tr>
        </table>

        <p>telah dinyatakan <strong>LULUS YUDISIUM</strong> pada periode {{ $yudisium->periode }} tanggal {{ $yudisium->tanggal_yudisium?->locale('id')->translatedFormat('d F Y') ?? '-' }}.</p>
        @if ($yudisium->nomor_ijazah)
            <p>Ijazah diterbitkan dengan nomor <strong>{{ $yudisium->nomor_ijazah }}</strong> tanggal {{ $yudisium->tanggal_ijazah?->locale('id')->translatedFormat('d F Y') ?? '-' }}.</p>
        @endif
        <p>Surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.</p>
    </div>

    <div class="mt-10 flex flex-wrap items-end justify-between gap-6 text-sm">
        <div class="text-xs text-slate-600">
            @if ($qrDataUri)
                <p class="mb-1 font-medium text-slate-800">Verifikasi keaslian dokumen</p>
                <img src="{{ $qrDataUri }}" alt="QR verifikasi" width="110" height="110" class="h-24 w-24">
                <p class="mt-1 max-w-xs break-all text-[9px]">{{ $verifikasiUrl }}</p>
            @endif
        </div>
        <div class="text-center">
            <p>{{ $yudisium->tanggal_yudisium?->locale('id')->translatedFormat('d F Y') ?? now()->locale('id')->translatedFormat('d F Y') }}</p>
            <p>Pimpinan {{ \App\Models\PengaturanSistem::aktif()->nama_institusi }}</p>
            <div class="h-20"></div>
            <p class="font-semibold underline">Biro Akademik dan Kemahasiswaan</p>
        </div>
    </div>
@endsection
