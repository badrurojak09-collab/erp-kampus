@extends('layouts.app')

@section('judul', 'Peminjaman Buku')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('perpustakaan.peminjaman.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="q" class="mb-1 block text-xs font-medium text-slate-500">Cari</label>
                    <input id="q" name="q" type="search" value="{{ $filter['q'] }}" placeholder="Judul atau no. anggota" class="w-52 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="status" class="mb-1 block text-xs font-medium text-slate-500">Status</label>
                    <select id="status" name="status" class="w-40 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        <option value="aktif" @selected($filter['status'] === 'aktif')>Masih Dipinjam</option>
                        <option value="terlambat" @selected($filter['status'] === 'terlambat')>Terlambat</option>
                        <option value="dikembalikan" @selected($filter['status'] === 'dikembalikan')>Dikembalikan</option>
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>

            <a href="{{ route('perpustakaan.peminjaman.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Catat Peminjaman</a>
        </div>

        <p class="text-xs text-slate-500">Denda Rp {{ number_format((float) $pengaturan->denda_per_hari, 0, ',', '.') }} per hari. Batas {{ $pengaturan->maks_pinjam }} buku, lama pinjam {{ $pengaturan->lama_pinjam_hari }} hari.</p>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Anggota</th>
                            <th class="px-5 py-3">Buku</th>
                            <th class="px-5 py-3">Pinjam</th>
                            <th class="px-5 py-3">Jatuh Tempo</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Denda</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($peminjaman as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $item->anggota?->nama }}</p>
                                    <p class="text-xs text-slate-500">{{ $item->anggota?->nomor_anggota }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-700">{{ $item->buku?->judul }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->tanggal_pinjam?->format('d/m/Y') }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->jatuh_tempo?->format('d/m/Y') }}</td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold
                                        @class([
                                            'bg-emerald-100 text-emerald-800' => $item->label_status === 'Dipinjam',
                                            'bg-amber-100 text-amber-800' => $item->label_status === 'Terlambat',
                                            'bg-slate-100 text-slate-600' => $item->label_status === 'Dikembalikan',
                                        ])">
                                        {{ $item->label_status }}
                                    </span>
                                    @if ($item->hari_terlambat > 0)
                                        <p class="mt-1 text-xs text-rose-600">{{ $item->hari_terlambat }} hari lewat</p>
                                    @endif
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
                                <td class="px-5 py-3 text-right">
                                    @if ($item->status === 'dipinjam')
                                        <form method="POST" action="{{ route('perpustakaan.peminjaman.kembalikan', $item) }}" onsubmit="return confirm('Catat pengembalian buku ini?');">
                                            @csrf
                                            <button type="submit" class="rounded-lg border border-emerald-200 px-3 py-1.5 text-xs font-medium text-emerald-700 hover:bg-emerald-50">Kembalikan</button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-500">{{ $item->tanggal_kembali?->format('d/m/Y') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-10 text-center text-slate-500">Belum ada peminjaman pada filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $peminjaman->links() }}
        </div>
    </div>
@endsection
