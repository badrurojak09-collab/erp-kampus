@extends('layouts.app')

@section('judul', $program->exists ? 'Ubah Program MBKM' : 'Buat Program MBKM')

@section('konten')
    <div class="max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-5 flex items-start justify-between gap-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">{{ $program->exists ? 'Ubah Program MBKM' : 'Buat Program MBKM' }}</h2>
                <p class="text-sm text-slate-500">Program berstatus buka dapat didaftari mahasiswa.</p>
            </div>
            <a href="{{ route('mbkm.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
        </div>

        <form method="POST" action="{{ $program->exists ? route('mbkm.program.update', $program) : route('mbkm.program.store') }}" class="space-y-4">
            @csrf
            @if ($program->exists)
                @method('PUT')
            @endif
            @include('master.partials.kesalahan-validasi')

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="nama" class="mb-1 block text-sm font-medium text-slate-700">Nama Program <span class="text-rose-600">*</span></label>
                    <input id="nama" name="nama" type="text" required maxlength="200" value="{{ old('nama', $program->nama) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="jenis" class="mb-1 block text-sm font-medium text-slate-700">Jenis <span class="text-rose-600">*</span></label>
                    <select id="jenis" name="jenis" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach (\App\Models\MbkmProgram::JENIS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('jenis', $program->jenis) === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="mitra" class="mb-1 block text-sm font-medium text-slate-700">Mitra</label>
                    <input id="mitra" name="mitra" type="text" maxlength="200" value="{{ old('mitra', $program->mitra) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="tahun_akademik_id" class="mb-1 block text-sm font-medium text-slate-700">Tahun Akademik <span class="text-rose-600">*</span></label>
                    <select id="tahun_akademik_id" name="tahun_akademik_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach ($tahunAkademik as $tahun)
                            <option value="{{ $tahun->id }}" @selected((int) old('tahun_akademik_id', $program->tahun_akademik_id) === $tahun->id)>{{ $tahun->label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="semester" class="mb-1 block text-sm font-medium text-slate-700">Semester</label>
                    <input id="semester" name="semester" type="text" maxlength="20" value="{{ old('semester', $program->semester) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="sks_akui" class="mb-1 block text-sm font-medium text-slate-700">SKS Diakui <span class="text-rose-600">*</span></label>
                    <input id="sks_akui" name="sks_akui" type="number" min="0" max="30" required value="{{ old('sks_akui', $program->sks_akui) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="kuota" class="mb-1 block text-sm font-medium text-slate-700">Kuota <span class="text-rose-600">*</span></label>
                    <input id="kuota" name="kuota" type="number" min="0" max="1000" required value="{{ old('kuota', $program->kuota) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="tanggal_mulai" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Mulai</label>
                    <input id="tanggal_mulai" name="tanggal_mulai" type="date" value="{{ old('tanggal_mulai', $program->tanggal_mulai?->format('Y-m-d')) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="tanggal_selesai" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Selesai</label>
                    <input id="tanggal_selesai" name="tanggal_selesai" type="date" value="{{ old('tanggal_selesai', $program->tanggal_selesai?->format('Y-m-d')) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="status" class="mb-1 block text-sm font-medium text-slate-700">Status <span class="text-rose-600">*</span></label>
                    <select id="status" name="status" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach (\App\Models\MbkmProgram::STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('status', $program->status) === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label for="deskripsi" class="mb-1 block text-sm font-medium text-slate-700">Deskripsi</label>
                    <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="5000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('deskripsi', $program->deskripsi) }}</textarea>
                </div>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('mbkm.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Batal</a>
            </div>
        </form>
    </div>
@endsection
