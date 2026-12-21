@extends('layouts.cetak')

@section('judul', $judul ?? 'Laporan')

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $sistem->dokumenConfig();
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>{{ $judul }}</h1>
        <p class="judul-keterangan">{{ $keterangan }}</p>
    </div>

    <table class="tabel-data" style="font-size:8.4pt">
        <thead>
            <tr>
                @foreach ($kolom ?? [] as $item)
                    <th>{{ $item }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($baris ?? [] as $data)
                <tr>
                    @foreach ($data as $nilai)
                        <td>{{ $nilai }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($kolom ?? []) }}" class="teks-redup" style="text-align:center">Belum ada data.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="teks-kecil" style="margin-top:10px">Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB.</p>
@endsection
