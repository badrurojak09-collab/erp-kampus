@extends('layouts.cetak')

@section('judul', 'Notulen RTM')

@section('konten')
    @include('partials.kop')

    <h1 class="mt-6 text-center text-lg font-bold uppercase">Notulen Rapat Tinjauan Manajemen</h1>
    <p class="text-center text-sm text-slate-600">{{ $rtm->tanggal?->locale('id')->translatedFormat('d F Y') }} &middot; {{ $rtm->tahunAkademik?->label ?? '-' }}</p>

    <h2 class="mt-5 text-sm font-semibold uppercase">Agenda</h2>
    <p class="mt-1 whitespace-pre-line text-sm">{{ $rtm->agenda }}</p>

    <h2 class="mt-4 text-sm font-semibold uppercase">Peserta</h2>
    <p class="mt-1 whitespace-pre-line text-sm">{{ $rtm->peserta ?: '-' }}</p>

    <h2 class="mt-4 text-sm font-semibold uppercase">Notulen</h2>
    <p class="mt-1 whitespace-pre-line text-sm">{{ $rtm->notulen ?: '-' }}</p>

    <h2 class="mt-5 text-sm font-semibold uppercase">Keputusan &amp; Tindak Lanjut</h2>
    <table class="mt-2 w-full border-collapse text-xs">
        <thead>
            <tr class="border-b border-slate-400 text-left">
                <th class="py-2">No</th>
                <th class="py-2">Uraian</th>
                <th class="py-2">Penanggung Jawab</th>
                <th class="py-2">Tenggat</th>
                <th class="py-2">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rtm->tindakLanjut as $item)
                <tr class="border-b border-slate-100">
                    <td class="py-1.5">{{ $loop->iteration }}</td>
                    <td class="py-1.5">{{ $item->uraian }}</td>
                    <td class="py-1.5">{{ $item->penanggung_jawab ?? '-' }}</td>
                    <td class="py-1.5">{{ $item->tenggat?->format('d/m/Y') ?? '-' }}</td>
                    <td class="py-1.5">{{ $item->label_status }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-4 text-center text-slate-500">Belum ada tindak lanjut.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="mt-8 text-xs text-slate-500">Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB.</p>
@endsection
