@extends('layouts.app')

@section('judul', 'Rekap Penerimaan')

@section('konten')
    <div class="space-y-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <form method="GET" action="{{ route('keuangan.rekap.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="dari" class="mb-1 block text-xs font-medium text-slate-500">Dari Tanggal</label>
                    <input id="dari" name="dari" type="date" value="{{ $filter['dari'] }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="sampai" class="mb-1 block text-xs font-medium text-slate-500">Sampai Tanggal</label>
                    <input id="sampai" name="sampai" type="date" value="{{ $filter['sampai'] }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Tampilkan</button>
                <a href="{{ route('keuangan.rekap.csv', $filter) }}" class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2 text-sm font-medium text-emerald-700 hover:bg-emerald-100">Ekspor CSV</a>
                <a href="{{ route('keuangan.rekap.xlsx', $filter) }}" class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2 text-sm font-medium text-emerald-700 hover:bg-emerald-100">Ekspor Excel</a>
                <a href="{{ route('keuangan.rekap.cetak', $filter) }}" target="_blank" rel="noopener" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Cetak / PDF</a>
                <a href="{{ route('keuangan.rekap.pdf', $filter) }}" class="rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-100">Unduh PDF</a>
            </form>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-600">Total penerimaan terverifikasi {{ \Illuminate\Support\Carbon::parse($filter['dari'])->format('d/m/Y') }} – {{ \Illuminate\Support\Carbon::parse($filter['sampai'])->format('d/m/Y') }}:</p>
            <p class="mt-1 text-xl font-semibold text-emerald-700">Rp {{ number_format($rekap['total'], 0, ',', '.') }}</p>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="sticky left-0 bg-slate-50 px-5 py-3">Jenis Tagihan</th>
                            @foreach ($rekap['bulan'] as $bulan)
                                <th class="px-5 py-3 text-right whitespace-nowrap">{{ $bulan }}</th>
                            @endforeach
                            <th class="px-5 py-3 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($rekap['jenis'] as $jenis)
                            <tr>
                                <td class="sticky left-0 bg-white px-5 py-3 font-medium text-slate-800">{{ $jenis }}</td>
                                @foreach ($rekap['bulan'] as $bulan)
                                    <td class="px-5 py-3 text-right whitespace-nowrap">Rp {{ number_format($rekap['matriks'][$jenis][$bulan] ?? 0, 0, ',', '.') }}</td>
                                @endforeach
                                <td class="px-5 py-3 text-right font-semibold whitespace-nowrap">Rp {{ number_format($rekap['total_jenis'][$jenis] ?? 0, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($rekap['bulan']) + 2 }}" class="px-5 py-8 text-center text-slate-500">Belum ada penerimaan pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-slate-50 font-semibold">
                        <tr>
                            <td class="sticky left-0 bg-slate-50 px-5 py-3">Total</td>
                            @foreach ($rekap['bulan'] as $bulan)
                                <td class="px-5 py-3 text-right whitespace-nowrap">Rp {{ number_format($rekap['total_bulan'][$bulan] ?? 0, 0, ',', '.') }}</td>
                            @endforeach
                            <td class="px-5 py-3 text-right whitespace-nowrap">Rp {{ number_format($rekap['total'], 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
@endsection
