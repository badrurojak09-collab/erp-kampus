@php
    $bayar = $kuitansi->pembayaran;
    $tagihan = $bayar?->tagihan;
    $mahasiswa = $tagihan?->mahasiswa;
@endphp

<div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm print:rounded-none print:border-0 print:p-0 print:shadow-none">
    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
            <p class="text-xs uppercase tracking-wide text-slate-500">Nomor Kuitansi</p>
            <p class="font-mono text-lg font-semibold text-slate-900">{{ $kuitansi->nomor }}</p>
        </div>
        <div class="text-right text-sm text-slate-600">
            <p>{{ $kuitansi->tanggal?->locale('id')->translatedFormat('d F Y') }}</p>
            <p>Status: {{ $bayar?->label_status }}</p>
        </div>
    </div>

    <dl class="mt-5 space-y-3 text-sm">
        <div class="flex justify-between gap-4">
            <dt class="text-slate-600">Telah diterima dari</dt>
            <dd class="text-right font-medium text-slate-900">{{ $mahasiswa?->nama }} ({{ $mahasiswa?->nim }})</dd>
        </div>
        <div class="flex justify-between gap-4">
            <dt class="text-slate-600">Program Studi</dt>
            <dd class="text-right text-slate-800">{{ $mahasiswa?->prodi?->nama }}</dd>
        </div>
        <div class="flex justify-between gap-4">
            <dt class="text-slate-600">Untuk pembayaran</dt>
            <dd class="text-right text-slate-800">{{ $tagihan?->jenisTagihan?->nama }} &middot; {{ $tagihan?->tahunAkademik?->label }}</dd>
        </div>
        <div class="flex justify-between gap-4">
            <dt class="text-slate-600">Nomor tagihan</dt>
            <dd class="text-right font-mono text-xs text-slate-700">{{ $tagihan?->nomor }}</dd>
        </div>
        <div class="flex justify-between gap-4">
            <dt class="text-slate-600">Metode</dt>
            <dd class="text-right text-slate-800">{{ $bayar?->label_metode }} &middot; Ref {{ $bayar?->nomor_referensi }}</dd>
        </div>
        <div class="flex justify-between gap-4 border-t border-slate-200 pt-3">
            <dt class="font-semibold text-slate-700">Jumlah dibayar</dt>
            <dd class="text-right text-lg font-bold text-slate-900">Rp {{ number_format((float) $bayar?->nominal, 0, ',', '.') }}</dd>
        </div>
    </dl>

    <div class="mt-8 flex flex-wrap items-start justify-between gap-4 text-sm">
        <p class="max-w-xs text-xs text-slate-500">
            Kuitansi ini sah tanpa tanda tangan basah. Pembayaran diverifikasi oleh
            {{ $bayar?->verifikator?->name ?? 'admin keuangan' }}.
        </p>
        <div class="text-center">
            <p class="text-slate-600">Admin Keuangan</p>
            <p class="mt-12 font-semibold text-slate-900">{{ $bayar?->verifikator?->name ?? '-' }}</p>
        </div>
    </div>
</div>
