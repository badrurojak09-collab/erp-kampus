@extends('layouts.app')

@section('judul', 'Template Surat')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <p class="mb-4 text-sm text-slate-500">Pilih mahasiswa dan jenis surat. Data diambil dari modul SIAKAD. Halaman berikutnya siap dicetak lewat browser.</p>

        <form method="GET" action="{{ route('surat.template.cetak') }}" class="space-y-4">
            @include('master.partials.kesalahan-validasi')

            <div>
                <label for="mahasiswa_id" class="mb-1 block text-sm font-medium text-slate-700">Mahasiswa</label>
                <select id="mahasiswa_id" name="mahasiswa_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Pilih mahasiswa</option>
                    @foreach ($mahasiswa as $item)
                        <option value="{{ $item->id }}" @selected((int) old('mahasiswa_id') === $item->id)>{{ $item->nim }} - {{ $item->nama }} ({{ $item->prodi?->nama }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="jenis" class="mb-1 block text-sm font-medium text-slate-700">Jenis Surat</label>
                <select id="jenis" name="jenis" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    @foreach ($jenis as $nilai => $label)
                        <option value="{{ $nilai }}" @selected(old('jenis') === $nilai)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="nomor" class="mb-1 block text-sm font-medium text-slate-700">Nomor Surat (opsional)</label>
                <input id="nomor" name="nomor" type="text" maxlength="100" value="{{ old('nomor') }}" placeholder="Contoh: 001/KET/2026" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="flex gap-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Buka Surat</button>
                <a href="{{ route('surat.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Kembali</a>
            </div>
        </form>
    </div>
@endsection
