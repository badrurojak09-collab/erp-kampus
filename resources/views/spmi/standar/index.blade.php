@extends('layouts.app')

@section('judul', 'Standar Mutu')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('spmi.standar.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="q" class="mb-1 block text-xs font-medium text-slate-500">Cari</label>
                    <input id="q" name="q" type="search" value="{{ $filter['q'] }}" placeholder="Kode atau nama standar" class="w-48 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="kategori" class="mb-1 block text-xs font-medium text-slate-500">Kategori</label>
                    <select id="kategori" name="kategori" class="w-48 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\SpmiStandar::opsiKategori() as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($filter['kategori'] === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>

            @if ($bisaKelola)
                <a href="{{ route('spmi.standar.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Standar</a>
            @endif
        </div>

        <div class="space-y-4">
            @forelse ($standar as $item)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">{{ $item->kode }} &middot; {{ $item->label_kategori }}</p>
                            <h2 class="mt-1 text-base font-semibold text-slate-900">{{ $item->nama }}</h2>
                            <p class="mt-2 text-sm text-slate-600">{{ $item->pernyataan }}</p>
                            @if ($item->dasar_hukum)<p class="mt-1 text-xs text-slate-500">Rujukan: {{ $item->dasar_hukum }}</p>@endif
                            <p class="mt-2 text-xs text-slate-500">
                                Penanggung jawab: {{ $item->unitKerja?->nama ?? '-' }} &middot;
                                Tahun berlaku: {{ $item->tahun_berlaku ?? '-' }} &middot;
                                Status: {{ $item->is_aktif ? 'Aktif' : 'Nonaktif' }}
                            </p>
                        </div>
                        @if ($bisaKelola)
                            <div class="flex shrink-0 gap-2">
                                <a href="{{ route('spmi.standar.edit', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                                <form method="POST" action="{{ route('spmi.standar.destroy', $item) }}" onsubmit="return confirm('Hapus standar mutu ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-rose-300 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">Hapus</button>
                                </form>
                            </div>
                        @endif
                    </div>

                    <div class="mt-4 rounded-xl bg-slate-50 p-4">
                        <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Indikator</h3>
                        <ul class="mt-2 space-y-2 text-sm">
                            @forelse ($item->indikator as $indikator)
                                <li class="flex flex-wrap items-start justify-between gap-2 rounded-lg bg-white px-3 py-2">
                                    <div class="min-w-0">
                                        <p class="text-slate-700">
                                            @if ($indikator->kode)<span class="font-mono text-xs text-slate-500">{{ $indikator->kode }}</span> @endif
                                            {{ $indikator->pernyataan }}
                                        </p>
                                        <p class="text-xs text-slate-500">Target: {{ $indikator->target ?? '-' }} {{ $indikator->satuan ?? '' }}@if ($indikator->dasar_hukum) &middot; Rujukan: {{ $indikator->dasar_hukum }}@endif</p>
                                    </div>
                                    @if ($bisaKelola)
                                        <form method="POST" action="{{ route('spmi.standar.indikator.destroy', [$item, $indikator]) }}" onsubmit="return confirm('Hapus indikator ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-medium text-rose-700 hover:underline">Hapus</button>
                                        </form>
                                    @endif
                                </li>
                            @empty
                                <li class="text-xs text-slate-500">Belum ada indikator.</li>
                            @endforelse
                        </ul>

                        @if ($bisaKelola)
                            <form method="POST" action="{{ route('spmi.standar.indikator.store', $item) }}" class="mt-3 grid gap-2 sm:grid-cols-4">
                                @csrf
                                <input name="kode" type="text" maxlength="30" placeholder="Kode indikator" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <input name="pernyataan" type="text" maxlength="2000" required placeholder="Pernyataan indikator" class="sm:col-span-2 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <div class="flex gap-2">
                                    <input name="target" type="text" maxlength="100" placeholder="Target" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    <button type="submit" class="shrink-0 rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-700">Tambah</button>
                                </div>
                                <input name="dasar_hukum" type="text" maxlength="2000" placeholder="Dasar hukum / rujukan indikator (opsional)" class="sm:col-span-3 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <input name="satuan" type="text" maxlength="50" placeholder="Satuan" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500 shadow-sm">Belum ada standar mutu pada filter ini.</div>
            @endforelse
        </div>
    </div>
@endsection
