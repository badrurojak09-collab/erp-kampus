@extends('layouts.app')

@section('judul', 'Tambah Karya Repositori')

@section('konten')
<div class="mx-auto max-w-3xl space-y-5">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold text-slate-900">Tambah Karya</h2>
        <form method="POST" action="{{ route('repositori.store') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
            @csrf
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Jenis Karya</label>
                <select name="jenis_karya" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required>
                    @foreach (['skripsi','tesis','laporan_magang','laporan_mbkm','produk','artikel','lain_lain'] as $jenis)
                        <option value="{{ $jenis }}">{{ $jenis }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Judul</label>
                <input name="judul" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Abstrak</label>
                <textarea name="abstrak" rows="5" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Kata Kunci</label>
                <input name="kata_kunci" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid gap-3 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Bahasa</label>
                    <input name="bahasa" value="id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Tahun Terbit</label>
                    <input name="tahun_terbit" type="number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Prodi</label>
                <select name="prodi_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">-</option>
                    @foreach ($prodiList as $prodi)
                        <option value="{{ $prodi->id }}">{{ $prodi->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Sumber</label>
                <select name="sumber_file" id="sumber_file" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required>
                    <option value="unggah">Unggah PDF (maks {{ $ukuranMaks }} MB)</option>
                    <option value="link">Link Google Drive / URL</option>
                </select>
            </div>
            <div id="blok-unggah">
                <label class="mb-1 block text-sm font-medium text-slate-700">Berkas PDF</label>
                <input type="file" name="file" accept="application/pdf" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <p class="mt-1 text-xs text-slate-500">Berkas disimpan di Drive kampus bila aktif; bila gagal, tersimpan lokal.</p>
            </div>
            <div id="blok-link" class="hidden">
                <label class="mb-1 block text-sm font-medium text-slate-700">Link</label>
                <input name="link_url" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <p class="mt-1 text-xs text-slate-500">Untuk Google Drive, atur berbagi ke "siapa saja yang punya link". Link folder tidak didukung. Link non-Drive mungkin tidak dapat dipratinjau.</p>
            </div>
            <div class="grid gap-3 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Akses</label>
                    <select name="akses" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="internal">Internal</option>
                        <option value="publik">Publik</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Embargo sampai (opsional)</label>
                    <input name="embargo_sampai" type="date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
            </div>
        </form>
    </div>
</div>
<script>
document.getElementById('sumber_file').addEventListener('change', function () {
    document.getElementById('blok-unggah').classList.toggle('hidden', this.value !== 'unggah');
    document.getElementById('blok-link').classList.toggle('hidden', this.value !== 'link');
});
</script>
@endsection