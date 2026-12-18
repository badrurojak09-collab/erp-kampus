@extends('layouts.app')

@section('judul', 'Laporan AMI')

@section('konten')
    <form method="GET" action="{{ route('ami.laporan.index') }}" class="mb-5 flex flex-wrap items-end gap-2 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div>
            <label for="periode_id" class="mb-1 block text-xs font-medium text-slate-500">Periode AMI</label>
            <select id="periode_id" name="periode_id" class="w-60 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">Semua periode</option>
                @foreach ($periode as $item)
                    <option value="{{ $item->id }}" @selected((string) $filter['periode_id'] === (string) $item->id)>{{ $item->nama }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
        <div class="ml-auto flex flex-wrap gap-2 text-xs">
            <a href="{{ route('ami.laporan.pdf', request()->query()) }}" target="_blank" class="rounded-lg border border-slate-300 px-3 py-2 font-medium text-slate-700 hover:bg-slate-100">Cetak PDF</a>
            <a href="{{ route('ami.laporan.csv', request()->query()) }}" class="rounded-lg border border-slate-300 px-3 py-2 font-medium text-slate-700 hover:bg-slate-100">Ekspor CSV</a>
            <a href="{{ route('ami.laporan.xlsx', request()->query()) }}" class="rounded-lg border border-slate-300 px-3 py-2 font-medium text-slate-700 hover:bg-slate-100">Ekspor XLSX</a>
        </div>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">Rekap AMI per Periode</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Periode</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Tugas</th>
                        <th class="px-5 py-3 text-right">Instrumen</th>
                        <th class="px-5 py-3 text-right">Skor Kesesuaian</th>
                        <th class="px-5 py-3 text-right">Temuan</th>
                        <th class="px-5 py-3 text-right">Mayor / Minor / Observasi</th>
                        <th class="px-5 py-3 text-right">Terbuka / Perbaikan / Selesai</th>
                        <th class="px-5 py-3 text-right">Tindakan Diterima</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rekap as $item)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-medium text-slate-800">{{ $item['nama'] }}<span class="block text-xs text-slate-500">{{ $item['periode_tanggal'] }}</span></td>
                            <td class="px-5 py-3 text-slate-600">{{ $item['status'] }}</td>
                            <td class="px-5 py-3 text-right text-slate-600">{{ $item['tugas'] }}</td>
                            <td class="px-5 py-3 text-right text-slate-600">{{ $item['instrumen'] }}</td>
                            <td class="px-5 py-3 text-right font-semibold text-slate-800">{{ number_format($item['skor'], 1, ',', '.') }}%</td>
                            <td class="px-5 py-3 text-right text-slate-600">{{ $item['temuan'] }}</td>
                            <td class="px-5 py-3 text-right text-slate-600">{{ $item['mayor'] }} / {{ $item['minor'] }} / {{ $item['observasi'] }}</td>
                            <td class="px-5 py-3 text-right text-slate-600">{{ $item['terbuka'] }} / {{ $item['dalam_perbaikan'] }} / {{ $item['selesai'] }}</td>
                            <td class="px-5 py-3 text-right text-slate-600">{{ $item['tindakan_diterima'] }} dari {{ $item['tindakan'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-5 py-8 text-center text-slate-500">Belum ada periode AMI.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
