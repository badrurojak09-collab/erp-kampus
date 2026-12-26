@extends('layouts.app')

@section('judul', 'Administrasi Repositori')

@section('konten')
<div class="space-y-5">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-semibold text-slate-900">Administrasi Repositori TA</h2>
            <div class="flex gap-2">
                <a href="{{ route('repositori.export.csv') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Ekspor CSV</a>
                <a href="{{ route('repositori.export.xlsx') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Ekspor XLSX</a>
            </div>
        </div>
        <div class="mt-4 grid gap-3 md:grid-cols-3 text-sm">
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">Belum diverifikasi: {{ $statistik['belum_verifikasi'] }}</div>
        </div>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-4 py-3 text-left font-semibold text-slate-700">Judul</th>
                    <th class="px-4 py-3 text-left font-semibold text-slate-700">Mahasiswa</th>
                    <th class="px-4 py-3 text-left font-semibold text-slate-700">Status</th>
                    <th class="px-4 py-3 text-left font-semibold text-slate-700">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($karya as $item)
                    <tr>
                        <td class="px-4 py-3 text-slate-700">{{ $item->judul }}</td>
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