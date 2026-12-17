@extends('layouts.app')

@section('judul', 'Laporan Keuangan')

@section('konten')
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <form method="GET" action="{{ route('keuangan.laporan.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="dari" class="mb-1 block text-xs font-medium text-slate-500">Dari Tanggal</label>
                    <input id="dari" name="dari" type="date" value="{{ $filter['dari'] }}"
                           class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="sampai" class="mb-1 block text-xs font-medium text-slate-500">Sampai Tanggal</label>
                    <input id="sampai" name="sampai" type="date" value="{{ $filter['sampai'] }}"
                           class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                @if (! auth()->user()->isOperatorProdi())
                    <div>
                        <label for="prodi_id" class="mb-1 block text-xs font-medium text-slate-500">Prodi</label>
                        <select id="prodi_id" name="prodi_id" class="w-44 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">Semua</option>
                            @foreach ($prodi as $item)
                                <option value="{{ $item->id }}" @selected($filter['prodi_id'] === $item->id)>{{ $item->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div>
                    <label for="jenis_tagihan_id" class="mb-1 block text-xs font-medium text-slate-500">Jenis Tagihan</label>
                    <select id="jenis_tagihan_id" name="jenis_tagihan_id" class="w-48 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach ($jenisTagihan as $jenis)
                            <option value="{{ $jenis->id }}" @selected($filter['jenis_tagihan_id'] === $jenis->id)>{{ $jenis->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
                <a href="{{ route('keuangan.laporan.csv', $filter) }}"
                   class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Ekspor Penerimaan CSV</a>
                <a href="{{ route('keuangan.laporan.pembayaran-csv', $filter) }}"
                   class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Ekspor Pembayaran CSV</a>
                <a href="{{ route('keuangan.laporan.tunggakan-csv', $filter) }}"
                   class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Ekspor Tunggakan CSV</a>
                <a href="{{ route('keuangan.laporan.xlsx', $filter) }}"
                   class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2 text-sm font-medium text-emerald-700 hover:bg-emerald-100">Ekspor Pembayaran XLSX</a>
                <a href="{{ route('keuangan.laporan.tunggakan-xlsx', $filter) }}"
                   class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2 text-sm font-medium text-emerald-700 hover:bg-emerald-100">Ekspor Tunggakan XLSX</a>
                <a href="{{ route('keuangan.laporan.cetak', $filter) }}" target="_blank" rel="noopener"
                   class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Cetak / PDF</a>
                <a href="{{ route('keuangan.laporan.pdf', $filter) }}"
                   class="rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-100">Unduh PDF</a>
            </form>
        </div>

        <div class="grid gap-3 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Penerimaan Periode</p>
                <p class="mt-1 text-xl font-semibold text-emerald-700">Rp {{ number_format($laporan['total_penerimaan'], 0, ',', '.') }}</p>
                <p class="text-xs text-slate-500">{{ $laporan['dari']->format('d/m/Y') }} - {{ $laporan['sampai']->format('d/m/Y') }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Total Tunggakan</p>
                <p class="mt-1 text-xl font-semibold text-rose-700">Rp {{ number_format($laporan['total_tunggakan'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Tagihan Lewat Jatuh Tempo</p>
                <p class="mt-1 text-xl font-semibold text-amber-700">{{ $laporan['jatuh_tempo']->count() }} tagihan</p>
            </div>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4 text-sm font-semibold text-slate-900">Penerimaan per Bulan</div>
                <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr><th class="px-5 py-2">Bulan</th><th class="px-5 py-2 text-right">Total</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($laporan['penerimaan_bulanan'] as $baris)
                            <tr><td class="px-5 py-2 text-slate-600">{{ $baris['bulan'] }}</td><td class="px-5 py-2 text-right text-slate-800">Rp {{ number_format($baris['total'], 0, ',', '.') }}</td></tr>
                        @empty
                            <tr><td colspan="2" class="px-5 py-6 text-center text-slate-500">Belum ada penerimaan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4 text-sm font-semibold text-slate-900">Penerimaan per Prodi</div>
                <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr><th class="px-5 py-2">Prodi</th><th class="px-5 py-2 text-right">Total</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($laporan['per_prodi'] as $baris)
                            <tr><td class="px-5 py-2 text-slate-600">{{ $baris['nama'] }}</td><td class="px-5 py-2 text-right text-slate-800">Rp {{ number_format($baris['total'], 0, ',', '.') }}</td></tr>
                        @empty
                            <tr><td colspan="2" class="px-5 py-6 text-center text-slate-500">Belum ada penerimaan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4 text-sm font-semibold text-slate-900">Penerimaan per Jenis Tagihan</div>
                <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr><th class="px-5 py-2">Jenis</th><th class="px-5 py-2 text-right">Total</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($laporan['per_jenis'] as $baris)
                            <tr><td class="px-5 py-2 text-slate-600">{{ $baris['nama'] }}</td><td class="px-5 py-2 text-right text-slate-800">Rp {{ number_format($baris['total'], 0, ',', '.') }}</td></tr>
                        @empty
                            <tr><td colspan="2" class="px-5 py-6 text-center text-slate-500">Belum ada penerimaan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4 text-sm font-semibold text-slate-900">Tagihan Jatuh Tempo</div>
                <div class="max-h-80 overflow-y-auto">
                    <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-2">Mahasiswa</th>
                                <th class="px-5 py-2">Jatuh Tempo</th>
                                <th class="px-5 py-2 text-right">Sisa</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($laporan['jatuh_tempo'] as $item)
                                <tr>
                                    <td class="px-5 py-2">
                                        <a href="{{ route('keuangan.tagihan.show', $item) }}" class="text-slate-700 hover:underline">
                                            {{ $item->mahasiswa?->nama }}
                                        </a>
                                        <span class="block text-xs text-slate-500">{{ $item->jenisTagihan?->nama }}</span>
                                    </td>
                                    <td class="px-5 py-2 text-slate-600">{{ $item->jatuh_tempo?->format('d/m/Y') }}</td>
                                    <td class="px-5 py-2 text-right text-slate-800">Rp {{ number_format($item->sisa(), 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-5 py-6 text-center text-slate-500">Tidak ada tagihan lewat jatuh tempo.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
