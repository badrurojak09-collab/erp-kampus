@extends('layouts.cetak')

@section('judul', $judulSurat)

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $sistem->dokumenConfig();
        $kota = $sistem->alamat ? trim(explode(',', $sistem->alamat)[count(explode(',', $sistem->alamat)) - 1]) : 'Bandung';
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>{{ $judulSurat }}</h1>
        @if ($nomorSurat)
            <p class="judul-nomor">Nomor: {{ $nomorSurat }}</p>
        @endif
        <p class="judul-keterangan">Ditetapkan {{ $tanggalCetak->locale('id')->translatedFormat('d F Y') }}</p>
    </div>

    <div class="isi">
        <p>Yang bertanda tangan di bawah ini menerangkan bahwa:</p>
        <table class="tabel-identitas" style="margin-left:14px">
            <tr><td class="label">Nama</td><td class="titik">:</td><td><strong>{{ $mahasiswa->nama }}</strong></td></tr>
            <tr><td class="label">NIM</td><td class="titik">:</td><td>{{ $mahasiswa->nim }}</td></tr>
            <tr><td class="label">Program Studi</td><td class="titik">:</td><td>{{ $mahasiswa->prodi?->nama }}</td></tr>
            @if ($mahasiswa->prodi?->fakultas)
                <tr><td class="label">Fakultas</td><td class="titik">:</td><td>{{ $mahasiswa->prodi->fakultas->nama }}</td></tr>
            @endif
            <tr><td class="label">Angkatan</td><td class="titik">:</td><td>{{ $mahasiswa->angkatan }}</td></tr>
        </table>

        @if ($jenis === 'aktif_kuliah')
            <p class="paragraf">Adalah benar mahasiswa aktif pada semester ini{{ $tahunAkademik ? ' tahun akademik '.$tahunAkademik->label : '' }} di {{ $sistem->nama_institusi }}.</p>
        @else
            <p class="paragraf">Adalah benar mahasiswa yang telah menyelesaikan seluruh kewajiban akademik dan dinyatakan <strong>LULUS</strong>.</p>
            <table class="tabel-identitas" style="margin-left:14px">
                <tr><td class="label">IPK</td><td class="titik">:</td><td><strong>{{ number_format($ipk, 2, ',', '.') }}</strong></td></tr>
                <tr><td class="label">Total SKS Lulus</td><td class="titik">:</td><td><strong>{{ $sksLulus }}</strong></td></tr>
            </table>
        @endif

        <p class="paragraf">Demikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.</p>
    </div>

    @php
        $penandatangan = [[
            'tempat_tanggal' => $kota.', '.$tanggalCetak->locale('id')->translatedFormat('d F Y'),
            'jabatan' => 'Pimpinan '.$sistem->nama_institusi,
            'nama' => 'Biro Akademik dan Kemahasiswaan',
            'keterangan' => $sistem->label_jenis,
        ]];
    @endphp
    @include('partials.ttd', ['penandatangan' => $penandatangan])
@endsection
