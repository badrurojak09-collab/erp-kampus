@php
    $ruteCari = $publik ? route('opac.index') : route('perpustakaan.katalog.index');
    $ruteDetail = fn ($item) => $publik ? route('opac.show', $item) : route('perpustakaan.katalog.show', $item);
@endphp

<div class="space-y-4">
    <form method="GET" action="{{ $ruteCari }}" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="grid gap-3 sm:grid-cols-12">
            <div class="sm:col-span-5">
                <label for="q" class="mb-1 block text-xs font-medium text-slate-600">Cari Koleksi</label>
                <input id="q" name="q" type="search" value="{{ $filter['q'] }}" placeholder="Judul, pengarang, atau ISBN" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-3">
                <label for="kategori" class="mb-1 block text-xs font-medium text-slate-600">Kategori</label>
                <select id="kategori" name="kategori" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Semua Kategori</option>
                    @foreach ($daftarKategori as $kat)
                        <option value="{{ $kat->id }}" @selected((string) $filter['kategori'] === (string) $kat->id)>{{ $kat->label_lengkap }}</option>
                    @endforeach
                    @foreach ($kategori as $item)
                        @if ($daftarKategori->doesntContain('nama', $item))
                            <option value="{{ $item }}" @selected($filter['kategori'] === $item)>{{ $item }}</option>
                        @endif
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label for="ketersediaan" class="mb-1 block text-xs font-medium text-slate-600">Ketersediaan</label>
                <select id="ketersediaan" name="ketersediaan" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Semua</option>
                    <option value="tersedia" @selected($filter['ketersediaan'] === 'tersedia')>Tersedia</option>
                    <option value="habis" @selected($filter['ketersediaan'] === 'habis')>Habis</option>
                </select>
            </div>
            <div class="flex items-end gap-2 sm:col-span-2">
                <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Cari</button>
            </div>
        </div>
        @if (! $publik && (auth()->user()->isMahasiswa() || auth()->user()->isDosen()))
            <div class="mt-3 flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-3">
                <a href="{{ route('perpustakaan.pinjaman-saya.index') }}" class="rounded-lg border border-slate-300 px-3.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Pinjaman Saya</a>
                <a href="{{ route('opac.index') }}" target="_blank" class="rounded-lg border border-indigo-200 bg-indigo-50 px-3.5 py-1.5 text-xs font-medium text-indigo-800 hover:bg-indigo-100">Buka OPAC Publik</a>
            </div>
        @endif
    </form>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($buku as $item)
            <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-indigo-200 hover:shadow">
                <div class="flex gap-3.5">
                    <a href="{{ $ruteDetail($item) }}" class="shrink-0">
                        @if ($item->cover_ada)
                            <img src="{{ $item->cover_url }}" alt="Cover {{ $item->judul }}" class="h-28 w-20 rounded-lg border border-slate-200 object-cover">
                        @else
                            <div class="flex h-28 w-20 flex-col items-center justify-center rounded-lg border border-slate-200 bg-indigo-50 text-indigo-800">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="h-7 w-7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg>
                            </div>
                        @endif
                    </a>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[11px] font-semibold uppercase tracking-wide text-indigo-700">{{ $item->label_kategori }}</p>
                        <h3 class="mt-0.5 line-clamp-2 text-sm font-semibold text-slate-900">
                            <a href="{{ $ruteDetail($item) }}" class="hover:text-indigo-700 hover:underline">{{ $item->judul }}</a>
                        </h3>
                        <p class="mt-0.5 truncate text-xs text-slate-600">{{ $item->pengarang }}</p>
                        <p class="mt-0.5 text-[11px] text-slate-500">{{ $item->penerbit }} {{ $item->tahun ? '('.$item->tahun.')' : '' }}</p>
                        @if ($item->isbn)
                            <p class="mt-0.5 truncate font-mono text-[11px] text-slate-500">ISBN {{ $item->isbn }}</p>
                        @endif
                    </div>
                </div>

                @if ($item->sinopsis)
                    <p class="mt-3 line-clamp-2 text-xs leading-relaxed text-slate-600">{{ $item->sinopsis }}</p>
                @endif

                <div class="mt-auto flex items-center justify-between gap-2 pt-3">
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $item->salinan_tersedia > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                        {{ $item->salinan_tersedia > 0 ? 'Tersedia '.$item->salinan_tersedia : 'Habis' }}
                    </span>
                    <a href="{{ $ruteDetail($item) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-indigo-700 hover:underline">
                        Detail
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>
            </article>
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
