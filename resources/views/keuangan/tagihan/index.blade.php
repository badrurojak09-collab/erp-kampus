@extends('layouts.app')

@section('judul', 'Tagihan Mahasiswa')

@section('konten')
    <div class="space-y-4">
        <div class="grid gap-3 sm:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Total Tagihan (filter)</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900">Rp {{ number_format($ringkasan['total'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Belum Lunas (filter)</p>
                <p class="mt-1 text-2xl font-semibold text-amber-700">{{ $ringkasan['belum_lunas'] }} tagihan</p>
            </div>
        </div>

        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('keuangan.tagihan.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="tahun_akademik_id" class="mb-1 block text-xs font-medium text-slate-500">Tahun Akademik</label>
                    <select id="tahun_akademik_id" name="tahun_akademik_id"
                            class="w-56 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach ($daftarTahun as $tahun)
                            <option value="{{ $tahun->id }}" @selected((int) $filter['tahun_akademik_id'] === $tahun->id)>{{ $tahun->label }}</option>
                        @endforeach
                    </select>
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
                    <label for="status" class="mb-1 block text-xs font-medium text-slate-500">Status</label>
                    <select id="status" name="status" class="w-40 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\Tagihan::STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($filter['status'] === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="q" class="mb-1 block text-xs font-medium text-slate-500">Cari</label>
                    <input id="q" name="q" type="search" value="{{ $filter['q'] }}" placeholder="NIM atau nama"
                           class="w-44 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>

            @if (auth()->user()->isAdminKeuangan())
                <a href="{{ route('keuangan.tagihan.generate.create') }}"
                   class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    Generate Tagihan
                </a>
            @endif
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Nomor</th>
                            <th class="px-5 py-3">Mahasiswa</th>
                            <th class="px-5 py-3">Jenis</th>
                            <th class="px-5 py-3">Jatuh Tempo</th>
                            <th class="px-5 py-3">Total</th>
                            <th class="px-5 py-3">Sisa</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($tagihan as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ $item->nomor }}</td>
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $item->mahasiswa?->nama }}</p>
                                    <p class="text-xs text-slate-500">{{ $item->mahasiswa?->nim }} &middot; {{ $item->mahasiswa?->prodi?->nama }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->jenisTagihan?->nama }}</td>
                                <td class="px-5 py-3 text-slate-600">
                                    {{ $item->jatuh_tempo?->format('d/m/Y') }}
                                    @if ($item->lewatJatuhTempo())
                                        <span class="ml-1 rounded bg-rose-100 px-1.5 py-0.5 text-xs font-semibold text-rose-700">Lewat</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-slate-700">Rp {{ number_format($item->total(), 0, ',', '.') }}</td>
                                <td class="px-5 py-3 font-medium text-slate-800">Rp {{ number_format($item->sisa(), 0, ',', '.') }}</td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold
                                        @class([
                                            'bg-rose-100 text-rose-800' => $item->status === 'belum_bayar',
                                            'bg-amber-100 text-amber-800' => $item->status === 'sebagian',
                                            'bg-emerald-100 text-emerald-800' => $item->status === 'lunas',
                                        ])">
                                        {{ $item->label_status }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('keuangan.tagihan.show', $item) }}"
                                       class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-10 text-center text-slate-500">Belum ada tagihan pada filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $tagihan->links() }}
        </div>
    </div>
@endsection
