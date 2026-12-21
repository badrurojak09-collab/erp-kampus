@extends('layouts.cetak')

@section('judul', 'Laporan Temuan AMI')

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $sistem->dokumenConfig();
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>Laporan Temuan Audit Mutu Internal</h1>
        <p class="judul-keterangan">Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB</p>
    </div>

    <h2 class="bagian-judul">Rekap per Periode</h2>
    <table class="tabel-data" style="font-size:8pt">
        <thead>
            <tr>
                <th>Periode</th>
                <th>Status</th>
                <th class="kanan">Skor</th>
                <th class="kanan">Temuan</th>
                <th class="kanan">Mayor</th>
                <th class="kanan">Minor</th>
                <th class="kanan">Observasi</th>
                <th class="kanan">Selesai</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($temuan as $item)
                <tr>
                    <td>{{ $item['nama'] }}</td>
                    <td>{{ $item['status'] }}</td>
                    <td class="kanan">{{ number_format($item['skor'], 1, ',', '.') }}%</td>
                    <td class="kanan">{{ $item['total_temuan'] }}</td>
                    <td class="kanan">{{ $item['mayor'] }}</td>
                    <td class="kanan">{{ $item['minor'] }}</td>
                    <td class="kanan">{{ $item['observasi'] }}</td>
                    <td class="kanan">{{ $item['selesai'] }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="teks-redup" style="text-align:center">Belum ada periode AMI.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2 class="bagian-judul">Rincian Temuan</h2>
    <table class="tabel-data" style="font-size:8pt">
        <thead>
            <tr>
                <th style="width:11%">Tanggal</th>
                <th>Periode</th>
                <th>Unit</th>
                <th>Kategori</th>
                <th>Uraian</th>
                <th style="width:12%">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rincian as $item)
                <tr>
                    <td>{{ $item['tanggal'] }}</td>
                    <td>{{ $item['periode'] }}</td>
                    <td>{{ $item['unit'] }}</td>
                    <td>{{ $item['kategori'] }}</td>
                    <td>{{ $item['uraian'] }}</td>
                    <td>{{ $item['status'] }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="teks-redup" style="text-align:center">Belum ada temuan.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
