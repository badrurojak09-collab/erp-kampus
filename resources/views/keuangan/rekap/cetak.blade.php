@extends('layouts.cetak')

@section('judul', 'Rekap Penerimaan')

@section('jenis', 'keuangan')

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $sistem->dokumenConfig();
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>Rekap Penerimaan</h1>
        <p class="judul-keterangan">
            Periode {{ \Illuminate\Support\Carbon::parse($filter['dari'])->format('d/m/Y') }} – {{ \Illuminate\Support\Carbon::parse($filter['sampai'])->format('d/m/Y') }}
        </p>
    </div>

    <table class="tabel-data" style="font-size:8.4pt">
        <thead>
            <tr>
                <th>Jenis Tagihan</th>
                @foreach ($rekap['bulan'] as $bulan)
                    <th class="kanan">{{ $bulan }}</th>
                @endforeach
                <th class="kanan">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rekap['jenis'] as $jenis)
                <tr>
                    <td>{{ $jenis }}</td>
                    @foreach ($rekap['bulan'] as $bulan)
                        <td class="kanan">Rp {{ number_format($rekap['matriks'][$jenis][$bulan] ?? 0, 0, ',', '.') }}</td>
                    @endforeach
                    <td class="kanan">Rp {{ number_format($rekap['total_jenis'][$jenis] ?? 0, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="{{ count($rekap['bulan']) + 2 }}" class="teks-redup">Belum ada penerimaan pada periode ini.</td></tr>
            @endforelse
            <tr>
                <td><strong>Total</strong></td>
                @foreach ($rekap['bulan'] as $bulan)
                    <td class="kanan"><strong>Rp {{ number_format($rekap['total_bulan'][$bulan] ?? 0, 0, ',', '.') }}</strong></td>
                @endforeach
                <td class="kanan"><strong>Rp {{ number_format($rekap['total'], 0, ',', '.') }}</strong></td>
            </tr>
        </tbody>
    </table>

    <p class="teks-kecil" style="margin-top:10px">Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB.</p>
@endsection
