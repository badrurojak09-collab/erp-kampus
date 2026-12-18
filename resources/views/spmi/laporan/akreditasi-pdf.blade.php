@extends('layouts.cetak')

@section('judul', 'Rekap Akreditasi')

@section('konten')
    @include('partials.kop')

    <h1 class="mt-6 text-center text-lg font-bold uppercase">Rekap Akreditasi Institusi dan Program Studi</h1>
    <p class="text-center text-xs text-slate-500">Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB</p>

    <table class="mt-6 w-full border-collapse text-sm">
        <thead>
            <tr class="border-b border-slate-400 text-left">
                <th class="py-2">Unit</th>
                <th class="py-2">Peringkat</th>
                <th class="py-2">Lembaga</th>
                <th class="py-2">Nomor SK</th>
                <th class="py-2">Tanggal SK</th>
                <th class="py-2">Masa Berlaku</th>
                <th class="py-2">Status</th>
                <th class="py-2">Dasar Hukum / Rujukan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($akreditasi['baris'] as $item)
                <tr class="border-b border-slate-100">
                    <td class="py-1.5">{{ $item['unit'] }}</td>
                    <td class="py-1.5">{{ $item['peringkat'] }}</td>
                    <td class="py-1.5">{{ $item['lembaga'] }}</td>
                    <td class="py-1.5">{{ $item['nomor_sk'] }}</td>
                    <td class="py-1.5">{{ $item['tanggal_sk'] }}</td>
                    <td class="py-1.5">{{ $item['masa_berlaku_akhir'] }}</td>
                    <td class="py-1.5">{{ $item['label'] }}</td>
                    <td class="py-1.5">{{ $item['dasar_hukum'] ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="py-4 text-center text-slate-500">Belum ada data akreditasi.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
