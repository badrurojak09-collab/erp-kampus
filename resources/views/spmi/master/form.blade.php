@extends('layouts.app')

@section('judul', $master->exists ? 'Ubah Master Data Mutu' : 'Tambah Master Data Mutu')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ $master->exists ? route('spmi.master.update', $master) : route('spmi.master.store') }}" class="space-y-4">
            @csrf
            @if ($master->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="jenis" class="mb-1 block text-sm font-medium text-slate-700">Jenis Master</label>
                    <select id="jenis" name="jenis" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach ($jenisLabel as $kode => $label)
                            <option value="{{ $kode }}" @selected(old('jenis', $master->jenis) === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="urutan" class="mb-1 block text-sm font-medium text-slate-700">Urutan</label>
                    <input id="urutan" name="urutan" type="number" min="0" max="9999" value="{{ old('urutan', $master->urutan ?? 0) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="kode" class="mb-1 block text-sm font-medium text-slate-700">Kode</label>
                    <input id="kode" name="kode" type="text" maxlength="60" required value="{{ old('kode', $master->kode) }}" placeholder="contoh: unggul" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="nama" class="mb-1 block text-sm font-medium text-slate-700">Nama / Label</label>
                    <input id="nama" name="nama" type="text" maxlength="150" required value="{{ old('nama', $master->nama) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="nilai" class="mb-1 block text-sm font-medium text-slate-700">Nilai / Skor (opsional)</label>
                    <input id="nilai" name="nilai" type="number" step="0.01" value="{{ old('nilai', $master->nilai) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="flex items-end">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input type="hidden" name="is_aktif" value="0">
                        <input type="checkbox" name="is_aktif" value="1" @checked(old('is_aktif', $master->is_aktif ?? true)) class="h-4 w-4 rounded border-slate-300">
                        Aktif
                    </label>
                </div>
            </div>

            <div>
                <label for="dasar_hukum" class="mb-1 block text-sm font-medium text-slate-700">Dasar Hukum / Rujukan (opsional)</label>
                <textarea id="dasar_hukum" name="dasar_hukum" rows="2" placeholder="contoh: Permendiktisaintek 39/2025; Pedoman SPMI 2026" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('dasar_hukum', $master->dasar_hukum) }}</textarea>
            </div>

            <div>
                <label for="catatan" class="mb-1 block text-sm font-medium text-slate-700">Catatan</label>
                <textarea id="catatan" name="catatan" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('catatan', $master->catatan) }}</textarea>
            </div>

            <div class="flex gap-2 pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('spmi.master.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
