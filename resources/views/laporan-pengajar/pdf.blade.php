@extends('layouts.app')

@section('judul', 'Laporan Pengajaran - PDF')

@section('konten')
<div class="max-w-print">
    <div class="bg-white p-6">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="font-xl font-bold text-slate-800">{{ ucfirst($bagian) }} - {{ $laporan['dosen'] ? $laporan['dosen']->nama : 'Semua Dosen' }}</h1>
                @if($laporan['prodi']) <p class="text-slate-500">Program Studi: {{ $laporan['prodi']->nama }}</p>@endif
                @if($laporan['tahun_akademik']) <p class="text-slate-500">Tahun Akademik: {{ $laporan['tahun_akademik']->tahun }}</p>@endif
            </div>
            <div class="text-right">
                <p class="text-slate-400 text-sm">Dicetak pada: {{ now()->format('d F Y H:i') }}</p>
            </div>
        </div>

        @if($laporan['data'])
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3">Value</th>
                        <th class="px-4 py-3 text-right">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @foreach($laporan['data'] as $row)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-medium text-slate-700">{{ $row['kategori'] ?? '' }}</td>
                        <td class="px-4 py-3 font-semibold text-slate-800">{{ $row['value'] ?? '' }}</td>
                        <td class="px-4 py-3 text-right text-xs text-slate-500">{{ $row['detail'] ?? '' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @else
        <p class="text-slate-500 text-center py-8">Tidak ada data untuk filter yang dipilih.</p>
        @endif
    </div>
</div>
@endsection