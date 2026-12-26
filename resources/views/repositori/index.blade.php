@extends('layouts.app')

@section('judul', 'Repositori TA')

@section('konten')
<div class="space-y-5">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-semibold text-slate-900">Repositori Tugas Akhir</h2>
            <a href="{{ route('repositori.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Karya</a>
        </div>
        <form method="GET" class="mt-4 grid gap-3 md:grid-cols-5">
            <input name="q" value="{{ $filter['q'] ?? '' }}" placeholder="Cari judul/abstrak" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <select name="prodi_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Prodi</option>
                @foreach ($prodiList as $prodi)
                    <option value="{{ $prodi->id }}" @selected(($filter['prodi_id'] ?? '') == $prodi->id)>{{ $prodi->nama }}</option>
                @endforeach
            </select>
            <select name="jenis_karya" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Jenis</option>
                @foreach (['skripsi','tesis','laporan_magang','laporan_mbkm','produk','artikel','lain_lain'] as $jenis)
                    <option value="{{ $jenis }}" @selected(($filter['jenis_karya'] ?? '') === $jenis)>{{ $jenis }}</option>
                @endforeach
            </select>
            <input name="tahun" value="{{ $filter['tahun'] ?? '' }}" placeholder="Tahun" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium">Filter</button>
        </form>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-4 py-3 text-left font-semibold text-slate-700">Judul</th>
                    <th class="px-4 py-3 text-left font-semibold text-slate-700">Jenis</th>
                    <th class="px-4 py-3 text-left font-semibold text-slate-700">Mahasiswa</th>
                    <th class="px-4 py-3 text-left font-semibold text-slate-700">Status</th>
                    <th class="px-4 py-3 text-left font-semibold text-slate-700">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($karya as $item)
                    <tr>
                        <td class="px-4 py-3 text-slate-700">{{ $item->judul }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $item->jenis_karya }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $item->mahasiswa?->nama }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $item->status }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('repositori.show', $item) }}" class="text-indigo-600 hover:text-indigo-800">Detail</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{ $karya->links() }}
</div>
@endsection