@extends('layouts.app')

@section('judul', $mataKuliah->exists ? 'Ubah Mata Kuliah' : 'Tambah Mata Kuliah')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-6 flex items-start justify-between gap-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">
                    {{ $mataKuliah->exists ? 'Ubah Data Mata Kuliah' : 'Tambah Data Mata Kuliah' }}
                </h2>
                <p class="text-sm text-slate-500">Kode mata kuliah harus unik.</p>
            </div>
            <a href="{{ route('mata-kuliah.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
        </div>

        <form method="POST"
              action="{{ $mataKuliah->exists ? route('mata-kuliah.update', $mataKuliah) : route('mata-kuliah.store') }}"
              class="space-y-4">
            @csrf
            @if ($mataKuliah->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="kode" class="mb-1 block text-sm font-medium text-slate-700">Kode Mata Kuliah <span class="text-rose-600">*</span></label>
                    <input id="kode" name="kode" type="text" value="{{ old('kode', $mataKuliah->kode) }}" maxlength="15" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('kode') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="nama" class="mb-1 block text-sm font-medium text-slate-700">Nama Mata Kuliah <span class="text-rose-600">*</span></label>
                    <input id="nama" name="nama" type="text" value="{{ old('nama', $mataKuliah->nama) }}" maxlength="100" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('nama') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="sks" class="mb-1 block text-sm font-medium text-slate-700">SKS <span class="text-rose-600">*</span></label>
                    <input id="sks" name="sks" type="number" value="{{ old('sks', $mataKuliah->sks) }}" min="1" max="6" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('sks') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="semester" class="mb-1 block text-sm font-medium text-slate-700">Semester <span class="text-rose-600">*</span></label>
                    <input id="semester" name="semester" type="number" value="{{ old('semester', $mataKuliah->semester) }}" min="1" max="8" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('semester') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="prodi_id" class="mb-1 block text-sm font-medium text-slate-700">Program Studi <span class="text-rose-600">*</span></label>
                    <select id="prodi_id" name="prodi_id" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        <option value="">Pilih program studi</option>
                        @foreach ($daftarProdi as $prodi)
                            <option value="{{ $prodi->id }}" @selected((int) old('prodi_id', $mataKuliah->prodi_id) === $prodi->id)>
                                {{ $prodi->jenjang }} - {{ $prodi->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('prodi_id') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="kurikulum_id" class="mb-1 block text-sm font-medium text-slate-700">Kurikulum</label>
                    <select id="kurikulum_id" name="kurikulum_id"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        <option value="">Belum ditentukan</option>
                        @foreach ($daftarKurikulum as $kurikulum)
                            <option value="{{ $kurikulum->id }}" @selected((int) old('kurikulum_id', $mataKuliah->kurikulum_id) === $kurikulum->id)>
                                {{ $kurikulum->nama }} - {{ $kurikulum->prodi?->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('kurikulum_id') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="prasyarat" class="mb-1 block text-sm font-medium text-slate-700">Mata Kuliah Prasyarat</label>
                    <select id="prasyarat" name="prasyarat[]" multiple size="6"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        @foreach ($daftarPrasyarat as $prasyarat)
                            <option value="{{ $prasyarat->id }}" @selected(in_array($prasyarat->id, old('prasyarat', $mataKuliah->prasyarat->pluck('id')->all()), false))>
                                {{ $prasyarat->kode }} - {{ $prasyarat->nama }}
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-500">Tekan Ctrl (atau Command) untuk memilih lebih dari satu. Mahasiswa harus lulus semua prasyarat sebelum mengambil mata kuliah ini.</p>
                    @error('prasyarat') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    @error('prasyarat.*') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="jenis" class="mb-1 block text-sm font-medium text-slate-700">Jenis <span class="text-rose-600">*</span></label>
                    <select id="jenis" name="jenis" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        @foreach (\App\Models\MataKuliah::JENIS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('jenis', $mataKuliah->jenis ?? 'wajib') === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('jenis') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('mata-kuliah.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Batal</a>
            </div>
        </form>
    </div>
@endsection
