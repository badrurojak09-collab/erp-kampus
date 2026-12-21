@extends('layouts.cetak')

@section('judul', 'KHS '.$mahasiswa->nim)

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $sistem->dokumenConfig();
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>Kartu Hasil Studi</h1>
        <p class="judul-keterangan">{{ $tahunAkademik?->label ?? 'Semester Berjalan' }} &middot; Dicetak {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB</p>
    </div>

    @include('siakad.khs._identitas-cetak')

    @include('siakad.khs._tabel-cetak', ['tampilkanIps' => true])

    <p class="teks-kecil" style="margin-top:10px">
        KHS ini diterbitkan secara elektronik oleh {{ $sistem->nama_institusi }}. Nilai pengakuan MBKM/RPL yang telah disahkan tercantum pada semester yang sesuai.
    </p>
@endsection
