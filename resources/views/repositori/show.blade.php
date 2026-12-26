@extends('layouts.app')

@section('judul', $karya->judul)

@section('konten')
<div class="space-y-5">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">{{ $karya->jenis_karya }} &middot; {{ $karya->tahun_terbit }}</p>
                <h2 class="text-lg font-semibold text-slate-900">{{ $karya->judul }}</h2>
                <p class="mt-2 text-sm text-slate-600">{{ $karya->mahasiswa?->nama }} &middot; {{ $karya->prodi?->nama }}</p>
                <p class="mt-1 text-xs text-slate-500">Pembimbing: {{ $karya->pembimbing1?->nama }} @if($karya->pembimbing2), {{ $karya->pembimbing2->nama }} @endif</p>
                <p class="mt-1 text-xs text-slate-500">Status: {{ $karya->status }} &middot; Akses: {{ $karya->akses }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('repositori.viewer', $karya) }}" class="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Lihat Dokumen</a>
                <a href="{{ route('repositori.download', $karya) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Unduh</a>
                @if ($bolehKelola && in_array($karya->status, ['draft','ditolak'], true))
                    <a href="{{ route('repositori.edit', $karya) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                @endif
            </div>
        </div>
        @if ($karya->abstrak)
            <p class="mt-4 text-sm text-slate-700 whitespace-pre-line">{{ $karya->abstrak }}</p>
        @endif
        @if ($karya->kata_kunci)
            <p class="mt-2 text-xs text-slate-500">Kata kunci: {{ $karya->kata_kunci }}</p>
        @endif
        @if ($karya->catatan_verifikasi)
            <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">Catatan verifikasi: {{ $karya->catatan_verifikasi }}</div>
        @endif
    </div>

    @if ($bolehVerifikasi)
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-900">Verifikasi</h3>
            <div class="mt-3 flex flex-wrap gap-2">
                <form method="POST" action="{{ route('repositori.verifikasi', $karya) }}">
                    @csrf
                    <input type="hidden" name="aksi" value="terbit">
                    <button class="rounded-lg bg-emerald-600 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Terbitkan</button>
                </form>
                <form method="POST" action="{{ route('repositori.verifikasi', $karya) }}" class="flex gap-2">
                    @csrf
                    <input type="hidden" name="aksi" value="tolak">
                    <input name="catatan_verifikasi" placeholder="Catatan penolakan" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <button class="rounded-lg bg-rose-600 px-3 py-2 text-sm font-semibold text-white hover:bg-rose-700">Tolak</button>
                </form>
                @if ($karya->sumber_file === 'link')
                    <form method="POST" action="{{ route('repositori.uji-akses', $karya) }}">
                        @csrf
                        <button class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Uji Akses Tautan</button>
                    </form>
                @endif
                @if ($karya->status === 'terbit' && (auth()->user()->isAdminAkademik() || auth()->user()->hasRole('super_admin')))
                    <form method="POST" action="{{ route('repositori.arsip', $karya) }}">
                        @csrf
                        <button class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Arsipkan</button>
                    </form>
                @endif
            </div>
        </div>
    @endif

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h3 class="text-sm font-semibold text-slate-900">Sitasi</h3>
        <p class="mt-2 text-sm text-slate-700" id="sitasi-apa">{{ $karya->mahasiswa?->nama }} ({{ $karya->tahun_terbit }}). {{ $karya->judul }}. {{ $karya->prodi?->nama }}.</p>
        <p class="mt-2 text-sm text-slate-700" id="sitasi-id">{{ $karya->mahasiswa?->nama }}, {{ $karya->tahun_terbit }}, "{{ $karya->judul }}", {{ $karya->prodi?->nama }}.</p>
        <p class="mt-2 text-xs text-slate-500">Token verifikasi: {{ $karya->token_verifikasi }} &middot; <a href="{{ route('repositori.verifikasi.token', $karya->token_verifikasi) }}" class="text-indigo-600">Verifikasi keaslian</a></p>
    </div>
</div>
@endsection