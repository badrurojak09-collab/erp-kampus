@extends('layouts.app')

@section('judul', $dosen->exists ? 'Ubah Dosen' : 'Tambah Dosen')

@section('konten')
    <div class="max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-6 flex items-start justify-between gap-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">
                    {{ $dosen->exists ? 'Ubah Data Dosen' : 'Tambah Data Dosen' }}
                </h2>
                <p class="text-sm text-slate-500">NIDN harus unik untuk setiap dosen.</p>
            </div>
            <a href="{{ route('dosen.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
        </div>

        <form method="POST" action="{{ $dosen->exists ? route('dosen.update', $dosen) : route('dosen.store') }}" class="space-y-4">
            @csrf
            @if ($dosen->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="nidn" class="mb-1 block text-sm font-medium text-slate-700">NIDN <span class="text-rose-600">*</span></label>
                    <input id="nidn" name="nidn" type="text" value="{{ old('nidn', $dosen->nidn) }}" maxlength="20" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('nidn') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="nama" class="mb-1 block text-sm font-medium text-slate-700">Nama Lengkap <span class="text-rose-600">*</span></label>
                    <input id="nama" name="nama" type="text" value="{{ old('nama', $dosen->nama) }}" maxlength="100" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('nama') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="mb-1 block text-sm font-medium text-slate-700">Email</label>
                    <input id="email" name="email" type="email" maxlength="100" value="{{ old('email', $dosen->email) }}" placeholder="Opsional, untuk akun dosen"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('email') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="tanggal_lahir" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Lahir</label>
                    <input id="tanggal_lahir" name="tanggal_lahir" type="date" value="{{ old('tanggal_lahir', $dosen->tanggal_lahir?->format('Y-m-d')) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    <p class="mt-1 text-xs text-slate-500">Dipakai untuk sandi awal akun dosen (format DDMMYYYY).</p>
                    @error('tanggal_lahir') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="prodi_id" class="mb-1 block text-sm font-medium text-slate-700">Program Studi <span class="text-rose-600">*</span></label>
                    <select id="prodi_id" name="prodi_id" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        <option value="">Pilih program studi</option>
                        @foreach ($daftarProdi as $prodi)
                            <option value="{{ $prodi->id }}" @selected((int) old('prodi_id', $dosen->prodi_id) === $prodi->id)>
                                {{ $prodi->jenjang }} - {{ $prodi->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('prodi_id') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="jabatan_akademik" class="mb-1 block text-sm font-medium text-slate-700">Jabatan Akademik <span class="text-rose-600">*</span></label>
                    <input id="jabatan_akademik" name="jabatan_akademik" type="text" value="{{ old('jabatan_akademik', $dosen->jabatan_akademik) }}"
                           placeholder="Contoh: Lektor Kepala" maxlength="50" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('jabatan_akademik') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="pendidikan_terakhir" class="mb-1 block text-sm font-medium text-slate-700">Pendidikan Terakhir <span class="text-rose-600">*</span></label>
                    <select id="pendidikan_terakhir" name="pendidikan_terakhir" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        <option value="">Pilih pendidikan</option>
                        @foreach (\App\Models\Dosen::PENDIDIKAN_TERAKHIR as $pendidikan)
                            <option value="{{ $pendidikan }}" @selected(old('pendidikan_terakhir', $dosen->pendidikan_terakhir) === $pendidikan)>{{ $pendidikan }}</option>
                        @endforeach
                    </select>
                    @error('pendidikan_terakhir') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="status" class="mb-1 block text-sm font-medium text-slate-700">Status <span class="text-rose-600">*</span></label>
                    <select id="status" name="status" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        @foreach (\App\Models\Dosen::STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('status', $dosen->status ?? 'aktif') === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('status') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('dosen.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Batal</a>
            </div>
        </form>
    </div>
@endsection
