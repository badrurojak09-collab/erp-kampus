@extends('layouts.app')

@section('judul', 'Laporan AMI')

@section('konten')
    <form method="GET" action="{{ route('ami.laporan.index') }}" class="poles-card mb-6 flex flex-wrap items-end gap-3 p-4 sm:p-5">
        <div>
            <label for="periode_id" class="mb-1 block text-xs font-medium text-slate-500">Periode AMI</label>
            <select id="periode_id" name="periode_id" class="w-60 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">Semua periode</option>
                @foreach ($periode as $item)
                    <option value="{{ $item->id }}" @selected((string) $filter['periode_id'] === (string) $item->id)>{{ $item->nama }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="poles-btn poles-btn-primary">Tampilkan</button>
        <div class="ml-auto flex flex-wrap gap-2 text-xs">
            <a href="{{ route('ami.laporan.pdf', request()->query()) }}" target="_blank" class="rounded-full border border-slate-300 px-3 py-2 font-medium text-slate-700 hover:bg-slate-100">Cetak PDF</a>
            <a href="{{ route('ami.laporan.csv', request()->query()) }}" class="rounded-full border border-slate-300 px-3 py-2 font-medium text-slate-700 hover:bg-slate-100">Ekspor CSV</a>
            <a href="{{ route('ami.laporan.xlsx', request()->query()) }}" class="rounded-full border border-slate-300 px-3 py-2 font-medium text-slate-700 hover:bg-slate-100">Ekspor XLSX</a>
        </div>
    </form>

    <div class="poles-card overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="poles-heading-md">Rekap AMI per Periode</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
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
                            <td class="tabel-kartu-judul px-5 py-3 font-medium text-slate-800">{{ $item['nama'] }}<span class="block text-xs font-medium text-slate-500">{{ $item['periode_tanggal'] }}</span></td>
                            <td class="px-5 py-3 text-slate-600" data-label="Status">{{ $item['status'] }}</td>
                            <td class="px-5 py-3 text-right text-slate-600" data-label="Tugas">{{ $item['tugas'] }}</td>
                            <td class="px-5 py-3 text-right text-slate-600" data-label="Instrumen">{{ $item['instrumen'] }}</td>
                            <td class="px-5 py-3 text-right font-semibold text-slate-800" data-label="Skor Kesesuaian">{{ number_format($item['skor'], 1, ',', '.') }}%</td>
                            <td class="px-5 py-3 text-right text-slate-600" data-label="Temuan">{{ $item['temuan'] }}</td>
                            <td class="px-5 py-3 text-right text-slate-600" data-label="Mayor / Minor / Observasi">{{ $item['mayor'] }} / {{ $item['minor'] }} / {{ $item['observasi'] }}</td>
                            <td class="px-5 py-3 text-right text-slate-600" data-label="Terbuka / Perbaikan / Selesai">{{ $item['terbuka'] }} / {{ $item['dalam_perbaikan'] }} / {{ $item['selesai'] }}</td>
                            <td class="px-5 py-3 text-right text-slate-600" data-label="Tindakan Diterima">{{ $item['tindakan_diterima'] }} dari {{ $item['tindakan'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-5 py-8 text-center text-slate-500">Belum ada periode AMI.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
