@extends('layouts.app')

@section('judul', 'Tambah Templat Mutu')

@section('konten')
    <div class="max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ route('spmi.templat.store') }}" class="space-y-4">
            @csrf
            @include('master.partials.kesalahan-validasi')

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="nama" class="mb-1 block text-sm font-medium text-slate-700">Nama Templat</label>
                    <input id="nama" name="nama" type="text" maxlength="150" required value="{{ old('nama', $templat->nama) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="jenis" class="mb-1 block text-sm font-medium text-slate-700">Jenis</label>
                    <select id="jenis" name="jenis" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach ($jenisLabel as $kode => $label)
                            <option value="{{ $kode }}" @selected(old('jenis', $templat->jenis) === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="versi" class="mb-1 block text-sm font-medium text-slate-700">Versi</label>
                    <input id="versi" name="versi" type="text" maxlength="20" value="{{ old('versi', $templat->versi) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="tanggal_berlaku" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Berlaku</label>
                    <input id="tanggal_berlaku" name="tanggal_berlaku" type="date" value="{{ old('tanggal_berlaku', $templat->tanggal_berlaku?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="sumber" class="mb-1 block text-sm font-medium text-slate-700">Sumber</label>
                    <input id="sumber" name="sumber" type="text" maxlength="150" placeholder="contoh: LAM-INFOKOM" value="{{ old('sumber', $templat->sumber) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label for="catatan_aturan" class="mb-1 block text-sm font-medium text-slate-700">Catatan Aturan</label>
                <textarea id="catatan_aturan" name="catatan_aturan" rows="2" placeholder="contoh: Permendiktisaintek 39/2025" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('catatan_aturan', $templat->catatan_aturan) }}</textarea>
            </div>

            <div>
                <label for="data_json" class="mb-1 block text-sm font-medium text-slate-700">Data Templat (JSON, opsional)</label>
                <textarea id="data_json" name="data_json" rows="8" placeholder='{"standar":[{"kode":"SNP-X","nama":"...","kategori":"snp-1","pernyataan":"...","indikator":[]}]}' class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs">{{ old('data_json') }}</textarea>
                <p class="mt-1 text-xs text-slate-500">Untuk templat standar gunakan kunci <code>standar</code>, checklist <code>butir</code>, borang <code>borang</code>, master <code>items</code>. Struktur sama seperti hasil ekspor JSON di menu Impor &amp; Ekspor.</p>
            </div>

            <div class="flex gap-2 pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('spmi.templat.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
