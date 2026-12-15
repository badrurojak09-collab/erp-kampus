@extends('layouts.cetak')

@section('judul', 'Laporan Keuangan')

@section('konten')
    @include('partials.kop')

    <h1 class="mt-6 text-center text-lg font-bold uppercase">Laporan Keuangan</h1>
    <p class="text-center text-sm text-slate-600">Periode {{ $laporan['dari']->format('d/m/Y') }} – {{ $laporan['sampai']->format('d/m/Y') }}</p>

    <div class="mt-6 grid grid-cols-2 gap-4 text-sm">
        <div class="rounded-lg border border-slate-300 px-4 py-3">
            <p class="text-xs uppercase tracking-wide text-slate-500">Total Penerimaan</p>
            <p class="mt-1 text-lg font-bold text-emerald-700">Rp {{ number_format($laporan['total_penerimaan'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-lg border border-slate-300 px-4 py-3">
            <p class="text-xs uppercase tracking-wide text-slate-500">Total Tunggakan</p>
            <p class="mt-1 text-lg font-bold text-rose-700">Rp {{ number_format($laporan['total_tunggakan'], 0, ',', '.') }}</p>
        </div>
    </div>

    <h2 class="mt-6 text-sm font-semibold uppercase">Penerimaan per Bulan</h2>
    <table class="mt-2 w-full border-collapse text-sm">
        <thead>
            <tr class="border-b border-slate-300 text-left">
                <th class="py-1.5">Bulan</th>
                <th class="py-1.5 text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($laporan['penerimaan_bulanan'] as $baris)
                <tr class="border-b border-slate-100">
                    <td class="py-1.5">{{ $baris['bulan'] }}</td>
                    <td class="py-1.5 text-right">Rp {{ number_format($baris['total'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="2" class="py-2 text-slate-500">Belum ada penerimaan.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2 class="mt-6 text-sm font-semibold uppercase">Penerimaan per Program Studi</h2>
    <table class="mt-2 w-full border-collapse text-sm">
        <thead>
            <tr class="border-b border-slate-300 text-left">
                <th class="py-1.5">Program Studi</th>
                <th class="py-1.5 text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($laporan['per_prodi'] as $baris)
                <tr class="border-b border-slate-100">
                    <td class="py-1.5">{{ $baris['nama'] }}</td>
                    <td class="py-1.5 text-right">Rp {{ number_format($baris['total'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="2" class="py-2 text-slate-500">Belum ada penerimaan.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2 class="mt-6 text-sm font-semibold uppercase">Penerimaan per Jenis Tagihan</h2>
    <table class="mt-2 w-full border-collapse text-sm">
        <thead>
            <tr class="border-b border-slate-300 text-left">
                <th class="py-1.5">Jenis Tagihan</th>
                <th class="py-1.5 text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($laporan['per_jenis'] as $baris)
                <tr class="border-b border-slate-100">
                    <td class="py-1.5">{{ $baris['nama'] }}</td>
                    <td class="py-1.5 text-right">Rp {{ number_format($baris['total'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="2" class="py-2 text-slate-500">Belum ada penerimaan.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2 class="mt-6 text-sm font-semibold uppercase">Daftar Pembayaran</h2>
    <table class="mt-2 w-full border-collapse text-xs">
        <thead>
            <tr class="border-b border-slate-300 text-left">
                <th class="py-1.5">Tanggal</th>
                <th class="py-1.5">NIM</th>
                <th class="py-1.5">Nama</th>
                <th class="py-1.5">Prodi</th>
                <th class="py-1.5">Jenis</th>
                <th class="py-1.5 text-right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($laporan['pembayaran'] as $bayar)
                <tr class="border-b border-slate-100">
                    <td class="py-1.5">{{ $bayar->tanggal_bayar->format('d/m/Y') }}</td>
                    <td class="py-1.5">{{ $bayar->tagihan?->mahasiswa?->nim }}</td>
                    <td class="py-1.5">{{ $bayar->tagihan?->mahasiswa?->nama }}</td>
                    <td class="py-1.5">{{ $bayar->tagihan?->mahasiswa?->prodi?->nama ?? '-' }}</td>
                    <td class="py-1.5">{{ $bayar->tagihan?->jenisTagihan?->nama ?? '-' }}</td>
                    <td class="py-1.5 text-right">Rp {{ number_format((float) $bayar->nominal, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-2 text-slate-500">Belum ada pembayaran.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2 class="mt-6 text-sm font-semibold uppercase">Tunggakan</h2>
    <table class="mt-2 w-full border-collapse text-xs">
        <thead>
            <tr class="border-b border-slate-300 text-left">
                <th class="py-1.5">NIM</th>
                <th class="py-1.5">Nama</th>
                <th class="py-1.5">Prodi</th>
                <th class="py-1.5">Jenis</th>
                <th class="py-1.5">Jatuh Tempo</th>
                <th class="py-1.5 text-right">Sisa</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($laporan['tunggakan'] as $tagihan)
                <tr class="border-b border-slate-100">
                    <td class="py-1.5">{{ $tagihan->mahasiswa?->nim }}</td>
                    <td class="py-1.5">{{ $tagihan->mahasiswa?->nama }}</td>
                    <td class="py-1.5">{{ $tagihan->mahasiswa?->prodi?->nama ?? '-' }}</td>
                    <td class="py-1.5">{{ $tagihan->jenisTagihan?->nama ?? '-' }}</td>
                    <td class="py-1.5">{{ $tagihan->jatuh_tempo?->format('d/m/Y') ?? '-' }}</td>
                    <td class="py-1.5 text-right">Rp {{ number_format($tagihan->sisa(), 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-2 text-slate-500">Tidak ada tunggakan.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="mt-8 text-xs text-slate-500">Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB.</p>
@endsection
