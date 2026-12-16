@extends('layouts.cetak')

@section('judul', 'Surat '.($surat->nomor_surat ?? '-'))

@section('konten')
    @php $sistem = \App\Models\PengaturanSistem::aktif(); @endphp
    @include('partials.kop', ['kopSistem' => $sistem])

    <div class="mt-8 text-center">
        <h1 class="text-lg font-bold uppercase underline">{{ $surat->label_jenis_surat !== '-' ? $surat->label_jenis_surat : 'Surat Keterangan' }}</h1>
        <p class="mt-1 text-sm">Nomor: {{ $surat->nomor_surat ?? '-' }}</p>
    </div>

    <div class="mt-8 space-y-4 text-sm leading-relaxed">
        <p>Yang bertanda tangan di bawah ini menerangkan bahwa:</p>

        @if ($mahasiswa)
            <table class="ml-6 text-sm">
                <tr><td class="w-40 py-0.5">Nama</td><td class="py-0.5">: <strong>{{ $mahasiswa->nama }}</strong></td></tr>
                <tr><td class="py-0.5">NIM</td><td class="py-0.5">: {{ $mahasiswa->nim }}</td></tr>
                <tr><td class="py-0.5">Program Studi</td><td class="py-0.5">: {{ $mahasiswa->prodi?->nama }}</td></tr>
                @if ($mahasiswa->prodi?->fakultas)
                    <tr><td class="py-0.5">Fakultas</td><td class="py-0.5">: {{ $mahasiswa->prodi->fakultas->nama }}</td></tr>
                @endif
                <tr><td class="py-0.5">Angkatan</td><td class="py-0.5">: {{ $mahasiswa->angkatan }}</td></tr>
            </table>

            @if ($surat->jenis_surat === 'aktif_kuliah')
                <p>adalah mahasiswa aktif pada semester ini{{ $tahunAkademik ? ' tahun akademik '.$tahunAkademik->label : '' }}.</p>
            @elseif ($surat->jenis_surat === 'lulus')
                <p>adalah mahasiswa yang telah menyelesaikan seluruh kewajiban akademik dan dinyatakan <strong>LULUS</strong>.</p>
                <table class="ml-6 text-sm">
                    <tr><td class="w-40 py-0.5">IPK</td><td class="py-0.5">: {{ $ipk === null ? '-' : number_format($ipk, 2, ',', '.') }}</td></tr>
                    <tr><td class="py-0.5">Total SKS Lulus</td><td class="py-0.5">: {{ $sksLulus }}</td></tr>
                </table>
            @else
                <p>{{ $surat->perihal }}.</p>
            @endif
        @else
            <table class="ml-6 text-sm">
                <tr><td class="w-40 py-0.5">Perihal</td><td class="py-0.5">: {{ $surat->perihal }}</td></tr>
                <tr><td class="py-0.5">Penerima</td><td class="py-0.5">: {{ $surat->tujuan ?? '-' }}</td></tr>
                <tr><td class="py-0.5">Tanggal Surat</td><td class="py-0.5">: {{ $surat->tanggal?->locale('id')->translatedFormat('d F Y') }}</td></tr>
            </table>
            <p>{{ $surat->perihal }}.</p>
        @endif

        <table class="mt-4 ml-6 text-sm">
            <tr><td class="w-40 py-0.5">Perihal</td><td class="py-0.5">: {{ $surat->perihal }}</td></tr>
            <tr><td class="py-0.5">Penerima</td><td class="py-0.5">: {{ $surat->tujuan ?? '-' }}</td></tr>
        </table>

        <p>Demikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.</p>
    </div>

    <div class="mt-10 flex flex-wrap items-end justify-between gap-6 text-sm">
        <div class="text-xs text-slate-600">
            @if ($qrDataUri)
                <p class="mb-1 font-medium text-slate-800">Verifikasi keaslian surat</p>
                <img src="{{ $qrDataUri }}" alt="QR verifikasi surat" width="120" height="120" class="h-28 w-28">
                <p class="mt-1 max-w-xs break-all text-[10px]">{{ $verifikasiUrl }}</p>
            @else
                <p>QR verifikasi belum tersedia.</p>
            @endif
        </div>

        <div class="text-center">
            <p>{{ $sistem->alamat ? trim(explode(',', $sistem->alamat)[count(explode(',', $sistem->alamat)) - 1]) : 'Bandung' }}, {{ ($surat->tanggal ?? now())->locale('id')->translatedFormat('d F Y') }}</p>
            <p>Pimpinan {{ $sistem->nama_institusi }}</p>
            <div class="h-20"></div>
            <p class="font-semibold underline">Biro Akademik dan Kemahasiswaan</p>
        </div>
    </div>
@endsection
