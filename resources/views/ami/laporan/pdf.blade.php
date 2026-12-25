@extends('layouts.cetak')

@section('judul', 'Laporan AMI')

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $sistem->dokumenConfig();
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>Laporan Audit Mutu Internal (AMI)</h1>
        <p class="judul-keterangan">Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB</p>
    </div>

    <h2 class="bagian-judul">Rekap per Periode</h2>
    <table class="tabel-data" style="font-size:8.2pt;word-break:keep-all;overflow-wrap:normal;hyphens:none">
        <thead>
            <tr>
                <th style="width:32%">Periode</th>
                <th style="width:14%">Status</th>
                <th class="kanan" style="width:9%">Tugas</th>
                <th class="kanan" style="width:10%">Instrumen</th>
                <th class="kanan" style="width:10%">Skor</th>
                <th class="kanan" style="width:12%">Temuan</th>
                <th class="kanan" style="width:13%">Selesai</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rekap as $item)
                <tr>
                    <td>{{ $item['nama'] }}</td>
                    <td>{{ $item['status'] }}</td>
                    <td class="kanan">{{ $item['tugas'] }}</td>
                    <td class="kanan">{{ $item['instrumen'] }}</td>
                    <td class="kanan">{{ number_format($item['skor'], 1, ',', '.') }}%</td>
                    <td class="kanan">{{ $item['temuan'] }}</td>
                    <td class="kanan">{{ $item['selesai'] }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="teks-redup" style="text-align:center">Belum ada periode AMI.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2 class="bagian-judul">Rincian Temuan</h2>
    <table class="tabel-data" style="font-size:8.2pt;word-break:keep-all;overflow-wrap:normal;hyphens:none">
        <thead>
            <tr>
                <th style="width:16%">Periode</th>
                <th style="width:18%">Unit</th>
                <th style="width:14%">Kategori</th>
                <th style="width:38%">Uraian</th>
                <th style="width:14%">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rincian as $item)
                <tr>
                    <td>{{ $item['periode'] }}</td>
                    <td>{{ $item['unit'] }}</td>
                    <td>{{ $item['kategori'] }}</td>
                    <td>{{ $item['uraian'] }}</td>
                    <td>{{ $item['status'] }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="teks-redup" style="text-align:center">Belum ada temuan.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
