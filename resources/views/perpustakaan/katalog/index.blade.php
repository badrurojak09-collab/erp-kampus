@extends('layouts.app')

@section('judul', 'Katalog Buku')

@section('konten')
    <div class="space-y-4">
        <form method="GET" action="{{ route('perpustakaan.katalog.index') }}" class="flex flex-wrap items-end gap-2">
            <div>
                <label for="q" class="mb-1 block text-xs font-medium text-slate-500">Cari</label>
                <input id="q" name="q" type="search" value="{{ $filter['q'] }}" placeholder="Judul, pengarang, ISBN" class="w-56 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="kategori" class="mb-1 block text-xs font-medium text-slate-500">Kategori</label>
                <select id="kategori" name="kategori" class="w-40 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Semua</option>
                    @foreach ($kategori as $item)
                        <option value="{{ $item }}" @selected($filter['kategori'] === $item)>{{ $item }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Cari</button>
            @if (auth()->user()->isMahasiswa() || auth()->user()->isDosen())
                <a href="{{ route('perpustakaan.pinjaman-saya.index') }}" class="ml-auto rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Pinjaman Saya</a>
            @endif
        </form>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @forelse ($buku as $item)
                <div class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">{{ $item->kategori ?? 'Umum' }}</p>
                    <h3 class="mt-1 text-base font-semibold text-slate-900">{{ $item->judul }}</h3>
                    <p class="text-sm text-slate-600">{{ $item->pengarang }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $item->penerbit }} {{ $item->tahun ? '('.$item->tahun.')' : '' }}</p>
                    @if ($item->isbn)
                        <p class="mt-1 font-mono text-xs text-slate-500">ISBN {{ $item->isbn }}</p>
                    @endif
                    @if ($item->sinopsis)
                        <p class="mt-2 line-clamp-3 text-sm text-slate-600">{{ $item->sinopsis }}</p>
                    @endif
                    <div class="mt-3">
                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $item->salinan_tersedia > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                            {{ $item->salinan_tersedia > 0 ? 'Tersedia '.$item->salinan_tersedia.' salinan' : 'Stok habis' }}
                        </span>
                    </div>
                </div>
            @empty
                <div class="col-span-full rounded-2xl border border-slate-200 bg-white px-5 py-10 text-center text-sm text-slate-500">
                    Tidak ada buku pada pencarian ini.
                </div>
            @endforelse
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            {{ $buku->links() }}
        </div>
    </div>
@endsection
