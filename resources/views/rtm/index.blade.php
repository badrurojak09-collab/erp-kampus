@extends('layouts.app')

@section('judul', 'Rapat Tinjauan Manajemen (RTM)')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('rtm.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="q" class="mb-1 block text-xs font-medium text-slate-500">Cari agenda</label>
                    <input id="q" name="q" type="search" value="{{ $filter['q'] }}" class="w-44 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="tahun_akademik_id" class="mb-1 block text-xs font-medium text-slate-500">Tahun Akademik</label>
                    <select id="tahun_akademik_id" name="tahun_akademik_id" class="w-56 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach ($tahunAkademik as $tahun)
                            <option value="{{ $tahun->id }}" @selected((string) $filter['tahun_akademik_id'] === (string) $tahun->id)>{{ $tahun->label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('rtm.csv') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Ekspor CSV</a>
                @if ($bisaKelola)
                    <a href="{{ route('rtm.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah RTM</a>
                @endif
            </div>
        </div>

        <div class="poles-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Tanggal</th>
                            <th class="px-5 py-3">Tahun Akademik</th>
                            <th class="px-5 py-3">Agenda</th>
                            <th class="px-5 py-3">Peserta</th>
                            <th class="px-5 py-3 text-right">Tindak Lanjut</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($rtm as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="tabel-kartu-judul px-5 py-3 font-medium text-slate-800">{{ $item->tanggal?->format('d/m/Y') }} &middot; {{ \Illuminate\Support\Str::limit($item->agenda, 100) }}</td>
                                <td class="px-5 py-3 text-slate-600" data-label="Tahun Akademik">{{ $item->tahunAkademik?->label ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600" data-label="Peserta">{{ \Illuminate\Support\Str::limit($item->peserta ?? '-', 60) }}</td>
                                <td class="px-5 py-3 text-right text-slate-600" data-label="Tindak Lanjut">{{ $item->tindak_lanjut_count }}</td>
                                <td class="px-5 py-3 text-right" data-label="Aksi">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('rtm.show', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                        <a href="{{ route('rtm.pdf', $item) }}" target="_blank" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">PDF</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-8 text-center text-slate-500">Belum ada rapat tinjauan manajemen.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
