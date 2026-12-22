@extends('layouts.app')

@section('judul', 'Data Buku')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('perpustakaan.buku.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="q" class="mb-1 block text-xs font-medium text-slate-500">Cari</label>
                    <input id="q" name="q" type="search" value="{{ $filter['q'] }}" placeholder="Judul, pengarang, ISBN" class="w-56 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="kategori" class="mb-1 block text-xs font-medium text-slate-500">Kategori</label>
                    <select id="kategori" name="kategori" class="w-48 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach ($daftarKategori as $kat)
                            <option value="{{ $kat->id }}" @selected((string) $filter['kategori'] === (string) $kat->id)>{{ $kat->label_lengkap }}</option>
                        @endforeach
                        @foreach ($kategoriTeks as $item)
                            <option value="{{ $item }}" @selected($filter['kategori'] === $item)>{{ $item }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="ketersediaan" class="mb-1 block text-xs font-medium text-slate-500">Ketersediaan</label>
                    <select id="ketersediaan" name="ketersediaan" class="w-36 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        <option value="tersedia" @selected($filter['ketersediaan'] === 'tersedia')>Tersedia</option>
                        <option value="habis" @selected($filter['ketersediaan'] === 'habis')>Habis</option>
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('perpustakaan.buku.impor') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0-4-4m4 4 4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
                    Impor
                </a>
                <a href="{{ route('perpustakaan.buku.ekspor.xlsx', request()->only(['q', 'kategori'])) }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Ekspor XLSX</a>
                <a href="{{ route('perpustakaan.buku.ekspor.csv', request()->only(['q', 'kategori'])) }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Ekspor CSV</a>
                <a href="{{ route('perpustakaan.label.index', request()->only(['q', 'kategori'])) }}" class="rounded-lg border border-indigo-200 bg-indigo-50 px-3.5 py-2 text-sm font-medium text-indigo-800 hover:bg-indigo-100">Label QR</a>
                <a href="{{ route('perpustakaan.pengaturan.edit') }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Pengaturan</a>
                <a href="{{ route('perpustakaan.buku.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Buku</a>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[780px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Judul</th>
                            <th class="px-5 py-3">Pengarang</th>
                            <th class="px-5 py-3">ISBN / Edisi</th>
                            <th class="px-5 py-3">Kategori / Rak</th>
                            <th class="px-5 py-3">Salinan</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($buku as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        @if ($item->cover_ada)
                                            <img src="{{ $item->cover_url }}" alt="Cover {{ $item->judul }}" class="h-12 w-9 shrink-0 rounded border border-slate-200 object-cover">
                                        @else
                                            <span class="flex h-12 w-9 shrink-0 items-center justify-center rounded border border-slate-200 bg-indigo-50 text-indigo-700">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-4 w-4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg>
                                            </span>
                                        @endif
                                        <div class="min-w-0">
                                            <a href="{{ route('perpustakaan.buku.show', $item) }}" class="font-medium text-slate-900 hover:text-indigo-700 hover:underline">{{ $item->judul }}</a>
                                            <p class="text-xs text-slate-500">{{ $item->penerbit }} {{ $item->tahun ? '('.$item->tahun.')' : '' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->pengarang }}</td>
                                <td class="px-5 py-3">
                                    <p class="font-mono text-xs text-slate-600">{{ $item->isbn ?? '-' }}</p>
                                    @if ($item->edisi)
                                        <p class="text-xs text-slate-500">{{ $item->edisi }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <p class="text-slate-700">{{ $item->label_kategori }}</p>
                                    <p class="text-xs text-slate-500">{{ $item->lokasi_rak ? 'Rak '.$item->lokasi_rak : '-' }}</p>
                                </td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $item->salinan_tersedia > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                        {{ $item->salinan_tersedia }} / {{ $item->jumlah_salinan }}
                                    </span>
                                    @if ($item->eksemplar_count > 0)
                                        <p class="mt-0.5 text-[11px] text-slate-500">{{ $item->eksemplar_count }} eksemplar</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('perpustakaan.label.pdf', ['buku_id' => $item->id]) }}" target="_blank" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Label QR</a>
                                        <a href="{{ route('perpustakaan.buku.show', $item) }}" class="rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-medium text-indigo-800 hover:bg-indigo-100">Eksemplar</a>
                                        <a href="{{ route('perpustakaan.buku.edit', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                                        <form method="POST" action="{{ route('perpustakaan.buku.destroy', $item) }}" onsubmit="return confirm('Hapus buku ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">Belum ada buku pada filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $buku->links() }}
        </div>
    </div>
@endsection
