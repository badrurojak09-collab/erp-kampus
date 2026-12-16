@extends('layouts.app')

@section('judul', $gelombang->exists ? 'Ubah Gelombang PMB' : 'Tambah Gelombang PMB')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ $gelombang->exists ? route('pmb.gelombang.update', $gelombang) : route('pmb.gelombang.store') }}" class="space-y-4">
            @csrf
            @if ($gelombang->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div>
                <label for="nama" class="mb-1 block text-sm font-medium text-slate-700">Nama Gelombang</label>
                <input id="nama" name="nama" type="text" maxlength="100" required value="{{ old('nama', $gelombang->nama) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="tahun" class="mb-1 block text-sm font-medium text-slate-700">Tahun</label>
                    <input id="tahun" name="tahun" type="number" min="2000" max="{{ date('Y') + 2 }}" required value="{{ old('tahun', $gelombang->tahun ?? date('Y')) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="kuota" class="mb-1 block text-sm font-medium text-slate-700">Kuota Maksimal Pendaftar</label>
                    <input id="kuota" name="kuota" type="number" min="1" max="10000" required value="{{ old('kuota', $gelombang->kuota ?? (($standar['kuota'] ?? 0) ?: 100)) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <p class="mt-1 text-xs text-slate-500">Pendaftaran ditolak bila jumlah pendaftar mencapai kuota ini.</p>
                </div>
                <div>
                    <label for="daya_tampung" class="mb-1 block text-sm font-medium text-slate-700">Daya Tampung Lulus per Prodi</label>
                    <input id="daya_tampung" name="daya_tampung" type="number" min="1" max="10000" required value="{{ old('daya_tampung', $gelombang->daya_tampung ?? (($standar['daya_tampung'] ?? 0) ?: 30)) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <p class="mt-1 text-xs text-slate-500">Dipakai sebagai fallback bila mode standar tidak tersedia atau gelombang tidak memakai standar.</p>
                </div>
                <div>
                    <label for="tanggal_buka" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Buka</label>
                    <input id="tanggal_buka" name="tanggal_buka" type="date" required value="{{ old('tanggal_buka', $gelombang->tanggal_buka?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="tanggal_tutup" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Tutup</label>
                    <input id="tanggal_tutup" name="tanggal_tutup" type="date" required value="{{ old('tanggal_tutup', $gelombang->tanggal_tutup?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            @if ($modeStandar && ! $gelombang->exists && ($standar['daya_tampung'] ?? 0) > 0)
                <div class="rounded-xl border border-indigo-200 bg-indigo-50 p-4 text-xs text-indigo-800">
                    Mode standar aktif: total kuota standar {{ $standar['kuota'] }} pendaftar dan daya tampung standar hingga {{ $standar['daya_tampung'] }} lulus per prodi.
                    Nilai standar per prodi dihitung dari jumlah dosen aktif x rasio dosen:mahasiswa (lihat Pengaturan PMB).
                </div>
            @endif

            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <input type="hidden" name="pakai_standar" value="0">
                <label class="flex items-start gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="pakai_standar" value="1" @checked(old('pakai_standar', $gelombang->exists ? $gelombang->pakai_standar : true)) class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600">
                    <span>
                        <span class="font-medium">Gunakan kuota &amp; daya tampung standar</span>
                        <span class="block text-xs text-slate-500">Bila mode Standar aktif, daya tampung dan kuota per prodi mengikuti rasio dosen:mahasiswa dan override prodi. Lepas centang untuk memakai isian gelombang ini secara manual.</span>
                    </span>
                </label>
            </div>

            <input type="hidden" name="is_aktif" value="0">
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="is_aktif" value="1" @checked(old('is_aktif', $gelombang->exists ? $gelombang->is_aktif : true)) class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                Gelombang aktif
            </label>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('pmb.gelombang.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
            </div>
        </form>
    </div>
@endsection
