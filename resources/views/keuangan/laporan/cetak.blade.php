@extends('layouts.cetak')

@section('judul', 'Laporan Keuangan')

@section('jenis', 'keuangan')

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $sistem->dokumenConfig();
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>Laporan Keuangan</h1>
        <p class="judul-keterangan">Periode {{ $laporan['dari']->format('d/m/Y') }} – {{ $laporan['sampai']->format('d/m/Y') }}</p>
    </div>

    <table class="ringkasan">
        <tr>
            <td>
                <p class="label">Total Penerimaan</p>
                <p class="nilai">Rp {{ number_format($laporan['total_penerimaan'], 0, ',', '.') }}</p>
            </td>
            <td>
                <p class="label">Total Tunggakan</p>
                <p class="nilai">Rp {{ number_format($laporan['total_tunggakan'], 0, ',', '.') }}</p>
            </td>
            <td>
                <p class="label">Jumlah Pembayaran</p>
                <p class="nilai">{{ $laporan['pembayaran']->count() }}</p>
            </td>
        </tr>
    </table>

    <h2 class="bagian-judul">Penerimaan per Bulan</h2>
    <table class="tabel-data">
        <thead>
            <tr><th>Bulan</th><th class="kanan" style="width:28%">Total</th></tr>
        </thead>
        <tbody>
            @forelse ($laporan['penerimaan_bulanan'] as $baris)
                <tr>
                    <td>{{ $baris['bulan'] }}</td>
                    <td class="kanan">Rp {{ number_format($baris['total'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="2" class="teks-redup">Belum ada penerimaan.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2 class="bagian-judul">Penerimaan per Program Studi</h2>
    <table class="tabel-data">
        <thead>
            <tr><th>Program Studi</th><th class="kanan" style="width:28%">Total</th></tr>
        </thead>
        <tbody>
            @forelse ($laporan['per_prodi'] as $baris)
                <tr>
                    <td>{{ $baris['nama'] }}</td>
                    <td class="kanan">Rp {{ number_format($baris['total'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="2" class="teks-redup">Belum ada penerimaan.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2 class="bagian-judul">Penerimaan per Jenis Tagihan</h2>
    <table class="tabel-data">
        <thead>
            <tr><th>Jenis Tagihan</th><th class="kanan" style="width:28%">Total</th></tr>
        </thead>
        <tbody>
            @forelse ($laporan['per_jenis'] as $baris)
                <tr>
                    <td>{{ $baris['nama'] }}</td>
                    <td class="kanan">Rp {{ number_format($baris['total'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="2" class="teks-redup">Belum ada penerimaan.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="page-break"></div>
    <h2 class="bagian-judul" style="margin-top:0">Daftar Pembayaran</h2>
    <table class="tabel-data" style="font-size:8.4pt">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>NIM</th>
                <th>Nama</th>
                <th>Prodi</th>
                <th>Jenis</th>
                <th class="kanan">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($laporan['pembayaran'] as $bayar)
                <tr>
                    <td>{{ $bayar->tanggal_bayar->format('d/m/Y') }}</td>
                    <td class="kode">{{ $bayar->tagihan?->mahasiswa?->nim }}</td>
                    <td>{{ $bayar->tagihan?->mahasiswa?->nama }}</td>
                    <td>{{ $bayar->tagihan?->mahasiswa?->prodi?->nama ?? '-' }}</td>
                    <td>{{ $bayar->tagihan?->jenisTagihan?->nama ?? '-' }}</td>
                    <td class="kanan">Rp {{ number_format((float) $bayar->nominal, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="teks-redup">Belum ada pembayaran.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2 class="bagian-judul">Tunggakan</h2>
    <table class="tabel-data" style="font-size:8.4pt">
        <thead>
            <tr>
                <th>NIM</th>
                <th>Nama</th>
                <th>Prodi</th>
                <th>Jenis</th>
                <th>Jatuh Tempo</th>
                <th class="kanan">Sisa</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($laporan['tunggakan'] as $tagihan)
                <tr>
                    <td class="kode">{{ $tagihan->mahasiswa?->nim }}</td>
                    <td>{{ $tagihan->mahasiswa?->nama }}</td>
                    <td>{{ $tagihan->mahasiswa?->prodi?->nama ?? '-' }}</td>
                    <td>{{ $tagihan->jenisTagihan?->nama ?? '-' }}</td>
                    <td>{{ $tagihan->jatuh_tempo?->format('d/m/Y') ?? '-' }}</td>
                    <td class="kanan">Rp {{ number_format($tagihan->sisa(), 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="teks-redup">Tidak ada tunggakan.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="teks-kecil" style="margin-top:10px">Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB.</p>
@endsection
