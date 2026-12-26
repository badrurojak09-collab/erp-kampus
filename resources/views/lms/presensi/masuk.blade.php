@extends('layouts.app')

@section('judul', 'Masukkan Kode Presensi')

@section('konten')
    <div class="mx-auto max-w-md space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-slate-900">Masukkan Kode Presensi</h2>
            <p class="mt-1 text-sm text-slate-500">
                {{ $kelas->mataKuliah?->kode }} &middot; Kelas {{ $kelas->kode_kelas }} &middot; Pertemuan {{ $sesi->pertemuan }}
            </p>
            @if ($sesi->batas_at)
                <p class="mt-1 text-sm text-slate-500">Batas: {{ $sesi->batas_at->format('H:i') }}</p>
            @endif

            @if (session('gagal'))
                <div class="mt-3 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700">
                    {{ session('gagal') }}
                </div>
            @endif

            <form method="POST" action="{{ route('lms.presensi.masuk', $sesi) }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Kode Sesi (6 karakter)</label>
                    <input type="text" name="kode" maxlength="6" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-3 text-center text-2xl font-semibold tracking-widest">
                </div>
                <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-3 text-sm font-semibold text-white hover:bg-indigo-700">
                    Kirim
                </button>
            </form>

            <div class="mt-4">
                <a href="{{ route('lms.presensi.index', $kelas) }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
            </div>
        </div>
    </div>
@endsection
