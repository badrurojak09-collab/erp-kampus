@extends('layouts.app')

@section('judul', $prodi->exists ? 'Ubah Program Studi' : 'Tambah Program Studi')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-6 flex items-start justify-between gap-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">
                    {{ $prodi->exists ? 'Ubah Data Program Studi' : 'Tambah Data Program Studi' }}
                </h2>
                <p class="text-sm text-slate-500">
                    @if (\App\Models\Fakultas::ada())
                        Program studi boleh terhubung ke fakultas atau langsung di bawah institusi.
                    @else
                        Program studi terdaftar langsung di bawah institusi.
                    @endif
                </p>
            </div>
            <a href="{{ route('prodi.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
        </div>

        <form method="POST" action="{{ $prodi->exists ? route('prodi.update', $prodi) : route('prodi.store') }}" class="space-y-4">
            @csrf
            @if ($prodi->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            @if (\App\Models\Fakultas::ada())
                <div>
                    <label for="fakultas_id" class="mb-1 block text-sm font-medium text-slate-700">Fakultas (opsional)</label>
                    <select id="fakultas_id" name="fakultas_id"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        <option value="">Tanpa fakultas (langsung di bawah institusi)</option>
                        @foreach ($daftarFakultas as $fakultas)
                            <option value="{{ $fakultas->id }}" @selected((int) old('fakultas_id', $prodi->fakultas_id) === $fakultas->id)>
                                {{ $fakultas->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('fakultas_id') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
            @endif

            <div>
                <label for="kode_prodi" class="mb-1 block text-sm font-medium text-slate-700">Kode Program Studi <span class="text-rose-600">*</span></label>
                <input id="kode_prodi" name="kode_prodi" type="text" value="{{ old('kode_prodi', $prodi->kode_prodi) }}" maxlength="10" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                @error('kode_prodi') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="nama" class="mb-1 block text-sm font-medium text-slate-700">Nama Program Studi <span class="text-rose-600">*</span></label>
                <input id="nama" name="nama" type="text" value="{{ old('nama', $prodi->nama) }}" maxlength="100" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                @error('nama') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="jenjang" class="mb-1 block text-sm font-medium text-slate-700">Jenjang <span class="text-rose-600">*</span></label>
                <select id="jenjang" name="jenjang" required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @foreach (\App\Models\Prodi::JENJANG as $jenjang)
                        <option value="{{ $jenjang }}" @selected(old('jenjang', $prodi->jenjang ?? 'S1') === $jenjang)>{{ $jenjang }}</option>
                    @endforeach
                </select>
                @error('jenjang') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="border-t border-slate-100 pt-4">
                <h3 class="text-sm font-semibold text-slate-900">Identitas Ketua Program Studi</h3>
                <p class="mb-3 mt-1 text-xs text-slate-500">
                    Dipakai pada tanda tangan Ketua Program Studi di Lembar BKD. Kosongkan bila belum ada; tanda tangan akan memakai titik-titik.
                </p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="ketua_prodi_nama" class="mb-1 block text-sm font-medium text-slate-700">Nama Lengkap Ketua Program Studi</label>
                        <input id="ketua_prodi_nama" name="ketua_prodi_nama" type="text" maxlength="150"
                               value="{{ old('ketua_prodi_nama', $prodi->ketua_prodi_nama) }}"
                               placeholder="Contoh: Dr. Budi Santoso"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        @error('ketua_prodi_nama') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="ketua_prodi_gelar" class="mb-1 block text-sm font-medium text-slate-700">Gelar (opsional)</label>
                        <input id="ketua_prodi_gelar" name="ketua_prodi_gelar" type="text" maxlength="100"
                               value="{{ old('ketua_prodi_gelar', $prodi->ketua_prodi_gelar) }}"
                               placeholder="Contoh: S.Kom., M.Kom."
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        @error('ketua_prodi_gelar') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="ketua_prodi_nidn" class="mb-1 block text-sm font-medium text-slate-700">NIDN/NIP Ketua Program Studi</label>
                        <input id="ketua_prodi_nidn" name="ketua_prodi_nidn" type="text" maxlength="50"
                               value="{{ old('ketua_prodi_nidn', $prodi->ketua_prodi_nidn) }}"
                               placeholder="Contoh: 0512038501"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        @error('ketua_prodi_nidn') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('prodi.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Batal</a>
            </div>
        </form>
    </div>
@endsection
