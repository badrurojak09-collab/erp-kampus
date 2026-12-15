@extends('layouts.app')

@section('judul', 'Tagihan Saya')

@section('konten')
    <div class="space-y-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">Keuangan</p>
            <h2 class="text-lg font-semibold text-slate-900">{{ $mahasiswa->nama }}</h2>
            <p class="text-sm text-slate-500">{{ $mahasiswa->nim }} &middot; {{ $mahasiswa->prodi?->nama }} &middot; Angkatan {{ $mahasiswa->angkatan }}</p>
        </div>

        <div class="grid gap-3 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Total Tagihan</p>
                <p class="mt-1 text-xl font-semibold text-slate-900">Rp {{ number_format($totalTagihan, 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Sudah Dibayar</p>
                <p class="mt-1 text-xl font-semibold text-emerald-700">Rp {{ number_format($totalDibayar, 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Tunggakan</p>
                <p class="mt-1 text-xl font-semibold {{ $totalTunggakan > 0 ? 'text-rose-700' : 'text-slate-900' }}">Rp {{ number_format($totalTunggakan, 0, ',', '.') }}</p>
            </div>
        </div>

        @if ($totalTunggakan > 0)
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                Ada tunggakan. Pengajuan KRS dapat diblokir sampai tagihan dilunasi atau admin keuangan memberi override.
            </div>
        @endif

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Nomor</th>
                            <th class="px-5 py-3">Jenis</th>
                            <th class="px-5 py-3">Periode</th>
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
                                <td class="px-5 py-3 text-slate-700">{{ $item->jenisTagihan?->nama }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->tahunAkademik?->label }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->jatuh_tempo?->format('d/m/Y') }}</td>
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
                                <td colspan="8" class="px-5 py-10 text-center text-slate-500">Belum ada tagihan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $tagihan->links() }}
        </div>
    </div>
@endsection
