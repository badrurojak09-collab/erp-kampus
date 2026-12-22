@extends('layouts.app')

@section('judul', 'Kategori & Klasifikasi Buku')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-slate-600">Kelola klasifikasi DDC atau kategori bebas untuk koleksi buku perpustakaan.</p>
            <a href="{{ route('perpustakaan.buku.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                Data Buku
            </a>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-sm font-semibold text-slate-900">Tambah Kategori Baru</h2>
            @include('master.partials.kesalahan-validasi')
            <form method="POST" action="{{ route('perpustakaan.kategori.store') }}" class="grid gap-3 sm:grid-cols-12">
                @csrf
                <div class="sm:col-span-3">
                    <label for="kode" class="mb-1 block text-xs font-medium text-slate-600">Kode DDC (opsional)</label>
                    <input id="kode" name="kode" type="text" maxlength="30" value="{{ old('kode') }}" placeholder="Contoh: 005.133" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-4">
                    <label for="nama" class="mb-1 block text-xs font-medium text-slate-600">Nama Kategori</label>
                    <input id="nama" name="nama" type="text" maxlength="120" required value="{{ old('nama') }}" placeholder="Contoh: Pemrograman Komputer" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-3">
                    <label for="deskripsi" class="mb-1 block text-xs font-medium text-slate-600">Deskripsi (opsional)</label>
                    <input id="deskripsi" name="deskripsi" type="text" maxlength="1000" value="{{ old('deskripsi') }}" placeholder="Keterangan singkat" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="flex items-end sm:col-span-2">
                    <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah</button>
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Kode</th>
                            <th class="px-5 py-3">Nama Kategori</th>
                            <th class="px-5 py-3">Deskripsi</th>
                            <th class="px-5 py-3 text-center">Jumlah Buku</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($kategori as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ $item->kode ?? '-' }}</td>
                                <td class="px-5 py-3 font-medium text-slate-900">{{ $item->nama }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->deskripsi ?? '-' }}</td>
                                <td class="px-5 py-3 text-center">
                                    <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-800">{{ $item->buku_count }}</span>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex flex-wrap items-center justify-end gap-2">
                                        <details class="inline-block text-left">
                                            <summary class="cursor-pointer list-none rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</summary>
                                            <form method="POST" action="{{ route('perpustakaan.kategori.update', $item) }}" class="mt-2 flex flex-col gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:min-w-[260px]">
                                                @csrf
                                                @method('PUT')
                                                <input name="kode" type="text" maxlength="30" value="{{ $item->kode }}" placeholder="Kode DDC" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                                <input name="nama" type="text" maxlength="120" required value="{{ $item->nama }}" placeholder="Nama kategori" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                                <input name="deskripsi" type="text" maxlength="1000" value="{{ $item->deskripsi }}" placeholder="Deskripsi" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                                <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">Simpan</button>
                                            </form>
                                        </details>
                                        <form method="POST" action="{{ route('perpustakaan.kategori.destroy', $item) }}" onsubmit="return confirm('Hapus kategori ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-slate-500">Belum ada kategori atau klasifikasi buku.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $kategori->links() }}
        </div>
    </div>
@endsection
