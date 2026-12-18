@extends('layouts.cetak')

@section('judul', 'Laporan Capaian Mutu')

@section('konten')
    @include('partials.kop')

    <h1 class="mt-6 text-center text-lg font-bold uppercase">Laporan Capaian Mutu per Standar</h1>
    <p class="text-center text-xs text-slate-500">Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB</p>

    <table class="mt-6 w-full border-collapse text-sm">
        <thead>
            <tr class="border-b border-slate-400 text-left">
                <th class="py-2">Kode</th>
                <th class="py-2">Standar</th>
                <th class="py-2 text-right">Sasaran</th>
                <th class="py-2 text-right">Target</th>
                <th class="py-2 text-right">Realisasi</th>
                <th class="py-2 text-right">Capaian</th>
                <th class="py-2 text-right">Tercapai</th>
                <th class="py-2 text-right">Belum</th>
                <th class="py-2">Dasar Hukum / Rujukan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($capaian as $item)
                <tr class="border-b border-slate-100">
                    <td class="py-1.5">{{ $item['kode'] }}</td>
                    <td class="py-1.5">{{ $item['nama'] }}</td>
                    <td class="py-1.5 text-right">{{ $item['jumlah'] }}</td>
                    <td class="py-1.5 text-right">{{ number_format($item['total_target'], 0, ',', '.') }}</td>
                    <td class="py-1.5 text-right">{{ number_format($item['total_realisasi'], 0, ',', '.') }}</td>
                    <td class="py-1.5 text-right">{{ $item['persentase'] !== null ? number_format($item['persentase'], 1, ',', '.').'%' : '-' }}</td>
                    <td class="py-1.5 text-right">{{ $item['tercapai'] }}</td>
                    <td class="py-1.5 text-right">{{ $item['belum'] }}</td>
                    <td class="py-1.5">{{ $item['dasar_hukum'] ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="py-4 text-center text-slate-500">Belum ada data capaian.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
