@extends('layouts.cetak')

@section('judul', 'Rekap Akreditasi')

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $sistem->dokumenConfig();
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>Rekap Akreditasi Institusi dan Program Studi</h1>
        <p class="judul-keterangan">Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB</p>
    </div>

    <table class="tabel-data" style="font-size:8.2pt">
        <thead>
            <tr>
                <th>Unit</th>
                <th>Peringkat</th>
                <th>Lembaga</th>
                <th>Nomor SK</th>
                <th>Tanggal SK</th>
                <th>Masa Berlaku</th>
                <th>Status</th>
                <th>Dasar Hukum / Rujukan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($akreditasi['baris'] as $item)
                <tr>
                    <td>{{ $item['unit'] }}</td>
                    <td class="tebal">{{ $item['peringkat'] }}</td>
                    <td>{{ $item['lembaga'] }}</td>
                    <td>{{ $item['nomor_sk'] }}</td>
                    <td>{{ $item['tanggal_sk'] }}</td>
                    <td>{{ $item['masa_berlaku_akhir'] }}</td>
                    <td>{{ $item['label'] }}</td>
                    <td>{{ $item['dasar_hukum'] ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="teks-redup" style="text-align:center">Belum ada data akreditasi.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
