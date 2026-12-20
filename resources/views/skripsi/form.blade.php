@extends('layouts.app')

@section('judul', 'Ajukan Judul Skripsi')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-6 flex items-start justify-between gap-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Formulir Pengajuan Judul Skripsi</h2>
                <p class="text-sm text-slate-500">{{ $mahasiswa->nama }} &middot; {{ $mahasiswa->nim }} &middot; {{ $mahasiswa->prodi?->nama }}</p>
            </div>
            <a href="{{ route('skripsi.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
        </div>

        @if ($skripsiAktif)
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                Masih ada pengajuan berjalan berstatus <strong>{{ $skripsiAktif->label_status }}</strong>.
                <a href="{{ route('skripsi.show', $skripsiAktif) }}" class="font-semibold underline">Lihat detail</a>.
            </div>
        @else
            <form method="POST" action="{{ route('skripsi.store') }}" class="space-y-4">
                @csrf
                @include('master.partials.kesalahan-validasi')

                <div>
                    <label for="tahun_akademik_id" class="mb-1 block text-sm font-medium text-slate-700">Tahun Akademik <span class="text-rose-600">*</span></label>
                    <select id="tahun_akademik_id" name="tahun_akademik_id" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach ($tahunAkademik as $tahun)
                            <option value="{{ $tahun->id }}" @selected((int) old('tahun_akademik_id', $tahunAktifId) === $tahun->id)>{{ $tahun->label }}</option>
                        @endforeach
                    </select>
                    @error('tahun_akademik_id') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="judul" class="mb-1 block text-sm font-medium text-slate-700">Judul Skripsi <span class="text-rose-600">*</span></label>
                    <textarea id="judul" name="judul" rows="3" required maxlength="500"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('judul') }}</textarea>
                    @error('judul') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="judul_en" class="mb-1 block text-sm font-medium text-slate-700">Judul Bahasa Inggris (opsional)</label>
                    <textarea id="judul_en" name="judul_en" rows="2" maxlength="500"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('judul_en') }}</textarea>
                </div>

                <div>
                    <label for="bidang" class="mb-1 block text-sm font-medium text-slate-700">Bidang / Topik (opsional)</label>
                    <input id="bidang" name="bidang" type="text" maxlength="150" value="{{ old('bidang') }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div class="flex items-center gap-3 pt-2">
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Kirim Pengajuan</button>
                    <a href="{{ route('skripsi.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Batal</a>
                </div>
            </form>
        @endif
    </div>
@endsection
