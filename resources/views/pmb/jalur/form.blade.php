@extends('layouts.app')

@section('judul', $jalur->exists ? 'Ubah Jalur Masuk' : 'Tambah Jalur Masuk')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ $jalur->exists ? route('pmb.jalur.update', $jalur) : route('pmb.jalur.store') }}" class="space-y-4">
            @csrf
            @if ($jalur->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="kode" class="mb-1 block text-sm font-medium text-slate-700">Kode Jalur</label>
                    <input id="kode" name="kode" type="text" maxlength="20" required value="{{ old('kode', $jalur->kode) }}" placeholder="REGULER" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase">
                </div>
                <div>
                    <label for="nama" class="mb-1 block text-sm font-medium text-slate-700">Nama Jalur</label>
                    <input id="nama" name="nama" type="text" maxlength="100" required value="{{ old('nama', $jalur->nama) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="biaya_pendaftaran" class="mb-1 block text-sm font-medium text-slate-700">Biaya Pendaftaran (Rp)</label>
                    <input id="biaya_pendaftaran" name="biaya_pendaftaran" type="number" min="0" step="1000" required value="{{ old('biaya_pendaftaran', $jalur->biaya_pendaftaran ?? 0) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label for="keterangan" class="mb-1 block text-sm font-medium text-slate-700">Keterangan (opsional)</label>
                <textarea id="keterangan" name="keterangan" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('keterangan', $jalur->keterangan) }}</textarea>
            </div>

            <input type="hidden" name="is_aktif" value="0">
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="is_aktif" value="1" @checked(old('is_aktif', $jalur->exists ? $jalur->is_aktif : true)) class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                Jalur aktif
            </label>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('pmb.jalur.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
            </div>
        </form>
    </div>
@endsection
