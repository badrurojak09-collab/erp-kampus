@extends('layouts.app')

@section('judul', 'Bayar QRIS')

@section('konten')
    @php
        $kedaluwarsa = $pembayaran->qris_expired_at && $pembayaran->qris_expired_at->isPast();
        $menunggu = $pembayaran->status === 'menunggu';
    @endphp

    <div class="mx-auto max-w-2xl space-y-4">
        <a href="{{ route('keuangan.tagihan.show', $pembayaran->tagihan_id) }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali ke detail tagihan</a>

        @if (session('sukses'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('sukses') }}</div>
        @endif

        @include('master.partials.kesalahan-validasi')

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="font-mono text-xs text-slate-500">{{ $pembayaran->nomor_qris ?? $pembayaran->nomor_referensi }}</p>
                    <h2 class="text-lg font-semibold text-slate-900">{{ $pembayaran->tagihan?->jenisTagihan?->nama }}</h2>
                    <p class="text-sm text-slate-600">{{ $pembayaran->tagihan?->mahasiswa?->nama }} &middot; {{ $pembayaran->tagihan?->mahasiswa?->nim }}</p>
                </div>
                <span class="rounded-full px-3 py-1 text-xs font-semibold
                    @class([
                        'bg-amber-100 text-amber-800' => $menunggu,
                        'bg-emerald-100 text-emerald-800' => $pembayaran->status === 'terverifikasi',
                        'bg-rose-100 text-rose-800' => $pembayaran->status === 'ditolak',
                    ])">
                    {{ $pembayaran->label_status }}
                </span>
            </div>

            <div class="mt-5 grid gap-5 sm:grid-cols-[220px_1fr]">
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-center">
                    @if ($qris['gambar_ada'])
                        <img src="{{ $qris['gambar_url'] }}" alt="QRIS {{ $qris['nama_merchant'] }}" class="mx-auto w-full max-w-[200px] rounded-lg bg-white p-1">
                    @else
                        <div class="flex h-44 items-center justify-center rounded-lg border border-dashed border-slate-300 text-xs text-slate-500">
                            Gambar QRIS belum tersedia. Hubungi admin keuangan.
                        </div>
                    @endif
                    @if ($qris['nama_merchant'])
                        <p class="mt-2 text-sm font-semibold text-slate-800">{{ $qris['nama_merchant'] }}</p>
                    @endif
                    @if ($qris['nmid'])
                        <p class="font-mono text-[11px] text-slate-500">NMID: {{ $qris['nmid'] }}</p>
                    @endif
                </div>

                <div class="space-y-3">
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-emerald-700">Nominal yang harus dibayar</p>
                        <p class="mt-1 text-2xl font-bold text-emerald-900">Rp {{ number_format((float) $pembayaran->nominal, 0, ',', '.') }}</p>
                        <p class="mt-1 text-xs text-emerald-800">
                            Termasuk kode unik <strong>+{{ $pembayaran->kode_unik }}</strong> agar mudah dicocokkan admin. Bayar tepat sebesar nominal ini.
                        </p>
                    </div>

                    <dl class="space-y-1 text-sm">
                        <div class="flex flex-wrap justify-between gap-x-3"><dt class="text-slate-600">Sisa tagihan</dt><dd class="font-medium">Rp {{ number_format($pembayaran->tagihan?->sisa() ?? 0, 0, ',', '.') }}</dd></div>
                        <div class="flex flex-wrap justify-between gap-x-3"><dt class="text-slate-600">Kode unik</dt><dd class="font-mono font-medium">{{ $pembayaran->kode_unik }}</dd></div>
                        <div class="flex flex-wrap justify-between gap-x-3">
                            <dt class="text-slate-600">Batas waktu</dt>
                            <dd class="font-medium {{ $kedaluwarsa ? 'text-rose-700' : '' }}">
                                {{ $pembayaran->qris_expired_at?->format('d/m/Y H:i') ?? '-' }}
                                @if ($menunggu && ! $kedaluwarsa)
                                    <span class="block text-xs text-slate-500" data-sisa-detik="{{ $sisaDetik }}">Sisa waktu: {{ intdiv($sisaDetik, 3600) }} jam {{ intdiv($sisaDetik % 3600, 60) }} menit</span>
                                @elseif ($menunggu && $kedaluwarsa)
                                    <span class="block text-xs font-semibold text-rose-700">Waktu sudah habis</span>
                                @endif
                            </dd>
                        </div>
                    </dl>

                    @if ($qris['catatan'])
                        <p class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs text-slate-600">{{ $qris['catatan'] }}</p>
                    @endif
                </div>
            </div>

            @if ($pembayaran->status === 'ditolak')
                <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                    Pembayaran ditolak. {{ $pembayaran->catatan }}
                </div>
            @endif

            @if ($pembayaran->status === 'terverifikasi')
                <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                    Pembayaran sudah diverifikasi admin keuangan.
                    @if ($pembayaran->kuitansi)
                        <a href="{{ route('keuangan.kuitansi.show', $pembayaran->kuitansi) }}" class="font-semibold underline">Lihat kuitansi {{ $pembayaran->kuitansi->nomor }}</a>
                    @endif
                </div>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-900">Bukti Pembayaran</h3>

            @if ($pembayaran->bukti_url)
                <p class="mt-2 text-sm text-slate-600">
                    Bukti terunggah:
                    <a href="{{ $pembayaran->bukti_url }}" target="_blank" rel="noopener" class="font-medium text-emerald-700 underline">lihat bukti</a>
                </p>
            @endif

            @if ($menunggu && ! $kedaluwarsa)
                <form method="POST" action="{{ route('keuangan.qris.bukti', $pembayaran) }}" enctype="multipart/form-data" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label for="bukti" class="mb-1 block text-xs font-medium text-slate-500">Unggah bukti (PNG, JPG, atau PDF, maks 4 MB)</label>
                        <input id="bukti" name="bukti" type="file" accept=".png,.jpg,.jpeg,.pdf" required
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Kirim Bukti Pembayaran</button>
                </form>
            @elseif ($menunggu && $kedaluwarsa)
                <p class="mt-2 text-sm text-rose-700">Batas waktu sudah habis. Kembali ke detail tagihan dan pilih Bayar QRIS lagi untuk mendapatkan nominal baru.</p>
            @elseif ($pembayaran->status === 'terverifikasi')
                <p class="mt-2 text-sm text-slate-600">Status: terverifikasi.</p>
            @else
                <p class="mt-2 text-sm text-slate-600">Status: ditolak. Silakan kembali ke detail tagihan untuk mengajukan pembayaran baru.</p>
            @endif
        </div>
    </div>

    @if ($menunggu && ! $kedaluwarsa && $sisaDetik > 0)
        <script>
            (function () {
                var el = document.querySelector('[data-sisa-detik]');
                if (!el) return;
                var sisa = {{ (int) $sisaDetik }};
                var tick = function () {
                    if (sisa <= 0) { el.textContent = 'Sisa waktu: habis'; return; }
                    var jam = Math.floor(sisa / 3600);
                    var menit = Math.floor((sisa % 3600) / 60);
                    el.textContent = 'Sisa waktu: ' + jam + ' jam ' + menit + ' menit';
                    sisa -= 60;
                };
                setInterval(tick, 60000);
            })();
        </script>
    @endif
@endsection
