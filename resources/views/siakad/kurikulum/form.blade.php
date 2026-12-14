@extends('layouts.app')

@section('judul', $kurikulum->exists ? 'Ubah Kurikulum' : 'Tambah Kurikulum')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-6 flex items-start justify-between gap-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">
                    {{ $kurikulum->exists ? 'Ubah Data Kurikulum' : 'Tambah Data Kurikulum' }}
                </h2>
                <p class="text-sm text-slate-500">Satu program studi dapat memiliki beberapa kurikulum.</p>
            </div>
            <a href="{{ route('kurikulum.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
        </div>

        <form method="POST"
              action="{{ $kurikulum->exists ? route('kurikulum.update', $kurikulum) : route('kurikulum.store') }}"
              class="space-y-4">
            @csrf
            @if ($kurikulum->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div>
                <label for="prodi_id" class="mb-1 block text-sm font-medium text-slate-700">Program Studi <span class="text-rose-600">*</span></label>
                <select id="prodi_id" name="prodi_id" required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    <option value="">Pilih program studi</option>
                    @foreach ($daftarProdi as $prodi)
                        <option value="{{ $prodi->id }}" @selected((int) old('prodi_id', $kurikulum->prodi_id) === $prodi->id)>
                            {{ $prodi->jenjang }} - {{ $prodi->nama }}
                        </option>
                    @endforeach
                </select>
                @error('prodi_id') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="nama" class="mb-1 block text-sm font-medium text-slate-700">Nama Kurikulum <span class="text-rose-600">*</span></label>
                <input id="nama" name="nama" type="text" value="{{ old('nama', $kurikulum->nama) }}" placeholder="Contoh: Kurikulum 2023" maxlength="100" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                @error('nama') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="tahun_mulai" class="mb-1 block text-sm font-medium text-slate-700">Tahun Mulai <span class="text-rose-600">*</span></label>
                <input id="tahun_mulai" name="tahun_mulai" type="number" value="{{ old('tahun_mulai', $kurikulum->tahun_mulai) }}" min="2000" max="{{ date('Y') + 1 }}" required
                       class="w-48 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                @error('tahun_mulai') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="is_aktif" value="1" @checked(old('is_aktif', $kurikulum->is_aktif ?? true))
                       class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                Kurikulum aktif dipakai program studi
            </label>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('kurikulum.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Batal</a>
            </div>
        </form>
    </div>
@endsection
