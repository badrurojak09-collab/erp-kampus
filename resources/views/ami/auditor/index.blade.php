@extends('layouts.app')

@section('judul', 'Auditor AMI')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('ami.auditor.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="q" class="mb-1 block text-xs font-medium text-slate-500">Cari</label>
                    <input id="q" name="q" type="search" value="{{ $filter['q'] }}" placeholder="Nama auditor" class="w-48 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>
            @if ($bisaKelola)
                <a href="{{ route('ami.auditor.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Auditor</a>
            @endif
        </div>

        <div class="poles-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Nama</th>
                            <th class="px-5 py-3">Pegawai/Dosen</th>
                            <th class="px-5 py-3">Unit Kerja</th>
                            <th class="px-5 py-3">Sertifikat</th>
                            <th class="px-5 py-3">Peran</th>
                            @if ($bisaKelola)
                                <th class="px-5 py-3 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($auditor as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="tabel-kartu-judul px-5 py-3 font-medium text-slate-800">{{ $item->nama }}</td>
                                <td class="px-5 py-3 text-slate-600" data-label="Pegawai/Dosen">{{ $item->pegawai?->nama ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600" data-label="Unit Kerja">{{ $item->unitKerja?->nama ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600" data-label="Sertifikat">{{ $item->sertifikat ?? '-' }}</td>
                                <td class="px-5 py-3" data-label="Peran">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $item->is_ketua ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-100 text-slate-600' }}">{{ $item->is_ketua ? 'Ketua Auditor' : 'Auditor' }}</span>
                                </td>
                                @if ($bisaKelola)
                                    <td class="px-5 py-3 text-right" data-label="Aksi">
                                        <div class="flex justify-end gap-2">
                                            <a href="{{ route('ami.auditor.edit', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                                            <form method="POST" action="{{ route('ami.auditor.destroy', $item) }}" onsubmit="return confirm('Hapus auditor ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-lg border border-rose-300 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $bisaKelola ? 6 : 5 }}" class="px-5 py-8 text-center text-slate-500">Belum ada auditor.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
