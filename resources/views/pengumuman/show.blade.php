@extends('layouts.app')

@section('judul', 'Detail Pengumuman')

@section('konten')
    <div class="max-w-3xl space-y-4">
        <a href="{{ route('pengumuman.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <h2 class="text-lg font-semibold text-slate-900">{{ $pengumuman->judul }}</h2>
                <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700">{{ $pengumuman->label_target }}</span>
            </div>
            <p class="mt-1 text-xs text-slate-500">
                Berlaku {{ $pengumuman->tanggal_mulai?->format('d/m/Y') }} - {{ $pengumuman->tanggal_berakhir?->format('d/m/Y') }}
                &middot; {{ $pengumuman->pembuat?->name ?? '-' }}
            </p>
            <div class="mt-4 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $pengumuman->isi }}</div>
        </div>
    </div>
@endsection
