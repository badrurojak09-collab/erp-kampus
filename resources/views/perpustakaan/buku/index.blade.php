@extends('layouts.app')

@section('judul', 'Data Buku')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('perpustakaan.buku.index') }}" class="flex flex-wrap items-end gap-2">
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
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>

            <div class="flex gap-2">
                <a href="{{ route('perpustakaan.pengaturan.edit') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Pengaturan</a>
                <a href="{{ route('perpustakaan.buku.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Buku</a>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Judul</th>
                            <th class="px-5 py-3">Pengarang</th>
                            <th class="px-5 py-3">ISBN</th>
                            <th class="px-5 py-3">Kategori</th>
                            <th class="px-5 py-3">Salinan</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($buku as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $item->judul }}</p>
                                    <p class="text-xs text-slate-500">{{ $item->penerbit }} {{ $item->tahun ? '('.$item->tahun.')' : '' }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->pengarang }}</td>
                                <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ $item->isbn ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->kategori ?? '-' }}</td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $item->salinan_tersedia > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                        {{ $item->salinan_tersedia }} / {{ $item->jumlah_salinan }}
                                    </span>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex justify-end gap-2">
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
