@extends('layouts.app')

@section('judul', $surat->exists ? 'Ubah Surat' : 'Tambah Surat')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ $surat->exists ? route('surat.update', $surat) : route('surat.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @if ($surat->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="jenis" class="mb-1 block text-sm font-medium text-slate-700">Jenis Surat</label>
                    <select id="jenis" name="jenis" required @disabled($surat->exists) class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm disabled:bg-slate-100">
                        @foreach (\App\Models\Surat::JENIS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('jenis', $surat->jenis ?? 'masuk') === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @if ($surat->exists)
                        <input type="hidden" name="jenis" value="{{ $surat->jenis }}">
                    @endif
                </div>
                <div>
                    <label for="tanggal" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Surat</label>
                    <input id="tanggal" name="tanggal" type="date" required value="{{ old('tanggal', $surat->tanggal?->format('Y-m-d') ?? now()->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="kode_surat" class="mb-1 block text-sm font-medium text-slate-700">Kode Surat Keluar</label>
                    <select id="kode_surat" name="kode_surat" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">-</option>
                        @foreach (\App\Models\Surat::KODE_SURAT as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('kode_surat', $surat->kode_surat) === $nilai)>{{ $nilai }} - {{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-500">Wajib untuk surat keluar. Nomor dibuat otomatis berurutan per kode per tahun.</p>
                </div>
                <div>
                    <label for="nomor_surat" class="mb-1 block text-sm font-medium text-slate-700">Nomor Surat Masuk</label>
                    <input id="nomor_surat" name="nomor_surat" type="text" maxlength="100" value="{{ old('nomor_surat', $surat->nomor_surat) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" @readonly($surat->exists && $surat->jenis === 'keluar')>
                    <p class="mt-1 text-xs text-slate-500">Isi untuk surat masuk. Surat keluar memakai nomor otomatis.</p>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="pengirim" class="mb-1 block text-sm font-medium text-slate-700">Pengirim</label>
                    <input id="pengirim" name="pengirim" type="text" maxlength="150" value="{{ old('pengirim', $surat->pengirim) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="tujuan" class="mb-1 block text-sm font-medium text-slate-700">Tujuan</label>
                    <input id="tujuan" name="tujuan" type="text" maxlength="150" value="{{ old('tujuan', $surat->tujuan) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label for="perihal" class="mb-1 block text-sm font-medium text-slate-700">Perihal</label>
                <input id="perihal" name="perihal" type="text" maxlength="200" required value="{{ old('perihal', $surat->perihal) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="sifat" class="mb-1 block text-sm font-medium text-slate-700">Sifat</label>
                    <select id="sifat" name="sifat" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach (\App\Models\Surat::SIFAT as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('sifat', $surat->sifat ?? 'biasa') === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="mb-1 block text-sm font-medium text-slate-700">Status</label>
                    <select id="status" name="status" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach (\App\Models\Surat::STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('status', $surat->status ?? 'baru') === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="lampiran" class="mb-1 block text-sm font-medium text-slate-700">Lampiran (teks)</label>
                    <input id="lampiran" name="lampiran" type="text" maxlength="150" value="{{ old('lampiran', $surat->lampiran) }}" placeholder="Contoh: 1 berkas" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label for="file_scan" class="mb-1 block text-sm font-medium text-slate-700">Berkas Scan (opsional)</label>
                <input id="file_scan" name="file_scan" type="file" accept=".pdf,.jpg,.jpeg,.png" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <p class="mt-1 text-xs text-slate-500">Format PDF, JPG, atau PNG. Maksimal 4 MB.</p>
                @if ($surat->exists && $surat->file_scan)
                    <p class="mt-1 text-xs text-slate-600">Berkas saat ini: <a href="{{ asset('uploads/'.$surat->file_scan) }}" target="_blank" class="text-indigo-700 hover:underline">lihat scan</a></p>
                @endif
            </div>

            <div class="flex gap-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('surat.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
