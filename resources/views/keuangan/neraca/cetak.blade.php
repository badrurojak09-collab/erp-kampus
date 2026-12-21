@extends('layouts.cetak')

@section('judul', 'Neraca Saldo')

@section('jenis', 'keuangan')

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $sistem->dokumenConfig();
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>Neraca Saldo</h1>
        <p class="judul-keterangan">Per {{ \Illuminate\Support\Carbon::parse($tanggal)->format('d/m/Y') }}</p>
    </div>

    <table class="tabel-data">
        <thead>
            <tr>
                <th style="width:11%">Kode</th>
                <th>Akun</th>
                <th class="kanan" style="width:16%">Debit</th>
                <th class="kanan" style="width:16%">Kredit</th>
                <th class="kanan" style="width:16%">Saldo Debit</th>
                <th class="kanan" style="width:16%">Saldo Kredit</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($neraca['baris'] as $baris)
                <tr>
                    <td class="kode">{{ $baris['akun']->kode }}</td>
                    <td>{{ $baris['akun']->nama }}</td>
                    <td class="kanan">Rp {{ number_format($baris['debit'], 0, ',', '.') }}</td>
                    <td class="kanan">Rp {{ number_format($baris['kredit'], 0, ',', '.') }}</td>
                    <td class="kanan">Rp {{ number_format($baris['saldo_debit'], 0, ',', '.') }}</td>
                    <td class="kanan">Rp {{ number_format($baris['saldo_kredit'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr>
                <td colspan="4" class="kanan"><strong>Total Saldo</strong></td>
                <td class="kanan"><strong>Rp {{ number_format($neraca['total_debit'], 0, ',', '.') }}</strong></td>
                <td class="kanan"><strong>Rp {{ number_format($neraca['total_kredit'], 0, ',', '.') }}</strong></td>
            </tr>
        </tbody>
    </table>

    <p class="teks-kecil" style="margin-top:10px">Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB.</p>
@endsection
