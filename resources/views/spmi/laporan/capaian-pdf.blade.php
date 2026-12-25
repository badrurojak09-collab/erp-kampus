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

    <table class="tabel-data" style="font-size:7.6pt;word-break:keep-all;overflow-wrap:normal;hyphens:none">
        <thead>
            <tr>
                <th style="width:8%">Kode</th>
                <th style="width:39%">Standar</th>
                <th class="kanan" style="width:8%">Sasaran</th>
                <th class="kanan" style="width:10%">Target</th>
                <th class="kanan" style="width:11%">Realisasi</th>
                <th class="kanan" style="width:9%">Capaian</th>
                <th class="kanan" style="width:8%">Tercapai</th>
                <th class="kanan" style="width:7%">Belum</th>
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
                </tr>
                <tr>
                    <td colspan="8" style="font-size:7.2pt;color:#6b6559;padding-top:2px">
                        <strong>Dasar Hukum / Rujukan:</strong> {{ $item['dasar_hukum'] ?? '-' }}
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="teks-redup" style="text-align:center">Belum ada data capaian.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
