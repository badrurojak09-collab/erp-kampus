@extends('layouts.app')

@section('judul', 'Pengumuman')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-slate-600">Pengumuman aktif yang ditujukan untuk Anda.</p>
            @if (auth()->user()->isAdminUmum())
                <a href="{{ route('pengumuman.kelola.index') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Kelola Pengumuman</a>
            @endif
        </div>

        @forelse ($pengumuman as $item)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <h2 class="text-base font-semibold text-slate-900">{{ $item->judul }}</h2>
                    <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700">{{ $item->label_target }}</span>
                </div>
                <p class="mt-1 text-xs text-slate-500">Berlaku {{ $item->tanggal_mulai?->format('d/m/Y') }} - {{ $item->tanggal_berakhir?->format('d/m/Y') }}</p>
                <p class="mt-3 whitespace-pre-line text-sm text-slate-700">{{ \Illuminate\Support\Str::limit($item->isi, 300) }}</p>
                <a href="{{ route('pengumuman.show', $item) }}" class="mt-3 inline-block text-sm font-medium text-indigo-700 hover:underline">Baca selengkapnya</a>
            </div>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white px-5 py-10 text-center text-sm text-slate-500">
                Belum ada pengumuman aktif untuk Anda.
            </div>
        @endforelse

        {{ $pengumuman->links() }}
    </div>
@endsection
