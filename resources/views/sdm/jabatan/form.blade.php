@extends('layouts.app')

@section('judul', $jabatan->exists ? 'Ubah Jabatan' : 'Tambah Jabatan')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ $jabatan->exists ? route('sdm.jabatan.update', $jabatan) : route('sdm.jabatan.store') }}" class="space-y-4">
            @csrf
            @if ($jabatan->exists)
                @method('PUT')
            @endif
            @include('master.partials.kesalahan-validasi')

            <div>
                <label for="nama" class="mb-1 block text-sm font-medium text-slate-700">Nama Jabatan</label>
                <input id="nama" name="nama" type="text" maxlength="100" required value="{{ old('nama', $jabatan->nama) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="keterangan" class="mb-1 block text-sm font-medium text-slate-700">Keterangan</label>
                <textarea id="keterangan" name="keterangan" rows="3" maxlength="500" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('keterangan', $jabatan->keterangan) }}</textarea>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('sdm.jabatan.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
