@extends('layouts.app')

@section('judul', 'Inventaris Aset')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('inventaris.aset.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="q" class="mb-1 block text-xs font-medium text-slate-500">Cari</label>
                    <input id="q" name="q" type="search" value="{{ $filter['q'] }}" placeholder="Kode, nama, lokasi" class="w-48 rounded-lg border border-slate-300 px-3 py-2 text-sm">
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
                <div>
                    <label for="kondisi" class="mb-1 block text-xs font-medium text-slate-500">Kondisi</label>
                    <select id="kondisi" name="kondisi" class="w-36 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\Aset::KONDISI as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($filter['kondisi'] === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="mb-1 block text-xs font-medium text-slate-500">Status</label>
                    <select id="status" name="status" class="w-36 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\Aset::STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($filter['status'] === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>

            <div class="flex gap-2">
                <a href="{{ route('inventaris.laporan.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Laporan Nilai</a>
                <a href="{{ route('inventaris.aset.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Aset</a>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Kode</th>
                            <th class="px-5 py-3">Nama</th>
                            <th class="px-5 py-3">Kategori</th>
                            <th class="px-5 py-3">Lokasi</th>
                            <th class="px-5 py-3">Kondisi</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Harga Perolehan</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($aset as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ $item->kode_aset }}</td>
                                <td class="px-5 py-3 font-medium text-slate-800">{{ $item->nama }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->kategori }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->lokasi }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->label_kondisi }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->label_status }}</td>
                                <td class="px-5 py-3 text-slate-700">Rp {{ number_format((float) $item->harga_perolehan, 0, ',', '.') }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('inventaris.aset.show', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                        <a href="{{ route('inventaris.aset.edit', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-5 py-10 text-center text-slate-500">Belum ada aset pada filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $aset->links() }}
        </div>
    </div>
@endsection
