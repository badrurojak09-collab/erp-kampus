@extends('layouts.app')

@section('judul', 'Pinjaman Saya')

@section('konten')
    <div class="space-y-4">
        <a href="{{ route('perpustakaan.katalog.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-600 hover:text-slate-900">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke katalog
        </a>

        @if ($anggota === null)
            <div class="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-800">
                Akun Anda belum terdaftar sebagai anggota perpustakaan. Hubungi pustakawan untuk pendaftaran.
            </div>
        @else
            <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div>
                    <p class="text-xs uppercase tracking-wide text-slate-500">No. Anggota</p>
                    <div class="mt-0.5 flex flex-wrap items-center gap-2">
                        <p class="font-mono text-lg font-bold text-slate-900">{{ $anggota->nomor_anggota }}</p>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold
                            @class([
                                'bg-emerald-100 text-emerald-800' => $anggota->status_efektif === 'aktif',
                                'bg-rose-100 text-rose-800' => $anggota->status_efektif === 'blokir',
                                'bg-slate-100 text-slate-600' => $anggota->status_efektif === 'nonaktif',
                            ])">
                            {{ $anggota->label_status }}
                        </span>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">
                        Masa berlaku: {{ $anggota->masa_berlaku?->format('d/m/Y') ?? 'Selama aktif' }} &middot;
                        Denda Rp {{ number_format((float) $pengaturan->denda_per_hari, 0, ',', '.') }}/hari, lama pinjam {{ $pengaturan->lama_pinjam_hari }} hari.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('perpustakaan.kartu-saya') }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v8H6z"/></svg>
                        Cetak Kartu Anggota (PDF)
                    </a>
                </div>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[680px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Buku</th>
                                <th class="px-5 py-3">Tanggal Pinjam</th>
                                <th class="px-5 py-3">Jatuh Tempo</th>
                                <th class="px-5 py-3">Tanggal Kembali</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3">Denda</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($peminjaman as $item)
                                <tr>
                                    <td class="px-5 py-3 font-medium text-slate-800">{{ $item->buku?->judul }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ $item->tanggal_pinjam?->format('d/m/Y') }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ $item->jatuh_tempo?->format('d/m/Y') }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ $item->tanggal_kembali?->format('d/m/Y') ?? '-' }}</td>
                                    <td class="px-5 py-3">
                                        <span class="rounded-full px-2 py-0.5 text-xs font-semibold
                                            @class([
                                                'bg-emerald-100 text-emerald-800' => $item->label_status === 'Dipinjam',
                                                'bg-amber-100 text-amber-800' => $item->label_status === 'Terlambat',
                                                'bg-slate-100 text-slate-600' => $item->label_status === 'Dikembalikan',
                                            ])">
                                            {{ $item->label_status }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3 text-slate-700">
                                        @if ($item->status === 'dikembalikan')
                                            Rp {{ number_format((float) $item->denda, 0, ',', '.') }}
                                        @elseif ($item->hari_terlambat > 0)
                                            <span class="text-rose-600">Rp {{ number_format($item->hari_terlambat * (float) $pengaturan->denda_per_hari, 0, ',', '.') }}</span>
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">Belum ada pinjaman.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $peminjaman->links() }}
            </div>
        @endif
    </div>
@endsection
