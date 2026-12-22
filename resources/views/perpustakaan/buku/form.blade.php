@extends('layouts.app')

@section('judul', $buku->exists ? 'Ubah Buku' : 'Tambah Buku')

@section('konten')
    <div class="max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" enctype="multipart/form-data" action="{{ $buku->exists ? route('perpustakaan.buku.update', $buku) : route('perpustakaan.buku.store') }}" class="space-y-4">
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
                    <label for="isbn" class="mb-1 block text-sm font-medium text-slate-700">ISBN (opsional)</label>
                    <input id="isbn" name="isbn" type="text" maxlength="20" value="{{ old('isbn', $buku->isbn) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="edisi" class="mb-1 block text-sm font-medium text-slate-700">Edisi (opsional)</label>
                    <input id="edisi" name="edisi" type="text" maxlength="60" value="{{ old('edisi', $buku->edisi) }}" placeholder="Contoh: Cetakan ke-2 / Edisi 3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="bahasa" class="mb-1 block text-sm font-medium text-slate-700">Bahasa</label>
                    <input id="bahasa" name="bahasa" type="text" maxlength="40" value="{{ old('bahasa', $buku->bahasa ?: 'Indonesia') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="kategori_buku_id" class="mb-1 block text-sm font-medium text-slate-700">Klasifikasi / Kategori DDC</label>
                    <select id="kategori_buku_id" name="kategori_buku_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Pilih kategori (opsional)</option>
                        @foreach ($daftarKategori as $kat)
                            <option value="{{ $kat->id }}" @selected((int) old('kategori_buku_id', $buku->kategori_buku_id) === $kat->id)>{{ $kat->label_lengkap }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="kategori" class="mb-1 block text-sm font-medium text-slate-700">Kategori Bebas (opsional)</label>
                    <input id="kategori" name="kategori" type="text" maxlength="60" value="{{ old('kategori', $buku->kategori) }}" placeholder="Diisi otomatis jika pilih DDC" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="lokasi_rak" class="mb-1 block text-sm font-medium text-slate-700">Lokasi Rak (opsional)</label>
                    <input id="lokasi_rak" name="lokasi_rak" type="text" maxlength="80" value="{{ old('lokasi_rak', $buku->lokasi_rak) }}" placeholder="Contoh: Rak A-02" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="jumlah_salinan" class="mb-1 block text-sm font-medium text-slate-700">Jumlah Salinan</label>
                    <input id="jumlah_salinan" name="jumlah_salinan" type="number" min="1" max="1000" required value="{{ old('jumlah_salinan', $buku->jumlah_salinan ?? 1) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @if ($buku->exists)
                        <p class="mt-1 text-xs text-slate-500">{{ $buku->sedang_dipinjam }} salinan sedang dipinjam. Untuk mengelola kode inventaris satuan, buka halaman Eksemplar.</p>
                    @else
                        <p class="mt-1 text-xs text-slate-500">Eksemplar dengan kode inventaris unik akan dibuat otomatis.</p>
                    @endif
                </div>
            </div>

            <div>
                <label for="sinopsis" class="mb-1 block text-sm font-medium text-slate-700">Sinopsis (opsional)</label>
                <textarea id="sinopsis" name="sinopsis" rows="3" maxlength="2000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('sinopsis', $buku->sinopsis) }}</textarea>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <label for="cover" class="mb-1 block text-sm font-medium text-slate-700">Cover Buku (opsional, maks. 2 MB)</label>
                <input id="cover" name="cover" type="file" accept=".jpg,.jpeg,.png,.webp" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-indigo-700">
                <p class="mt-1 text-xs text-slate-500">Format JPG, PNG, atau WEBP. Disimpan langsung di public/uploads/perpustakaan.</p>
                @if ($buku->cover_ada)
                    <div class="mt-3 flex flex-wrap items-center gap-3">
                        <img src="{{ $buku->cover_url }}" alt="Cover {{ $buku->judul }}" class="h-24 w-16 rounded border border-slate-200 object-cover">
                        <label class="flex items-center gap-2 text-xs text-slate-700">
                            <input type="checkbox" name="hapus_cover" value="1" class="rounded border-slate-300">
                            Hapus cover saat ini
                        </label>
                    </div>
                @endif
            </div>

            <div class="flex flex-wrap gap-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('perpustakaan.buku.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
