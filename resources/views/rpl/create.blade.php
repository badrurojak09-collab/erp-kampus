@extends('layouts.app')

@section('judul', 'Ajukan RPL')

@section('konten')
    <div class="max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-5 flex items-start justify-between gap-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Formulir Pengajuan RPL</h2>
                <p class="text-sm text-slate-500">{{ $mahasiswa->nama }} &middot; {{ $mahasiswa->nim }} &middot; {{ $mahasiswa->prodi?->nama }}</p>
            </div>
            <a href="{{ route('rpl.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
        </div>

        <form method="POST" action="{{ route('rpl.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @include('master.partials.kesalahan-validasi')

            <div>
                <label for="tanggal_pengajuan" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Pengajuan</label>
                <input id="tanggal_pengajuan" name="tanggal_pengajuan" type="date" value="{{ old('tanggal_pengajuan', now()->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="space-y-4">
                <h3 class="text-sm font-semibold text-slate-900">Mata Kuliah yang Diminta Diakui</h3>
                @for ($i = 0; $i < 3; $i++)
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Mata kuliah {{ $i + 1 }} {{ $i === 0 ? '(wajib)' : '(opsional)' }}</p>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="mk_{{ $i }}" class="mb-1 block text-xs font-medium text-slate-600">Mata Kuliah</label>
                                <select id="mk_{{ $i }}" name="items[{{ $i }}][mata_kuliah_id]" @if ($i === 0) required @endif class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                    <option value="">- Pilih mata kuliah -</option>
                                    @foreach ($mataKuliah as $mk)
                                        <option value="{{ $mk->id }}" @selected((int) old('items.'.$i.'.mata_kuliah_id') === $mk->id)>{{ $mk->kode }} - {{ $mk->nama }} ({{ $mk->sks }} SKS)</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="sks_{{ $i }}" class="mb-1 block text-xs font-medium text-slate-600">SKS (opsional)</label>
                                <input id="sks_{{ $i }}" name="items[{{ $i }}][sks]" type="number" min="1" max="30" value="{{ old('items.'.$i.'.sks') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label for="bukti_{{ $i }}" class="mb-1 block text-xs font-medium text-slate-600">File Bukti (PDF/Gambar/DOC, maks 4 MB)</label>
                                <input id="bukti_{{ $i }}" name="items[{{ $i }}][file_bukti]" type="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div class="sm:col-span-2">
                                <label for="dasar_{{ $i }}" class="mb-1 block text-xs font-medium text-slate-600">Dasar Usulan</label>
                                <textarea id="dasar_{{ $i }}" name="items[{{ $i }}][dasar_usulan]" rows="2" maxlength="1000" placeholder="Sertifikat, transkrip, atau pengalaman kerja" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('items.'.$i.'.dasar_usulan') }}</textarea>
                            </div>
                        </div>
                    </div>
                @endfor
            </div>

            <div>
                <label for="catatan" class="mb-1 block text-sm font-medium text-slate-700">Catatan Pengajuan</label>
                <textarea id="catatan" name="catatan" rows="2" maxlength="3000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('catatan') }}</textarea>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Kirim Pengajuan</button>
                <a href="{{ route('rpl.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Batal</a>
            </div>
        </form>
    </div>
@endsection
