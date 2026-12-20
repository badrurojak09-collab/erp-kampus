@extends('layouts.app')

@section('judul', $wisuda->exists ? 'Ubah Periode Wisuda' : 'Tambah Periode Wisuda')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-6 flex items-start justify-between gap-4">
            <h2 class="text-base font-semibold text-slate-900">{{ $wisuda->exists ? 'Ubah' : 'Tambah' }} Periode Wisuda</h2>
            <a href="{{ route('wisuda.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
        </div>

        <form method="POST" action="{{ $wisuda->exists ? route('wisuda.update', $wisuda) : route('wisuda.store') }}" class="space-y-4">
            @csrf
            @if ($wisuda->exists)
                @method('PUT')
            @endif
            @include('master.partials.kesalahan-validasi')

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="tahun_wisuda" class="mb-1 block text-sm font-medium text-slate-700">Tahun Wisuda <span class="text-rose-600">*</span></label>
                    <input id="tahun_wisuda" name="tahun_wisuda" type="number" min="2000" max="2100" required value="{{ old('tahun_wisuda', $wisuda->tahun_wisuda) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="tanggal_wisuda" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Wisuda</label>
                    <input id="tanggal_wisuda" name="tanggal_wisuda" type="date" value="{{ old('tanggal_wisuda', $wisuda->tanggal_wisuda?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="lokasi" class="mb-1 block text-sm font-medium text-slate-700">Lokasi</label>
                    <input id="lokasi" name="lokasi" type="text" maxlength="200" value="{{ old('lokasi', $wisuda->lokasi) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="kuota" class="mb-1 block text-sm font-medium text-slate-700">Kuota <span class="text-rose-600">*</span></label>
                    <input id="kuota" name="kuota" type="number" min="0" max="10000" required value="{{ old('kuota', $wisuda->kuota) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="biaya" class="mb-1 block text-sm font-medium text-slate-700">Biaya (Rp)</label>
                    <input id="biaya" name="biaya" type="number" min="0" step="0.01" value="{{ old('biaya', $wisuda->biaya ?? 0) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label for="keterangan" class="mb-1 block text-sm font-medium text-slate-700">Keterangan</label>
                    <textarea id="keterangan" name="keterangan" rows="3" maxlength="2000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('keterangan', $wisuda->keterangan) }}</textarea>
                </div>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('wisuda.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Batal</a>
            </div>
        </form>
    </div>
@endsection
