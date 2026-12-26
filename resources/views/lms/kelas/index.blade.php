@extends('layouts.app')

@section('judul', 'Kelas Saya')

@section('konten')
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-slate-900">Kelas</h2>
            <p class="mt-1 text-sm text-slate-500">Daftar kelas yang dapat Anda akses. Buka untuk melihat materi ajar dan pengumuman.</p>
        </div>

        @if ($kelas->isEmpty())
            <div class="rounded-2xl border border-slate-200 bg-white p-6 text-sm text-slate-500">
                Belum ada kelas yang dapat ditampilkan.
            </div>
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($kelas as $item)
                    <a href="{{ route('lms.kelas.show', $item) }}"
                       class="block rounded-2xl border border-slate-200 bg-white p-5 shadow-sm hover:border-indigo-300">
                        <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">
                            {{ $item->mataKuliah?->kode }} &middot; Kelas {{ $item->kode_kelas }}
                        </p>
                        <h3 class="mt-1 font-semibold text-slate-900">{{ $item->mataKuliah?->nama }}</h3>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ $item->mataKuliah?->sks }} SKS &middot; {{ $item->dosen?->nama ?? '-' }}
                        </p>
                        <p class="mt-1 text-xs text-slate-400">{{ $item->tahunAkademik?->label ?? '-' }}</p>
                        @if (isset($unread[$item->id]) && $unread[$item->id] > 0)
                            <span class="mt-3 inline-flex rounded-full bg-rose-100 px-2.5 py-1 text-xs font-semibold text-rose-700">
                                {{ $unread[$item->id] }} belum dibaca
                            </span>
                        @endif
                    </a>
                @endforeach
            </div>
        @endif
    </div>
@endsection
