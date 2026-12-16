@extends('layouts.app')

@section('judul', 'Data Pendaftar PMB')

@section('konten')
    <div class="mb-5 max-w-2xl">
        @include('pmb.partials.tautan-publik', ['idUnik' => 'pendaftar'])
    </div>

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-500">Total {{ $pendaftaran->total() }} pendaftar sesuai filter.</p>
        <a href="{{ route('pmb.publik.create') }}" target="_blank" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
            Buka Formulir Publik
        </a>
    </div>

    <form method="GET" action="{{ route('pmb.pendaftaran.index') }}" class="mb-5 grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-6">
        <input type="text" name="q" value="{{ $filter['q'] }}" placeholder="Cari nomor, nama, NIK, email"
               class="rounded-lg border border-slate-300 px-3 py-2 text-sm lg:col-span-2">
        <select name="gelombang_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua gelombang</option>
            @foreach ($gelombang as $g)
                <option value="{{ $g->id }}" @selected((string) $filter['gelombang_id'] === (string) $g->id)>{{ $g->nama }}</option>
            @endforeach
        </select>
        <select name="prodi_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua prodi</option>
            @foreach ($prodi as $p)
                <option value="{{ $p->id }}" @selected((string) $filter['prodi_id'] === (string) $p->id)>{{ $p->nama_lengkap }}</option>
            @endforeach
        </select>
        <select name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua status</option>
            @foreach (\App\Models\PendaftaranPmb::STATUS as $nilai => $label)
                <option value="{{ $nilai }}" @selected($filter['status'] === $nilai)>{{ $label }}</option>
            @endforeach
        </select>
        <div class="flex gap-2">
            <input type="hidden" name="jalur_id" value="{{ $filter['jalur_id'] }}">
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Filter</button>
            <a href="{{ route('pmb.pendaftaran.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Reset</a>
        </div>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Nomor</th>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">Gelombang / Jalur</th>
                        <th class="px-4 py-3">Pilihan 1</th>
                        <th class="px-4 py-3">Skor Akhir</th>
                        <th class="px-4 py-3">Peringkat</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($pendaftaran as $item)
                        @php
                            $warna = match ($item->status) {
                                'lulus', 'daftar_ulang' => 'bg-emerald-100 text-emerald-800',
                                'cadangan' => 'bg-amber-100 text-amber-800',
                                'tidak_lulus', 'gugur' => 'bg-rose-100 text-rose-800',
                                'terverifikasi' => 'bg-sky-100 text-sky-800',
                                default => 'bg-slate-100 text-slate-700',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $item->nomor_pendaftaran }}</td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-800">{{ $item->nama }}</p>
                                <p class="text-xs text-slate-500">{{ $item->asal_sekolah }}</p>
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                <p>{{ $item->gelombang?->nama }}</p>
                                <p class="text-xs text-slate-500">{{ $item->jalur?->nama }}</p>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $item->prodiPilihan1?->nama_lengkap }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $item->skor_akhir !== null ? number_format((float) $item->skor_akhir, 2, ',', '.') : '-' }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $item->peringkat ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $warna }}">{{ $item->label_status }}</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('pmb.pendaftaran.show', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-8 text-center text-slate-500">Belum ada pendaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($pendaftaran->hasPages())
            <div class="border-t border-slate-100 px-5 py-3">{{ $pendaftaran->links() }}</div>
        @endif
    </div>
@endsection
