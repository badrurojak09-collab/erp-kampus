@extends('layouts.cetak')

@section('judul', $judulSurat)

@section('konten')
    @php $sistem = \App\Models\PengaturanSistem::aktif(); @endphp
    @include('partials.kop', ['kopSistem' => $sistem])

    <div class="mt-8 text-center">
        <h1 class="text-lg font-bold uppercase underline">{{ $judulSurat }}</h1>
        @if ($nomorSurat)
            <p class="mt-1 text-sm">Nomor: {{ $nomorSurat }}</p>
        @endif
    </div>

    <div class="mt-8 space-y-4 text-sm leading-relaxed">
        <p>Yang bertanda tangan di bawah ini menerangkan bahwa:</p>
        <table class="ml-6 text-sm">
            <tr><td class="w-40 py-0.5">Nama</td><td class="py-0.5">: <strong>{{ $mahasiswa->nama }}</strong></td></tr>
            <tr><td class="py-0.5">NIM</td><td class="py-0.5">: {{ $mahasiswa->nim }}</td></tr>
            <tr><td class="py-0.5">Program Studi</td><td class="py-0.5">: {{ $mahasiswa->prodi?->nama }}</td></tr>
            @if ($mahasiswa->prodi?->fakultas)
                <tr><td class="py-0.5">Fakultas</td><td class="py-0.5">: {{ $mahasiswa->prodi->fakultas->nama }}</td></tr>
            @endif
            <tr><td class="py-0.5">Angkatan</td><td class="py-0.5">: {{ $mahasiswa->angkatan }}</td></tr>
        </table>

        @if ($jenis === 'aktif_kuliah')
            <p>adalah mahasiswa aktif pada semester ini{{ $tahunAkademik ? ' tahun akademik '.$tahunAkademik->label : '' }}.</p>
        @else
            <p>adalah mahasiswa yang telah menyelesaikan seluruh kewajiban akademik dan dinyatakan <strong>LULUS</strong>.</p>
            <table class="ml-6 text-sm">
                <tr><td class="w-40 py-0.5">IPK</td><td class="py-0.5">: {{ number_format($ipk, 2, ',', '.') }}</td></tr>
                <tr><td class="py-0.5">Total SKS Lulus</td><td class="py-0.5">: {{ $sksLulus }}</td></tr>
            </table>
        @endif

        <p>Demikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.</p>
    </div>

    <div class="mt-12 flex justify-end text-sm">
        <div class="text-center">
            <p>{{ $sistem->alamat ? trim(explode(',', $sistem->alamat)[count(explode(',', $sistem->alamat)) - 1]) : 'Bandung' }}, {{ $tanggalCetak->locale('id')->translatedFormat('d F Y') }}</p>
            <p>Pimpinan {{ $sistem->nama_institusi }}</p>
            <div class="h-20"></div>
            <p class="font-semibold underline">Biro Akademik dan Kemahasiswaan</p>
        </div>
    </div>
@endsection
