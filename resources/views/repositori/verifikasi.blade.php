@extends('layouts.app')

@section('judul', 'Verifikasi Karya')

@section('konten')
<div class="mx-auto max-w-2xl space-y-5">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold text-slate-900">{{ $karya->judul }}</h2>
        <dl class="mt-4 space-y-2 text-sm text-slate-700">
            <div><dt class="font-medium">Penulis</dt><dd>{{ $karya->mahasiswa?->nama }}</dd></div>
            <div><dt class="font-medium">Pembimbing</dt><dd>{{ $karya->pembimbing1?->nama }}</dd></div>
            <div><dt class="font-medium">Prodi</dt><dd>{{ $karya->prodi?->nama }}</dd></div>
            <div><dt class="font-medium">Tahun</dt><dd>{{ $karya->tahun_terbit }}</dd></div>
            <div><dt class="font-medium">Jenis</dt><dd>{{ $karya->jenis_karya }}</dd></div>
            <div><dt class="font-medium">Status</dt><dd>{{ $karya->status }}</dd></div>
            <div><dt class="font-medium">Diverifikasi</dt><dd>{{ $karya->diverifikasi_at?->format('d/m/Y H:i') }}</dd></div>
        </dl>
    </div>
</div>
@endsection