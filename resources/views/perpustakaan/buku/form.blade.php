@extends('layouts.app')

@section('judul', $buku->exists ? 'Ubah Buku' : 'Tambah Buku')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ $buku->exists ? route('perpustakaan.buku.update', $buku) : route('perpustakaan.buku.store') }}" class="space-y-4">
            @csrf
            @if ($buku->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div>
                <label for="judul" class="mb-1 block text-sm font-medium text-slate-700">Judul</label>
                <input id="judul" name="judul" type="text" maxlength="200" required value="{{ old('judul', $buku->judul) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="pengarang" class="mb-1 block text-sm font-medium text-slate-700">Pengarang</label>
                    <input id="pengarang" name="pengarang" type="text" maxlength="150" required value="{{ old('pengarang', $buku->pengarang) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="penerbit" class="mb-1 block text-sm font-medium text-slate-700">Penerbit</label>
                    <input id="penerbit" name="penerbit" type="text" maxlength="150" value="{{ old('penerbit', $buku->penerbit) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="tahun" class="mb-1 block text-sm font-medium text-slate-700">Tahun</label>
                    <input id="tahun" name="tahun" type="number" min="1900" max="{{ now()->year + 1 }}" value="{{ old('tahun', $buku->tahun) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="isbn" class="mb-1 block text-sm font-medium text-slate-700">ISBN</label>
                    <input id="isbn" name="isbn" type="text" maxlength="20" value="{{ old('isbn', $buku->isbn) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="kategori" class="mb-1 block text-sm font-medium text-slate-700">Kategori</label>
                    <input id="kategori" name="kategori" type="text" maxlength="60" value="{{ old('kategori', $buku->kategori) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="jumlah_salinan" class="mb-1 block text-sm font-medium text-slate-700">Jumlah Salinan</label>
                    <input id="jumlah_salinan" name="jumlah_salinan" type="number" min="1" max="1000" required value="{{ old('jumlah_salinan', $buku->jumlah_salinan ?? 1) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @if ($buku->exists)
                        <p class="mt-1 text-xs text-slate-500">{{ $buku->sedang_dipinjam }} salinan sedang dipinjam.</p>
                    @endif
                </div>
            </div>

            <div>
                <label for="sinopsis" class="mb-1 block text-sm font-medium text-slate-700">Sinopsis (opsional)</label>
                <textarea id="sinopsis" name="sinopsis" rows="3" maxlength="2000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('sinopsis', $buku->sinopsis) }}</textarea>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('perpustakaan.buku.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
