@extends('layouts.cetak')

@section('judul', 'Laporan Temuan AMI')

@section('konten')
    @include('partials.kop')

    <h1 class="mt-6 text-center text-lg font-bold uppercase">Laporan Temuan Audit Mutu Internal</h1>
    <p class="text-center text-xs text-slate-500">Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB</p>

    <h2 class="mt-5 text-sm font-semibold uppercase">Rekap per Periode</h2>
    <table class="mt-2 w-full border-collapse text-xs">
        <thead>
            <tr class="border-b border-slate-400 text-left">
                <th class="py-2">Periode</th>
                <th class="py-2">Status</th>
                <th class="py-2 text-right">Skor</th>
                <th class="py-2 text-right">Temuan</th>
                <th class="py-2 text-right">Mayor</th>
                <th class="py-2 text-right">Minor</th>
                <th class="py-2 text-right">Observasi</th>
                <th class="py-2 text-right">Selesai</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($temuan as $item)
                <tr class="border-b border-slate-100">
                    <td class="py-1.5">{{ $item['nama'] }}</td>
                    <td class="py-1.5">{{ $item['status'] }}</td>
                    <td class="py-1.5 text-right">{{ number_format($item['skor'], 1, ',', '.') }}%</td>
                    <td class="py-1.5 text-right">{{ $item['total_temuan'] }}</td>
                    <td class="py-1.5 text-right">{{ $item['mayor'] }}</td>
                    <td class="py-1.5 text-right">{{ $item['minor'] }}</td>
                    <td class="py-1.5 text-right">{{ $item['observasi'] }}</td>
                    <td class="py-1.5 text-right">{{ $item['selesai'] }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="py-4 text-center text-slate-500">Belum ada periode AMI.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2 class="mt-6 text-sm font-semibold uppercase">Rincian Temuan</h2>
    <table class="mt-2 w-full border-collapse text-xs">
        <thead>
            <tr class="border-b border-slate-400 text-left">
                <th class="py-2">Tanggal</th>
                <th class="py-2">Periode</th>
                <th class="py-2">Unit</th>
                <th class="py-2">Kategori</th>
                <th class="py-2">Uraian</th>
                <th class="py-2">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rincian as $item)
                <tr class="border-b border-slate-100">
                    <td class="py-1.5">{{ $item['tanggal'] }}</td>
                    <td class="py-1.5">{{ $item['periode'] }}</td>
                    <td class="py-1.5">{{ $item['unit'] }}</td>
                    <td class="py-1.5">{{ $item['kategori'] }}</td>
                    <td class="py-1.5">{{ $item['uraian'] }}</td>
                    <td class="py-1.5">{{ $item['status'] }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-4 text-center text-slate-500">Belum ada temuan.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
