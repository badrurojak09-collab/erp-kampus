@extends('layouts.app')

@section('judul', $aset->exists ? 'Ubah Aset' : 'Tambah Aset')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ $aset->exists ? route('inventaris.aset.update', $aset) : route('inventaris.aset.store') }}" class="space-y-4">
            @csrf
            @if ($aset->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="kode_aset" class="mb-1 block text-sm font-medium text-slate-700">Kode Aset</label>
                    <input id="kode_aset" name="kode_aset" type="text" maxlength="30" required value="{{ old('kode_aset', $aset->kode_aset) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="kategori" class="mb-1 block text-sm font-medium text-slate-700">Kategori</label>
                    <input id="kategori" name="kategori" type="text" maxlength="60" required value="{{ old('kategori', $aset->kategori) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label for="nama" class="mb-1 block text-sm font-medium text-slate-700">Nama Aset</label>
                <input id="nama" name="nama" type="text" maxlength="150" required value="{{ old('nama', $aset->nama) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="lokasi" class="mb-1 block text-sm font-medium text-slate-700">Lokasi / Ruang</label>
                    <input id="lokasi" name="lokasi" type="text" maxlength="100" required value="{{ old('lokasi', $aset->lokasi) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="penanggung_jawab" class="mb-1 block text-sm font-medium text-slate-700">Penanggung Jawab (opsional)</label>
                    <input id="penanggung_jawab" name="penanggung_jawab" type="text" maxlength="100" value="{{ old('penanggung_jawab', $aset->penanggung_jawab) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="tanggal_perolehan" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Perolehan</label>
                    <input id="tanggal_perolehan" name="tanggal_perolehan" type="date" required value="{{ old('tanggal_perolehan', $aset->tanggal_perolehan?->format('Y-m-d')) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="harga_perolehan" class="mb-1 block text-sm font-medium text-slate-700">Harga Perolehan (Rp)</label>
                    <input id="harga_perolehan" name="harga_perolehan" type="number" min="0" step="1" required value="{{ old('harga_perolehan', (float) ($aset->harga_perolehan ?? 0)) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="kondisi" class="mb-1 block text-sm font-medium text-slate-700">Kondisi</label>
                    <select id="kondisi" name="kondisi" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach (\App\Models\Aset::KONDISI as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('kondisi', $aset->kondisi) === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="mb-1 block text-sm font-medium text-slate-700">Status</label>
                    <select id="status" name="status" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach (\App\Models\Aset::STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('status', $aset->status) === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="keterangan" class="mb-1 block text-sm font-medium text-slate-700">Keterangan (opsional)</label>
                <textarea id="keterangan" name="keterangan" rows="3" maxlength="1000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('keterangan', $aset->keterangan) }}</textarea>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('inventaris.aset.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
