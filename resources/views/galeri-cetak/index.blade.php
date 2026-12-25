@extends('layouts.app')

@section('judul', 'Galeri Cetak PDF')

@section('konten')
    <div class="max-w-6xl space-y-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 class="text-lg font-semibold text-slate-900">Galeri Cetak PDF</h1>
                    <p class="mt-1 text-sm text-slate-500">Pratinjau semua dokumen cetak dalam satu halaman.</p>
                </div>
                <form method="GET" action="{{ route('galeri-cetak.index') }}" class="flex items-center gap-2">
                    <label for="template" class="text-sm text-slate-600">Template</label>
                    <select id="template" name="template" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach (array_merge($templateSurat, $templateKeuangan) as $tpl)
                            <option value="{{ $tpl }}" @selected($filter === $tpl)>{{ $tpl }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white">Tampilkan</button>
                </form>
            </div>
        </div>

        @foreach ($grup as $modul => $daftar)
            <section class="space-y-3">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-600">{{ $modul }}</h2>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($daftar as $kartu)
                        <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                            <div class="flex items-center justify-between gap-2 border-b border-slate-100 p-3">
                                <div>
                                    <h3 class="text-sm font-semibold text-slate-900">{{ $kartu['nama'] }}</h3>
                                    <p class="text-xs text-slate-500">{{ $kartu['template'] }}</p>
                                </div>
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $kartu['halaman'] > 1 ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-emerald-700' }}">
                                    {{ $kartu['halaman'] }} halaman
                                </span>
                            </div>
                            <iframe src="{{ $kartu['pratinjau'] }}" title="{{ $kartu['nama'] }}" class="h-[420px] w-full border-0 bg-slate-50"></iframe>
                        </article>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
@endsection