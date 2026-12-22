@extends('layouts.app')

@section('judul', 'Notifikasi Perpustakaan')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('perpustakaan.notifikasi.index') }}"
                   class="rounded-lg px-3.5 py-2 text-sm font-medium {{ $filter === '' ? 'bg-indigo-600 text-white' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-100' }}">
                    Semua
                </a>
                <a href="{{ route('perpustakaan.notifikasi.index', ['filter' => 'belum']) }}"
                   class="rounded-lg px-3.5 py-2 text-sm font-medium {{ $filter === 'belum' ? 'bg-indigo-600 text-white' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-100' }}">
                    Belum Dibaca ({{ $jumlahBelumDibaca }})
                </a>
            </div>

            @if ($jumlahBelumDibaca > 0)
                <form method="POST" action="{{ route('perpustakaan.notifikasi.baca-semua') }}">
                    @csrf
                    <button type="submit" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Tandai Semua Dibaca</button>
                </form>
            @endif
        </div>

        <div class="space-y-2.5">
            @forelse ($notifikasi as $item)
                <article class="flex flex-wrap items-start justify-between gap-3 rounded-2xl border p-4 shadow-sm {{ $item->sudah_dibaca ? 'border-slate-200 bg-white' : 'border-indigo-200 bg-indigo-50/40' }}">
                    <div class="min-w-0 flex-1 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold
                                @class([
                                    'bg-emerald-100 text-emerald-800' => $item->jenis === 'reservasi_tersedia',
                                    'bg-amber-100 text-amber-800' => $item->jenis === 'jatuh_tempo',
                                    'bg-rose-100 text-rose-800' => in_array($item->jenis, ['denda', 'blokir'], true),
                                    'bg-slate-100 text-slate-700' => $item->jenis === 'info',
                                ])">
                                {{ $item->label_jenis }}
                            </span>
                            @if (! $item->sudah_dibaca)
                                <span class="rounded-full bg-indigo-600 px-2 py-0.5 text-[10px] font-semibold text-white">Baru</span>
                            @endif
                            <span class="text-xs text-slate-500">{{ $item->created_at?->format('d/m/Y H:i') }}</span>
                            @if ($isPengelola && $item->anggota)
                                <span class="text-xs font-medium text-slate-600">&middot; {{ $item->anggota->nama }} ({{ $item->anggota->nomor_anggota }})</span>
                            @endif
                        </div>
                        <h3 class="text-sm font-semibold text-slate-900">{{ $item->judul }}</h3>
                        <p class="text-sm leading-relaxed text-slate-700">{{ $item->pesan }}</p>
                    </div>

                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                        @if ($item->tautan)
                            <a href="{{ $item->tautan }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Lihat</a>
                        @endif
                        @if (! $item->sudah_dibaca)
                            <form method="POST" action="{{ route('perpustakaan.notifikasi.baca', $item) }}">
                                @csrf
                                <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">Tandai Dibaca</button>
                            </form>
                        @else
                            <span class="text-xs text-slate-400">Dibaca</span>
                        @endif
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-slate-200 bg-white px-5 py-10 text-center text-sm text-slate-500">
                    Belum ada notifikasi perpustakaan.
                </div>
            @endforelse
        </div>

        {{ $notifikasi->links() }}
    </div>
@endsection
