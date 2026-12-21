@extends('layouts.app')

@section('judul', 'Transkrip MBKM')

@section('konten')
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">Transkrip MBKM</p>
                    <h2 class="mt-1 text-lg font-semibold text-slate-900">{{ $mahasiswa->nama }}</h2>
                    <p class="text-sm text-slate-500">{{ $mahasiswa->nim }} &middot; {{ $mahasiswa->prodi?->nama }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('transkrip.index') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">Buka Transkrip Akademik</a>
                    <a href="{{ route('mbkm.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
                </div>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h3 class="text-sm font-semibold text-slate-900">Nilai Konversi MBKM Disetujui</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Program</th>
                            <th class="px-5 py-3">Kode</th>
                            <th class="px-5 py-3">Mata Kuliah</th>
                            <th class="px-5 py-3">SKS</th>
                            <th class="px-5 py-3">Nilai</th>
                            <th class="px-5 py-3">Huruf</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($konversi as $item)
                            <tr>
                                <td class="px-5 py-3 text-slate-600">{{ $item->pendaftar?->program?->nama ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->mataKuliah?->kode }}</td>
                                <td class="px-5 py-3">{{ $item->mataKuliah?->nama }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->sks }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->nilai_angka !== null ? number_format($item->nilai_angka, 2, ',', '.') : '-' }}</td>
                                <td class="px-5 py-3 font-semibold text-slate-800">{{ $item->nilai_huruf ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-8 text-center text-slate-500">Belum ada nilai MBKM yang disetujui.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
