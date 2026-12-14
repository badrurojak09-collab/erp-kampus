@extends('layouts.app')

@section('judul', $mahasiswa->exists ? 'Ubah Mahasiswa' : 'Tambah Mahasiswa')

@section('konten')
    <div class="max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-6 flex items-start justify-between gap-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">
                    {{ $mahasiswa->exists ? 'Ubah Data Mahasiswa' : 'Tambah Data Mahasiswa' }}
                </h2>
                <p class="text-sm text-slate-500">NIM harus unik dan tidak boleh sama dengan mahasiswa lain.</p>
            </div>
            <a href="{{ route('mahasiswa.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
        </div>

        <form method="POST"
              action="{{ $mahasiswa->exists ? route('mahasiswa.update', $mahasiswa) : route('mahasiswa.store') }}"
              class="space-y-4">
            @csrf
            @if ($mahasiswa->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="nim" class="mb-1 block text-sm font-medium text-slate-700">NIM <span class="text-rose-600">*</span></label>
                    <input id="nim" name="nim" type="text" value="{{ old('nim', $mahasiswa->nim) }}" maxlength="20" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('nim') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="nama" class="mb-1 block text-sm font-medium text-slate-700">Nama Lengkap <span class="text-rose-600">*</span></label>
                    <input id="nama" name="nama" type="text" value="{{ old('nama', $mahasiswa->nama) }}" maxlength="100" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('nama') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="prodi_id" class="mb-1 block text-sm font-medium text-slate-700">Program Studi <span class="text-rose-600">*</span></label>
                    <select id="prodi_id" name="prodi_id" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        <option value="">Pilih program studi</option>
                        @foreach ($daftarProdi as $prodi)
                            <option value="{{ $prodi->id }}" @selected((int) old('prodi_id', $mahasiswa->prodi_id) === $prodi->id)>
                                {{ $prodi->jenjang }} - {{ $prodi->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('prodi_id') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="angkatan" class="mb-1 block text-sm font-medium text-slate-700">Angkatan <span class="text-rose-600">*</span></label>
                    <input id="angkatan" name="angkatan" type="number" value="{{ old('angkatan', $mahasiswa->angkatan) }}" min="2000" max="{{ date('Y') + 1 }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('angkatan') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="jenis_kelamin" class="mb-1 block text-sm font-medium text-slate-700">Jenis Kelamin <span class="text-rose-600">*</span></label>
                    <select id="jenis_kelamin" name="jenis_kelamin" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        <option value="">Pilih jenis kelamin</option>
                        @foreach (\App\Models\Mahasiswa::JENIS_KELAMIN as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('jenis_kelamin', $mahasiswa->jenis_kelamin) === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('jenis_kelamin') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="tanggal_lahir" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Lahir <span class="text-rose-600">*</span></label>
                    <input id="tanggal_lahir" name="tanggal_lahir" type="date"
                           value="{{ old('tanggal_lahir', $mahasiswa->tanggal_lahir?->format('Y-m-d')) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('tanggal_lahir') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="no_hp" class="mb-1 block text-sm font-medium text-slate-700">Nomor HP</label>
                    <input id="no_hp" name="no_hp" type="text" value="{{ old('no_hp', $mahasiswa->no_hp) }}" maxlength="20"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('no_hp') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="mb-1 block text-sm font-medium text-slate-700">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $mahasiswa->email) }}" maxlength="100"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('email') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="status" class="mb-1 block text-sm font-medium text-slate-700">Status <span class="text-rose-600">*</span></label>
                    <select id="status" name="status" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        @foreach (\App\Models\Mahasiswa::STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('status', $mahasiswa->status ?? 'aktif') === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('status') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('mahasiswa.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Batal</a>
            </div>
        </form>
    </div>
@endsection
