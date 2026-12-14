@extends('layouts.app')

@section('judul', $fakultas->exists ? 'Ubah Fakultas' : 'Tambah Fakultas')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-6 flex items-start justify-between gap-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">
                    {{ $fakultas->exists ? 'Ubah Data Fakultas' : 'Tambah Data Fakultas' }}
                </h2>
                <p class="text-sm text-slate-500">Lengkapi data di bawah ini dengan benar.</p>
            </div>
            <a href="{{ route('fakultas.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
        </div>

        <form method="POST"
              action="{{ $fakultas->exists ? route('fakultas.update', $fakultas) : route('fakultas.store') }}"
              class="space-y-4">
            @csrf
            @if ($fakultas->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div>
                <label for="kode" class="mb-1 block text-sm font-medium text-slate-700">Kode Fakultas <span class="text-rose-600">*</span></label>
                <input id="kode" name="kode" type="text" value="{{ old('kode', $fakultas->kode) }}" maxlength="10" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                @error('kode') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="nama" class="mb-1 block text-sm font-medium text-slate-700">Nama Fakultas <span class="text-rose-600">*</span></label>
                <input id="nama" name="nama" type="text" value="{{ old('nama', $fakultas->nama) }}" maxlength="100" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                @error('nama') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="dekan" class="mb-1 block text-sm font-medium text-slate-700">Nama Dekan</label>
                <input id="dekan" name="dekan" type="text" value="{{ old('dekan', $fakultas->dekan) }}" maxlength="100"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                @error('dekan') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                    Simpan
                </button>
                <a href="{{ route('fakultas.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Batal</a>
            </div>
        </form>
    </div>
@endsection
