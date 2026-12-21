@extends('layouts.app')

@section('judul', 'Jurnal Umum')

@section('konten')
    <div class="space-y-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <form method="GET" action="{{ route('keuangan.jurnal.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="dari" class="mb-1 block text-xs font-medium text-slate-500">Dari Tanggal</label>
                    <input id="dari" name="dari" type="date" value="{{ $filter['dari'] }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="sampai" class="mb-1 block text-xs font-medium text-slate-500">Sampai Tanggal</label>
                    <input id="sampai" name="sampai" type="date" value="{{ $filter['sampai'] }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="akun_id" class="mb-1 block text-xs font-medium text-slate-500">Akun</label>
                    <select id="akun_id" name="akun_id" class="w-52 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua Akun</option>
                        @foreach ($akun as $item)
                            <option value="{{ $item->id }}" @selected($filter['akun_id'] === $item->id)>{{ $item->kode }} - {{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="sumber" class="mb-1 block text-xs font-medium text-slate-500">Sumber</label>
                    <select id="sumber" name="sumber" class="w-40 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach ($sumber as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($filter['sumber'] === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Tampilkan</button>
                <a href="{{ route('keuangan.jurnal.cetak', $filter) }}" target="_blank" rel="noopener" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Cetak / PDF</a>
                <a href="{{ route('keuangan.jurnal.pdf', $filter) }}" class="rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-100">Unduh PDF</a>
            </form>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Tanggal</th>
                            <th class="px-5 py-3">Nomor</th>
                            <th class="px-5 py-3">Keterangan</th>
                            <th class="px-5 py-3">Sumber</th>
                            <th class="px-5 py-3 text-right">Debit</th>
                            <th class="px-5 py-3 text-right">Kredit</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($jurnal as $item)
                            <tr>
                                <td class="px-5 py-3 text-slate-600">{{ $item->tanggal?->format('d/m/Y') }}</td>
                                <td class="px-5 py-3 font-mono text-xs text-slate-700">{{ $item->nomor }}</td>
                                <td class="px-5 py-3 text-slate-700">{{ $item->keterangan }}</td>
                                <td class="px-5 py-3 text-xs text-slate-600">{{ $item->label_sumber }}</td>
                                <td class="px-5 py-3 text-right text-slate-800">Rp {{ number_format($item->total_debit, 0, ',', '.') }}</td>
                                <td class="px-5 py-3 text-right text-slate-800">Rp {{ number_format($item->total_kredit, 0, ',', '.') }}</td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('keuangan.jurnal.show', $item) }}" class="text-xs font-medium text-emerald-700 hover:underline">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-slate-500">Belum ada jurnal pada filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $jurnal->links() }}
        </div>
    </div>
@endsection
