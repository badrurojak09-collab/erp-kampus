@extends('layouts.app')

@section('judul', 'Ajukan Surat Keterangan')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <p class="mb-4 text-sm text-slate-600">{{ $mahasiswa->nama }} &middot; {{ $mahasiswa->nim }} &middot; {{ $mahasiswa->prodi?->nama }}</p>

        <form method="POST" action="{{ route('surat-saya.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @include('master.partials.kesalahan-validasi')

            <div>
                <label for="jenis_surat" class="mb-1 block text-sm font-medium text-slate-700">Jenis Surat</label>
                <select id="jenis_surat" name="jenis_surat" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    @foreach ($jenis as $nilai => $label)
                        <option value="{{ $nilai }}" @selected(old('jenis_surat') === $nilai)>{{ $label }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-slate-500">Surat keterangan lulus hanya untuk mahasiswa berstatus lulus.</p>
            </div>

            <div>
                <label for="perihal" class="mb-1 block text-sm font-medium text-slate-700">Perihal / Keperluan</label>
                <input id="perihal" name="perihal" type="text" maxlength="200" required value="{{ old('perihal', 'Permohonan Surat Keterangan Mahasiswa') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label for="tujuan" class="mb-1 block text-sm font-medium text-slate-700">Ditujukan Kepada</label>
                <input id="tujuan" name="tujuan" type="text" maxlength="150" required value="{{ old('tujuan') }}" placeholder="Contoh: Dinas Pendidikan / Bank / Instansi" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label for="catatan" class="mb-1 block text-sm font-medium text-slate-700">Catatan Tambahan (opsional)</label>
                <textarea id="catatan" name="catatan" rows="3" maxlength="1000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('catatan') }}</textarea>
            </div>

            <div>
                <label for="dokumen_pendukung" class="mb-1 block text-sm font-medium text-slate-700">Dokumen Pendukung (opsional)</label>
                <input id="dokumen_pendukung" name="dokumen_pendukung" type="file" accept=".pdf,.jpg,.jpeg,.png" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <p class="mt-1 text-xs text-slate-500">Format PDF, JPG, atau PNG. Maksimal 4 MB.</p>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Kirim Permohonan</button>
                <a href="{{ route('surat-saya.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
