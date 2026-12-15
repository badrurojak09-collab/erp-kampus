@extends('layouts.app')

@section('judul', $unitKerja->exists ? 'Ubah Unit Kerja' : 'Tambah Unit Kerja')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ $unitKerja->exists ? route('sdm.unit-kerja.update', $unitKerja) : route('sdm.unit-kerja.store') }}" class="space-y-4">
            @csrf
            @if ($unitKerja->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="kode" class="mb-1 block text-sm font-medium text-slate-700">Kode</label>
                    <input id="kode" name="kode" type="text" maxlength="20" required value="{{ old('kode', $unitKerja->kode) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="jenis" class="mb-1 block text-sm font-medium text-slate-700">Jenis</label>
                    <select id="jenis" name="jenis" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach (\App\Models\UnitKerja::JENIS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('jenis', $unitKerja->jenis) === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="nama" class="mb-1 block text-sm font-medium text-slate-700">Nama Unit</label>
                <input id="nama" name="nama" type="text" maxlength="100" required value="{{ old('nama', $unitKerja->nama) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                @if (\App\Models\Fakultas::ada())
                    <div>
                        <label for="fakultas_id" class="mb-1 block text-sm font-medium text-slate-700">Fakultas (opsional)</label>
                        <select id="fakultas_id" name="fakultas_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">Tidak ada</option>
                            @foreach ($fakultas as $item)
                                <option value="{{ $item->id }}" @selected((int) old('fakultas_id', $unitKerja->fakultas_id) === $item->id)>{{ $item->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div>
                    <label for="prodi_id" class="mb-1 block text-sm font-medium text-slate-700">Program Studi (opsional)</label>
                    <select id="prodi_id" name="prodi_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Tidak ada</option>
                        @foreach ($prodi as $item)
                            <option value="{{ $item->id }}" @selected((int) old('prodi_id', $unitKerja->prodi_id) === $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('sdm.unit-kerja.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
