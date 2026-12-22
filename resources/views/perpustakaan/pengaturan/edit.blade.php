@extends('layouts.app')

@section('judul', 'Pengaturan Perpustakaan')

@section('konten')
    <div class="max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <p class="mb-4 text-sm text-slate-500">Atur denda keterlambatan, batas jumlah pinjam, lama pinjam, perpanjangan, dan aturan blokir otomatis.</p>

        <form method="POST" action="{{ route('perpustakaan.pengaturan.update') }}" class="space-y-4">
            @csrf
            @method('PUT')
            @include('master.partials.kesalahan-validasi')

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="denda_per_hari" class="mb-1 block text-sm font-medium text-slate-700">Denda per Hari (Rp)</label>
                    <input id="denda_per_hari" name="denda_per_hari" type="number" min="0" step="1" required value="{{ old('denda_per_hari', (float) $pengaturan->denda_per_hari) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="maks_pinjam" class="mb-1 block text-sm font-medium text-slate-700">Batas Pinjam (buku)</label>
                    <input id="maks_pinjam" name="maks_pinjam" type="number" min="1" max="50" required value="{{ old('maks_pinjam', $pengaturan->maks_pinjam) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="lama_pinjam_hari" class="mb-1 block text-sm font-medium text-slate-700">Lama Pinjam (hari)</label>
                    <input id="lama_pinjam_hari" name="lama_pinjam_hari" type="number" min="1" max="365" required value="{{ old('lama_pinjam_hari', $pengaturan->lama_pinjam_hari) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 border-t border-slate-100 pt-4">
                <div>
                    <label for="maks_perpanjangan" class="mb-1 block text-sm font-medium text-slate-700">Maksimal Perpanjangan (kali)</label>
                    <input id="maks_perpanjangan" name="maks_perpanjangan" type="number" min="0" max="20" value="{{ old('maks_perpanjangan', $pengaturan->maks_perpanjangan_efektif) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="denda_maksimal" class="mb-1 block text-sm font-medium text-slate-700">Denda Maksimal per Pinjaman (Rp)</label>
                    <input id="denda_maksimal" name="denda_maksimal" type="number" min="0" step="100" value="{{ old('denda_maksimal', (float) $pengaturan->denda_maksimal_efektif) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <p class="mt-1 text-xs text-slate-500">Isi 0 bila tanpa batas maksimal.</p>
                </div>
                <div>
                    <label for="blokir_denda_melebihi" class="mb-1 block text-sm font-medium text-slate-700">Blokir bila Denda Belum Lunas &gt; (Rp)</label>
                    <input id="blokir_denda_melebihi" name="blokir_denda_melebihi" type="number" min="0" step="100" value="{{ old('blokir_denda_melebihi', (float) $pengaturan->blokir_denda_melebihi_efektif) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="blokir_terlambat_hari" class="mb-1 block text-sm font-medium text-slate-700">Blokir bila Terlambat &gt; (hari)</label>
                    <input id="blokir_terlambat_hari" name="blokir_terlambat_hari" type="number" min="0" max="365" value="{{ old('blokir_terlambat_hari', $pengaturan->blokir_terlambat_hari_efektif) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Pengaturan</button>
                <a href="{{ route('perpustakaan.buku.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Kembali</a>
            </div>
        </form>

        @php $perpusConfig = \App\Models\PengaturanSistem::aktif()->perpustakaanConfig(); @endphp
        <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs text-slate-600">
            <p class="font-semibold text-slate-800">Identitas Cetak Kartu Anggota</p>
            <p class="mt-1">Nama Perpustakaan: <strong class="text-slate-900">{{ $perpusConfig['nama_perpustakaan'] }}</strong></p>
            <p>Kepala Pustakawan: <strong class="text-slate-900">{{ $perpusConfig['nama_kepala_pustakawan'] }}</strong></p>
            @if (auth()->user()?->hasRole('super_admin'))
                <a href="{{ route('pengaturan-sistem.edit') }}#perpustakaan" class="mt-2 inline-block font-semibold text-indigo-700 underline">Ubah di Pengaturan Sistem</a>
            @endif
        </div>
    </div>
@endsection
