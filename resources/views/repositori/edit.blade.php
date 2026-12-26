@extends('layouts.app')

@section('judul', 'Ubah Karya Repositori')

@section('konten')
<div class="mx-auto max-w-3xl space-y-5">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold text-slate-900">Ubah Karya</h2>
        <form method="POST" action="{{ route('repositori.update', $karya) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Jenis Karya</label>
                <select name="jenis_karya" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required>
                    @foreach (['skripsi','tesis','laporan_magang','laporan_mbkm','produk','artikel','lain_lain'] as $jenis)
                        <option value="{{ $jenis }}" @selected($karya->jenis_karya === $jenis)>{{ $jenis }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Judul</label>
                <input name="judul" value="{{ $karya->judul }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Abstrak</label>
                <textarea name="abstrak" rows="5" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $karya->abstrak }}</textarea>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Kata Kunci</label>
                <input name="kata_kunci" value="{{ $karya->kata_kunci }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid gap-3 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Bahasa</label>
                    <input name="bahasa" value="{{ $karya->bahasa }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Tahun Terbit</label>
                    <input name="tahun_terbit" type="number" value="{{ $karya->tahun_terbit }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Prodi</label>
                <select name="prodi_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">-</option>
                    @foreach ($prodiList as $prodi)
                        <option value="{{ $prodi->id }}" @selected($karya->prodi_id === $prodi->id)>{{ $prodi->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Link (opsional, untuk sumber link)</label>
                <input name="link_url" value="{{ $karya->link_url }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Ganti Berkas PDF (opsional)</label>
                <input type="file" name="file" accept="application/pdf" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid gap-3 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Akses</label>
                    <select name="akses" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="internal" @selected($karya->akses === 'internal')>Internal</option>
                        <option value="publik" @selected($karya->akses === 'publik')>Publik</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Embargo sampai (opsional)</label>
                    <input name="embargo_sampai" type="date" value="{{ $karya->embargo_sampai?->format('Y-m-d') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection