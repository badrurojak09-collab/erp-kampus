@extends('layouts.cetak')

@section('judul', 'Laporan Capaian Mutu')

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $sistem->dokumenConfig();
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>Laporan Capaian Mutu per Standar</h1>
        <p class="judul-keterangan">Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB</p>
    </div>

    <table class="tabel-data" style="font-size:7.8pt">
        <thead>
            <tr>
                <th style="width:7%">Kode</th>
                <th>Standar</th>
                <th class="kanan">Sasaran</th>
                <th class="kanan">Target</th>
                <th class="kanan">Realisasi</th>
                <th class="kanan">Capaian</th>
                <th class="kanan">Tercapai</th>
                <th class="kanan">Belum</th>
                <th>Dasar Hukum / Rujukan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($capaian as $item)
                <tr>
                    <td class="kode">{{ $item['kode'] }}</td>
                    <td>{{ $item['nama'] }}</td>
                    <td class="kanan">{{ $item['jumlah'] }}</td>
                    <td class="kanan">{{ number_format($item['total_target'], 0, ',', '.') }}</td>
                    <td class="kanan">{{ number_format($item['total_realisasi'], 0, ',', '.') }}</td>
                    <td class="kanan">{{ $item['persentase'] !== null ? number_format($item['persentase'], 1, ',', '.').'%' : '-' }}</td>
                    <td class="kanan">{{ $item['tercapai'] }}</td>
                    <td class="kanan">{{ $item['belum'] }}</td>
                    <td>{{ $item['dasar_hukum'] ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="teks-redup" style="text-align:center">Belum ada data capaian.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
