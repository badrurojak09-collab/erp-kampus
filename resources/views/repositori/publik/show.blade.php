@extends('layouts.app')

@section('judul', $karya->judul)

@section('konten')
<div class="space-y-5">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">{{ $karya->jenis_karya }} &middot; {{ $karya->tahun_terbit }}</p>
        <h2 class="text-lg font-semibold text-slate-900">{{ $karya->judul }}</h2>
        <p class="mt-2 text-sm text-slate-600">{{ $karya->mahasiswa?->nama }} &middot; {{ $karya->prodi?->nama }}</p>
        <p class="mt-1 text-xs text-slate-500">Pembimbing: {{ $karya->pembimbing1?->nama }} @if($karya->pembimbing2), {{ $karya->pembimbing2->nama }} @endif</p>
        @if ($karya->sedangEmbargo())
            <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">Dokumen masih dalam embargo sampai {{ $karya->embargo_sampai?->format('d/m/Y') }}.</div>
        @else
            <div class="mt-3">
                <a href="{{ route('repositori.viewer', $karya) }}" class="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Lihat Dokumen</a>
            </div>
        @endif
        @if ($karya->abstrak)
            <p class="mt-4 text-sm text-slate-700 whitespace-pre-line">{{ $karya->abstrak }}</p>
        @endif
    </div>
</div>
@endsection