@extends('layouts.app')

@section('judul', 'Verifikasi Pembayaran')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('keuangan.pembayaran.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="status" class="mb-1 block text-xs font-medium text-slate-500">Status</label>
                    <select id="status" name="status" class="w-52 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="menunggu" @selected($status === 'menunggu')>Menunggu Verifikasi</option>
                        <option value="terverifikasi" @selected($status === 'terverifikasi')>Terverifikasi</option>
                        <option value="ditolak" @selected($status === 'ditolak')>Ditolak</option>
                        <option value="semua" @selected($status === 'semua')>Semua</option>
                    </select>
                </div>
                @if (! auth()->user()->isOperatorProdi())
                    <div>
                        <label for="prodi_id" class="mb-1 block text-xs font-medium text-slate-500">Prodi</label>
                        <select id="prodi_id" name="prodi_id" class="w-44 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">Semua</option>
                            @foreach ($prodi as $item)
                                <option value="{{ $item->id }}" @selected($prodiId === $item->id)>{{ $item->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>

            <p class="text-sm text-slate-600">{{ $menunggu }} pembayaran menunggu verifikasi.</p>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Tanggal</th>
                            <th class="px-5 py-3">Mahasiswa</th>
                            <th class="px-5 py-3">Tagihan</th>
                            <th class="px-5 py-3">Referensi</th>
                            <th class="px-5 py-3">Nominal</th>
                            <th class="px-5 py-3">Status</th>
                            @if (auth()->user()->isAdminKeuangan())
                                <th class="px-5 py-3 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($pembayaran as $bayar)
                            <tr>
                                <td class="px-5 py-3 text-slate-600">{{ $bayar->tanggal_bayar?->format('d/m/Y') }}</td>
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $bayar->tagihan?->mahasiswa?->nama }}</p>
                                    <p class="text-xs text-slate-500">{{ $bayar->tagihan?->mahasiswa?->nim }} &middot; {{ $bayar->tagihan?->mahasiswa?->prodi?->nama }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-600">
                                    <a href="{{ route('keuangan.tagihan.show', $bayar->tagihan_id) }}" class="text-indigo-700 hover:underline">
                                        {{ $bayar->tagihan?->jenisTagihan?->nama }}
                                    </a>
                                    <span class="block font-mono text-xs">{{ $bayar->tagihan?->nomor }}</span>
                                </td>
                                <td class="px-5 py-3">
                                    <p class="font-mono text-xs text-slate-600">{{ $bayar->nomor_referensi }}</p>
                                    <p class="text-xs text-slate-500">{{ $bayar->label_metode }}</p>
                                </td>
                                <td class="px-5 py-3 font-medium text-slate-800">Rp {{ number_format((float) $bayar->nominal, 0, ',', '.') }}</td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold
                                        @class([
                                            'bg-amber-100 text-amber-800' => $bayar->status === 'menunggu',
                                            'bg-emerald-100 text-emerald-800' => $bayar->status === 'terverifikasi',
                                            'bg-rose-100 text-rose-800' => $bayar->status === 'ditolak',
                                        ])">
                                        {{ $bayar->label_status }}
                                    </span>
                                    @if ($bayar->kuitansi)
                                        <a href="{{ route('keuangan.kuitansi.show', $bayar->kuitansi) }}"
                                           class="block text-xs text-indigo-700 hover:underline">{{ $bayar->kuitansi->nomor }}</a>
                                    @endif
                                </td>
                                @if (auth()->user()->isAdminKeuangan())
                                    <td class="px-5 py-3">
                                        @if ($bayar->status === 'menunggu')
                                            <div class="flex flex-wrap justify-end gap-2">
                                                <form method="POST" action="{{ route('keuangan.pembayaran.verifikasi', $bayar) }}">
                                                    @csrf
                                                    <button type="submit" class="rounded-lg border border-emerald-200 px-3 py-1.5 text-xs font-medium text-emerald-700 hover:bg-emerald-50">Verifikasi</button>
                                                </form>
                                                <form method="POST" action="{{ route('keuangan.pembayaran.tolak', $bayar) }}" class="flex flex-wrap items-center gap-1">
                                                    @csrf
                                                    <input name="catatan" type="text" required placeholder="Alasan" maxlength="500"
                                                           class="w-28 rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                                    <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">Tolak</button>
                                                </form>
                                            </div>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-slate-500">Tidak ada pembayaran pada filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $pembayaran->links() }}
        </div>
    </div>
@endsection
