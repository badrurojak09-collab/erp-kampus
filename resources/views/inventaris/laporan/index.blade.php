@extends('layouts.app')

@section('judul', 'Laporan Nilai Aset')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-slate-600">Ringkasan jumlah dan nilai aset per kategori.</p>
            <a href="{{ route('inventaris.aset.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Daftar Aset</a>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Jumlah Aset</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900">{{ number_format($totalAset, 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Total Nilai Perolehan</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900">Rp {{ number_format($totalNilai, 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Nilai Aset Aktif</p>
                <p class="mt-1 text-2xl font-semibold text-emerald-700">Rp {{ number_format($totalNilaiAktif, 0, ',', '.') }}</p>
                <p class="text-xs text-slate-500">Tanpa aset dihapuskan</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Aset Dihapuskan</p>
                <p class="mt-1 text-2xl font-semibold text-rose-600">{{ number_format($jumlahDihapuskan, 0, ',', '.') }}</p>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Kategori</th>
                            <th class="px-5 py-3">Jumlah</th>
                            <th class="px-5 py-3">Baik</th>
                            <th class="px-5 py-3">Rusak Ringan</th>
                            <th class="px-5 py-3">Rusak Berat</th>
                            <th class="px-5 py-3">Total Nilai</th>
                            <th class="px-5 py-3">Nilai Aktif</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($perKategori as $baris)
                            <tr>
                                <td class="px-5 py-3 font-medium text-slate-800">{{ $baris->kategori }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $baris->jumlah }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $baris->baik }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $baris->rusak_ringan }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $baris->rusak_berat }}</td>
                                <td class="px-5 py-3 text-slate-700">Rp {{ number_format((float) $baris->nilai, 0, ',', '.') }}</td>
                                <td class="px-5 py-3 text-slate-700">Rp {{ number_format((float) $baris->nilai_aktif, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-10 text-center text-slate-500">Belum ada data aset.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
