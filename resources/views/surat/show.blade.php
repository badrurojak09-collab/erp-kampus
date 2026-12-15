@extends('layouts.app')

@section('judul', 'Detail Surat')

@section('konten')
    <div class="max-w-2xl space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('surat.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
            <div class="flex gap-2">
                <a href="{{ route('surat.edit', $surat) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                <form method="POST" action="{{ route('surat.destroy', $surat) }}" onsubmit="return confirm('Hapus surat ini?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-lg border border-rose-200 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">Hapus</button>
                </form>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-slate-900">{{ $surat->perihal }}</h2>
            <p class="font-mono text-sm text-slate-500">{{ $surat->nomor_surat }}</p>

            <dl class="mt-4 space-y-2 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Jenis</dt><dd class="font-medium text-slate-800">{{ $surat->label_jenis }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Tanggal</dt><dd class="font-medium text-slate-800">{{ $surat->tanggal?->format('d/m/Y') }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Pengirim</dt><dd class="font-medium text-slate-800">{{ $surat->pengirim ?? '-' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Tujuan</dt><dd class="font-medium text-slate-800">{{ $surat->tujuan ?? '-' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Sifat</dt><dd class="font-medium text-slate-800">{{ $surat->label_sifat }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Lampiran</dt><dd class="font-medium text-slate-800">{{ $surat->lampiran ?? '-' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Status</dt><dd class="font-medium text-slate-800">{{ $surat->label_status }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Dicatat Oleh</dt><dd class="font-medium text-slate-800">{{ $surat->user?->name ?? '-' }}</dd></div>
            </dl>

            @if ($surat->file_scan)
                <div class="mt-4 border-t border-slate-200 pt-4">
                    <p class="mb-2 text-sm font-medium text-slate-700">Berkas Scan</p>
                    <a href="{{ asset('uploads/'.$surat->file_scan) }}" target="_blank" class="text-sm text-indigo-700 hover:underline">Buka berkas scan</a>
                </div>
            @endif
        </div>
    </div>
@endsection
