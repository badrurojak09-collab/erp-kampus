@extends('layouts.app')

@section('judul', 'Temuan Audit AMI')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('ami.temuan.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="q" class="mb-1 block text-xs font-medium text-slate-500">Cari</label>
                    <input id="q" name="q" type="search" value="{{ $filter['q'] }}" placeholder="Uraian temuan" class="w-44 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="periode_id" class="mb-1 block text-xs font-medium text-slate-500">Periode</label>
                    <select id="periode_id" name="periode_id" class="w-48 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach ($periode as $item)
                            <option value="{{ $item->id }}" @selected((string) $filter['periode_id'] === (string) $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="kategori" class="mb-1 block text-xs font-medium text-slate-500">Kategori</label>
                    <select id="kategori" name="kategori" class="w-32 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\AmiTemuan::opsiKategori() as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($filter['kategori'] === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="mb-1 block text-xs font-medium text-slate-500">Status</label>
                    <select id="status" name="status" class="w-40 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\AmiTemuan::opsiStatus() as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($filter['status'] === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>
            @if ($bisaKelola)
                <a href="{{ route('ami.temuan.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Catat Temuan</a>
            @endif
        </div>

        <div class="poles-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Tanggal</th>
                            <th class="px-5 py-3">Periode</th>
                            <th class="px-5 py-3">Uraian Temuan</th>
                            <th class="px-5 py-3">Kategori</th>
                            <th class="px-5 py-3">Unit / Prodi</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Tindakan</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($temuan as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 text-slate-600" data-label="Tanggal">{{ $item->tanggal?->format('d/m/Y') }}</td>
                                <td class="px-5 py-3 text-slate-600" data-label="Periode">{{ $item->periode?->nama ?? '-' }}</td>
                                <td class="tabel-kartu-judul px-5 py-3 font-medium text-slate-800">{{ \Illuminate\Support\Str::limit($item->uraian, 90) }}</td>
                                <td class="px-5 py-3" data-label="Kategori">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $item->kategori === 'mayor' ? 'bg-rose-100 text-rose-800' : ($item->kategori === 'minor' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600') }}">{{ $item->label_kategori }}</span>
                                </td>
                                <td class="px-5 py-3 text-slate-600" data-label="Unit / Prodi">{{ $item->prodi?->nama_lengkap ?? $item->unitKerja?->nama ?? 'Institusi' }}</td>
                                <td class="px-5 py-3" data-label="Status">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $item->status === 'selesai' ? 'bg-emerald-100 text-emerald-800' : ($item->status === 'dalam_perbaikan' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">{{ $item->label_status }}</span>
                                </td>
                                <td class="px-5 py-3 text-right text-slate-600" data-label="Tindakan">{{ $item->tindakan_count }}</td>
                                <td class="px-5 py-3 text-right" data-label="Aksi">
                                    <a href="{{ route('ami.temuan.show', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-5 py-8 text-center text-slate-500">Belum ada temuan audit.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
