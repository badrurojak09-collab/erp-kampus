@extends('layouts.app')

@section('judul', 'Pinjaman Saya')

@section('konten')
    <div class="space-y-4">
        <a href="{{ route('perpustakaan.katalog.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali ke katalog</a>

        @if ($anggota === null)
            <div class="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-800">
                Akun Anda belum terdaftar sebagai anggota perpustakaan. Hubungi pustakawan untuk pendaftaran.
            </div>
        @else
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">No. Anggota</p>
                <p class="text-lg font-semibold text-slate-900">{{ $anggota->nomor_anggota }}</p>
                <p class="text-xs text-slate-500">Denda Rp {{ number_format((float) $pengaturan->denda_per_hari, 0, ',', '.') }} per hari, lama pinjam {{ $pengaturan->lama_pinjam_hari }} hari.</p>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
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
