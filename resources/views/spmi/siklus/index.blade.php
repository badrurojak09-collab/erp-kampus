@extends('layouts.app')

@section('judul', 'Siklus PPEPP')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('spmi.siklus.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="tahun_akademik_id" class="mb-1 block text-xs font-medium text-slate-500">Tahun Akademik</label>
                    <select id="tahun_akademik_id" name="tahun_akademik_id" class="w-56 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach ($tahunAkademik as $tahun)
                            <option value="{{ $tahun->id }}" @selected((string) $filter['tahun_akademik_id'] === (string) $tahun->id)>{{ $tahun->label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="mb-1 block text-xs font-medium text-slate-500">Status</label>
                    <select id="status" name="status" class="w-40 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\SpmiSiklus::STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($filter['status'] === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>

            @if ($bisaKelola)
                <a href="{{ route('spmi.siklus.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Buat Siklus</a>
            @endif
        </div>

        <div class="poles-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Nama Siklus</th>
                            <th class="px-5 py-3">Periode</th>
                            <th class="px-5 py-3">Tahun Akademik</th>
                            <th class="px-5 py-3">Jadwal</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Sasaran</th>
                            <th class="px-5 py-3">Progres PPEPP</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($siklus as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="tabel-kartu-judul px-5 py-3 font-medium text-slate-800">{{ $item->nama }}</td>
                                <td class="px-5 py-3 text-slate-600" data-label="Periode">{{ $item->periode }}</td>
                                <td class="px-5 py-3 text-slate-600" data-label="Tahun Akademik">{{ $item->tahunAkademik?->label ?? '-' }}</td>
                                <td class="px-5 py-3 text-xs text-slate-600" data-label="Jadwal">
                                    {{ $item->tanggal_mulai?->format('d/m/Y') ?? '-' }} s.d. {{ $item->tanggal_selesai?->format('d/m/Y') ?? '-' }}
                                </td>
                                <td class="px-5 py-3" data-label="Status">
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">{{ $item->label_status }}</span>
                                </td>
                                <td class="px-5 py-3 text-slate-600" data-label="Sasaran">{{ $item->items->count() }}</td>
                                <td class="px-5 py-3" data-label="Progres PPEPP">
                                    <div class="h-2 w-28 overflow-hidden rounded-full bg-slate-100">
                                        <div class="h-2 rounded-full bg-indigo-600" style="width: {{ $item->persentase_progres }}%"></div>
                                    </div>
                                    <span class="text-xs text-slate-500">{{ $item->persentase_progres }}%</span>
                                </td>
                                <td class="px-5 py-3 text-right" data-label="Aksi">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('spmi.siklus.show', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                        <a href="{{ route('spmi.siklus.pdf', $item) }}" target="_blank" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">PDF</a>
                                        @if ($bisaKelola)
                                            <a href="{{ route('spmi.siklus.edit', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-5 py-8 text-center text-slate-500">Belum ada siklus PPEPP.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
