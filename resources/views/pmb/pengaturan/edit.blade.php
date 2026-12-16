@extends('layouts.app')

@section('judul', 'Pengaturan PMB')

@section('konten')
    <div class="mb-5 max-w-2xl">
        @include('pmb.partials.tautan-publik', ['idUnik' => 'pengaturan'])
    </div>

    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ route('pmb.pengaturan.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            @include('master.partials.kesalahan-validasi')

            <div>
                <h2 class="text-base font-semibold text-slate-900">Bobot Skor Seleksi</h2>
                <p class="mb-3 text-xs text-slate-500">Jumlah bobot rapor dan bobot tes harus 100. Skor akhir = skor rapor x bobot rapor% + skor tes x bobot tes%.</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="bobot_rapor" class="mb-1 block text-sm font-medium text-slate-700">Bobot Rapor (%)</label>
                        <input id="bobot_rapor" name="bobot_rapor" type="number" min="0" max="100" step="0.01" required value="{{ old('bobot_rapor', $pengaturan->bobot_rapor) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="bobot_tes" class="mb-1 block text-sm font-medium text-slate-700">Bobot Tes (%)</label>
                        <input id="bobot_tes" name="bobot_tes" type="number" min="0" max="100" step="0.01" required value="{{ old('bobot_tes', $pengaturan->bobot_tes) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <p class="mt-2 text-xs text-slate-500">Cadangan otomatis: {{ $cadanganPersen }}% dari daya tampung per prodi, minimal 1 orang.</p>
            </div>

            <div class="border-t border-slate-100 pt-4">
                <h2 class="text-base font-semibold text-slate-900">Daftar Ulang</h2>
                <p class="mb-3 text-xs text-slate-500">Calon yang lulus wajib konfirmasi daftar ulang dalam periode ini. Calon yang tidak konfirmasi sampai tanggal selesai ditandai gugur.</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="daftar_ulang_mulai" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Mulai</label>
                        <input id="daftar_ulang_mulai" name="daftar_ulang_mulai" type="date" value="{{ old('daftar_ulang_mulai', $pengaturan->daftar_ulang_mulai?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="daftar_ulang_selesai" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Selesai</label>
                        <input id="daftar_ulang_selesai" name="daftar_ulang_selesai" type="date" value="{{ old('daftar_ulang_selesai', $pengaturan->daftar_ulang_selesai?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="biaya_daftar_ulang" class="mb-1 block text-sm font-medium text-slate-700">Biaya Daftar Ulang (Rp)</label>
                        <input id="biaya_daftar_ulang" name="biaya_daftar_ulang" type="number" min="0" step="1000" required value="{{ old('biaya_daftar_ulang', $pengaturan->biaya_daftar_ulang) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Pengaturan</button>
            </div>
        </form>
    </div>
@endsection
