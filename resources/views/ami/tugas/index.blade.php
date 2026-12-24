@extends('layouts.app')

@section('judul', 'Jadwal &amp; Tugas Audit')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('ami.tugas.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="periode_id" class="mb-1 block text-xs font-medium text-slate-500">Periode</label>
                    <select id="periode_id" name="periode_id" class="w-56 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach ($periode as $item)
                            <option value="{{ $item->id }}" @selected((string) $filter['periode_id'] === (string) $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="mb-1 block text-xs font-medium text-slate-500">Status</label>
                    <select id="status" name="status" class="w-40 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\AmiTugas::STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($filter['status'] === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>
            @if ($bisaKelola)
                <a href="{{ route('ami.tugas.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Tugas</a>
            @endif
        </div>

        <div class="poles-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Tanggal</th>
                            <th class="px-5 py-3">Periode</th>
                            <th class="px-5 py-3">Auditor</th>
                            <th class="px-5 py-3">Unit / Prodi</th>
                            <th class="px-5 py-3">Ruang</th>
                            <th class="px-5 py-3">Status</th>
                            @if ($bisaKelola)
                                <th class="px-5 py-3 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($tugas as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="tabel-kartu-judul px-5 py-3 font-medium text-slate-800">{{ $item->tanggal?->format('d/m/Y') }}</td>
                                <td class="px-5 py-3 text-slate-600" data-label="Periode">{{ $item->periode?->nama ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600" data-label="Auditor">{{ $item->auditor?->nama ?? '-' }}@if ($item->auditor?->is_ketua) <span class="text-xs text-indigo-600">(Ketua)</span>@endif</td>
                                <td class="px-5 py-3 text-slate-600" data-label="Unit / Prodi">{{ $item->prodi?->nama_lengkap ?? $item->unitKerja?->nama ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600" data-label="Ruang">{{ $item->ruang ?? '-' }}</td>
                                <td class="px-5 py-3" data-label="Status"><span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">{{ $item->label_status }}</span></td>
                                @if ($bisaKelola)
                                    <td class="px-5 py-3 text-right" data-label="Aksi">
                                        <div class="flex justify-end gap-2">
                                            <a href="{{ route('ami.tugas.edit', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                                            <form method="POST" action="{{ route('ami.tugas.destroy', $item) }}" onsubmit="return confirm('Hapus jadwal tugas ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-lg border border-rose-300 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $bisaKelola ? 7 : 6 }}" class="px-5 py-8 text-center text-slate-500">Belum ada jadwal tugas audit.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
