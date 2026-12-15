@extends('layouts.app')

@section('judul', $pegawai->exists ? 'Ubah Pegawai' : 'Tambah Pegawai')

@section('konten')
    <div class="max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ $pegawai->exists ? route('sdm.pegawai.update', $pegawai) : route('sdm.pegawai.store') }}" class="space-y-4">
            @csrf
            @if ($pegawai->exists)
                @method('PUT')
            @endif
            @include('master.partials.kesalahan-validasi')

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="nip" class="mb-1 block text-sm font-medium text-slate-700">NIP / NIDN</label>
                    <input id="nip" name="nip" type="text" maxlength="30" required value="{{ old('nip', $pegawai->nip) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="nama" class="mb-1 block text-sm font-medium text-slate-700">Nama Lengkap</label>
                    <input id="nama" name="nama" type="text" maxlength="100" required value="{{ old('nama', $pegawai->nama) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="jenis_kelamin" class="mb-1 block text-sm font-medium text-slate-700">Jenis Kelamin</label>
                    <select id="jenis_kelamin" name="jenis_kelamin" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach (\App\Models\Pegawai::JENIS_KELAMIN as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('jenis_kelamin', $pegawai->jenis_kelamin) === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="tanggal_lahir" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Lahir</label>
                    <input id="tanggal_lahir" name="tanggal_lahir" type="date" required value="{{ old('tanggal_lahir', $pegawai->tanggal_lahir?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="telepon" class="mb-1 block text-sm font-medium text-slate-700">Telepon</label>
                    <input id="telepon" name="telepon" type="text" maxlength="20" value="{{ old('telepon', $pegawai->telepon) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="email" class="mb-1 block text-sm font-medium text-slate-700">Email</label>
                    <input id="email" name="email" type="email" maxlength="100" value="{{ old('email', $pegawai->email) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="status_kepegawaian" class="mb-1 block text-sm font-medium text-slate-700">Status Kepegawaian</label>
                    <select id="status_kepegawaian" name="status_kepegawaian" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach (\App\Models\Pegawai::STATUS_KEPEGAWAIAN as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('status_kepegawaian', $pegawai->status_kepegawaian) === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="tanggal_masuk" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Masuk</label>
                    <input id="tanggal_masuk" name="tanggal_masuk" type="date" required value="{{ old('tanggal_masuk', $pegawai->tanggal_masuk?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="unit_kerja_id" class="mb-1 block text-sm font-medium text-slate-700">Unit Kerja</label>
                    <select id="unit_kerja_id" name="unit_kerja_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Tidak ada</option>
                        @foreach ($unitKerja as $item)
                            <option value="{{ $item->id }}" @selected((int) old('unit_kerja_id', $pegawai->unit_kerja_id) === $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="jabatan_id" class="mb-1 block text-sm font-medium text-slate-700">Jabatan Utama</label>
                    <select id="jabatan_id" name="jabatan_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Tidak ada</option>
                        @foreach ($jabatan as $item)
                            <option value="{{ $item->id }}" @selected((int) old('jabatan_id', $pegawai->jabatan_id) === $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="prodi_id" class="mb-1 block text-sm font-medium text-slate-700">Program Studi</label>
                    <select id="prodi_id" name="prodi_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Tidak ada</option>
                        @foreach ($prodi as $item)
                            <option value="{{ $item->id }}" @selected((int) old('prodi_id', $pegawai->prodi_id) === $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="atasan_id" class="mb-1 block text-sm font-medium text-slate-700">Atasan</label>
                    <select id="atasan_id" name="atasan_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Tidak ada</option>
                        @foreach ($atasan as $item)
                            <option value="{{ $item->id }}" @selected((int) old('atasan_id', $pegawai->atasan_id) === $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="alamat" class="mb-1 block text-sm font-medium text-slate-700">Alamat</label>
                <textarea id="alamat" name="alamat" rows="2" maxlength="500" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('alamat', $pegawai->alamat) }}</textarea>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('sdm.pegawai.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
