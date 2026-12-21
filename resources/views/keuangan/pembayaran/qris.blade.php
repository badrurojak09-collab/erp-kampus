@extends('layouts.app')

@section('judul', 'Verifikasi QRIS')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Pembayaran QRIS Menunggu Verifikasi</h2>
                <p class="text-sm text-slate-500">Cocokkan nominal unik pada mutasi dengan nominal di bawah sebelum menyetujui.</p>
            </div>
            <a href="{{ route('keuangan.pembayaran.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Semua Pembayaran</a>
        </div>

        @if (session('sukses'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('sukses') }}</div>
        @endif
        @include('master.partials.kesalahan-validasi')

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Mahasiswa</th>
                            <th class="px-5 py-3">Tagihan</th>
                            <th class="px-5 py-3">Nomor QRIS</th>
                            <th class="px-5 py-3">Nominal Unik</th>
                            <th class="px-5 py-3">Batas Waktu</th>
                            <th class="px-5 py-3">Bukti</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($pembayaran as $bayar)
                            <tr>
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $bayar->tagihan?->mahasiswa?->nama }}</p>
                                    <p class="text-xs text-slate-500">{{ $bayar->tagihan?->mahasiswa?->nim }} &middot; {{ $bayar->tagihan?->mahasiswa?->prodi?->nama }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-600">
                                    <a href="{{ route('keuangan.tagihan.show', $bayar->tagihan_id) }}" class="text-emerald-700 hover:underline">{{ $bayar->tagihan?->jenisTagihan?->nama }}</a>
                                    <span class="block font-mono text-xs">{{ $bayar->tagihan?->nomor }}</span>
                                </td>
                                <td class="px-5 py-3">
                                    <p class="font-mono text-xs text-slate-700">{{ $bayar->nomor_qris ?? '-' }}</p>
                                    <p class="font-mono text-[11px] text-slate-500">{{ $bayar->nomor_referensi }}</p>
                                </td>
                                <td class="px-5 py-3">
                                    <p class="font-semibold text-slate-900">Rp {{ number_format((float) $bayar->nominal, 0, ',', '.') }}</p>
                                    <p class="text-xs text-slate-500">Kode unik: <span class="font-mono font-semibold text-emerald-700">{{ $bayar->kode_unik }}</span></p>
                                </td>
                                <td class="px-5 py-3 text-slate-600">
                                    {{ $bayar->qris_expired_at?->format('d/m/Y H:i') ?? '-' }}
                                    @if ($bayar->qrisKedaluwarsa())
                                        <span class="block text-xs font-semibold text-rose-700">Kedaluwarsa</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    @if ($bayar->bukti_url)
                                        <a href="{{ $bayar->bukti_url }}" target="_blank" rel="noopener" class="text-xs font-medium text-emerald-700 underline">Lihat bukti</a>
                                    @else
                                        <span class="text-xs text-slate-400">Belum diunggah</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex flex-col items-end gap-2">
                                        <div class="flex flex-wrap justify-end gap-2">
                                            <form method="POST" action="{{ route('keuangan.pembayaran.verifikasi', $bayar) }}">
                                                @csrf
                                                <button type="submit" class="rounded-lg border border-emerald-200 px-3 py-1.5 text-xs font-medium text-emerald-700 hover:bg-emerald-50">Setujui</button>
                                            </form>
                                            <form method="POST" action="{{ route('keuangan.pembayaran.tolak', $bayar) }}" class="flex flex-wrap items-center gap-1">
                                                @csrf
                                                <input name="catatan" type="text" required placeholder="Alasan penolakan" maxlength="500"
                                                       class="w-32 rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                                <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">Tolak</button>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-slate-500">Tidak ada pembayaran QRIS yang menunggu verifikasi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $pembayaran->links() }}
        </div>
    </div>
@endsection
