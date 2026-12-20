@extends('layouts.cetak')

@section('judul', $judul ?? 'Laporan')

@section('konten')
    @include('partials.kop')
    <h1 class="mt-6 text-center text-lg font-bold uppercase">{{ $judul }}</h1>
    <p class="mt-1 text-center text-sm text-slate-600">{{ $keterangan }}</p>

    <table class="mt-6 w-full border-collapse text-xs">
        <thead>
            <tr class="border-b border-slate-300 text-left">
                @foreach ($kolom ?? [] as $item)
                    <th class="py-1.5 pr-2">{{ $item }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($baris ?? [] as $data)
                <tr class="border-b border-slate-100">
                    @foreach ($data as $nilai)
                        <td class="py-1.5 pr-2">{{ $nilai }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($kolom ?? []) }}" class="py-3 text-center text-slate-500">Belum ada data.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="mt-8 text-xs text-slate-500">Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB.</p>
@endsection
