@extends('layouts.app')

@section('judul', $modeEdit ? 'Edit Fasilitas Kampus' : 'Tambah Fasilitas Kampus')

@section('konten')
    @include('cms.partials.nav')

    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST"
              action="{{ $modeEdit ? route('cms.fasilitas.update', $fasilitas) : route('cms.fasilitas.store') }}"
              enctype="multipart/form-data"
              class="space-y-4">
            @csrf
            @if ($modeEdit)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div>
                <label for="nama" class="mb-1 block text-sm font-medium text-slate-700">Nama Fasilitas</label>
                <input id="nama" name="nama" type="text" required maxlength="120" value="{{ old('nama', $fasilitas->nama) }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="kategori" class="mb-1 block text-sm font-medium text-slate-700">Kategori</label>
                    <input id="kategori" name="kategori" type="text" maxlength="60" value="{{ old('kategori', $fasilitas->kategori) }}"
                           placeholder="Contoh: Akademik, Riset & Lab"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="urutan" class="mb-1 block text-sm font-medium text-slate-700">Urutan</label>
                    <input id="urutan" name="urutan" type="number" min="0" max="999" value="{{ old('urutan', $fasilitas->urutan) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label for="deskripsi" class="mb-1 block text-sm font-medium text-slate-700">Deskripsi</label>
                <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="1000"
                          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('deskripsi', $fasilitas->deskripsi) }}</textarea>
            </div>

            <div>
                <label for="gambar" class="mb-1 block text-sm font-medium text-slate-700">Foto Fasilitas (opsional)</label>
                @if ($fasilitas->gambar_url)
                    <img src="{{ $fasilitas->gambar_url }}" alt="{{ $fasilitas->nama }}" class="mb-2 h-28 w-44 rounded-xl border border-slate-200 object-cover">
                @endif
                <input id="gambar" name="gambar" type="file" accept=".jpg,.jpeg,.png,.webp"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <p class="mt-1 text-xs text-slate-500">JPG, PNG, atau WEBP maksimal 2 MB.</p>
                @if ($modeEdit && $fasilitas->gambar)
                    <label class="mt-2 flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="hapus_gambar" value="1" class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                        Hapus foto
                    </label>
                @endif
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="is_aktif" value="1" @checked(old('is_aktif', $fasilitas->is_aktif)) class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                Tampilkan di halaman depan
            </label>

            <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                <a href="{{ route('cms.fasilitas.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    {{ $modeEdit ? 'Simpan Perubahan' : 'Tambah Fasilitas' }}
                </button>
            </div>
        </form>
    </div>
@endsection
