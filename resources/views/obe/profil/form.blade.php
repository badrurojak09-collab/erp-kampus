@extends('layouts.app')

@section('judul', $item->id ? 'Ubah Profil Lulusan' : 'Tambah Profil Lulusan')

@section('konten')
    <div class="mx-auto max-w-3xl space-y-5">
        <div class="poles-card poles-card-pad">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="poles-heading-md">{{ $item->id ? 'Ubah Profil Lulusan' : 'Tambah Profil Lulusan' }}</h2>
                    <p class="mt-1 text-sm poles-body">Lengkapi data profil lulusan sesuai program studi.</p>
                </div>
                <a href="{{ route('obe.profil.index') }}" class="poles-btn poles-btn-secondary">Kembali</a>
            </div>

            @if ($errors->any())
                <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <p class="font-semibold">Periksa kembali isian berikut:</p>
                    <ul class="mt-2 list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST"
                  action="{{ $item->id ? route('obe.profil.update', $item) : route('obe.profil.store') }}"
                  class="mt-5 space-y-4">
                @csrf
                @if ($item->id)
                    @method('PUT')
                @endif

                <div>
                    <label for="prodi_id" class="mb-1 block text-sm font-medium" style="color: var(--poles-ink)">Program Studi</label>
                    <select id="prodi_id" name="prodi_id" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[var(--tema-utama)] focus:outline-none focus:ring-2 focus:ring-[var(--tema-utama)]/20">
                        <option value="">Pilih program studi</option>
                        @foreach ($daftarProdi as $prodi)
                            <option value="{{ $prodi->id }}" @selected(old('prodi_id', $item->prodi_id) == $prodi->id)>
                                {{ $prodi->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('prodi_id')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="kode" class="mb-1 block text-sm font-medium" style="color: var(--poles-ink)">Kode</label>
                        <input id="kode" name="kode" type="text" value="{{ old('kode', $item->kode) }}" required
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[var(--tema-utama)] focus:outline-none focus:ring-2 focus:ring-[var(--tema-utama)]/20">
                        @error('kode')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="urutan" class="mb-1 block text-sm font-medium" style="color: var(--poles-ink)">Urutan</label>
                        <input id="urutan" name="urutan" type="number" min="0" value="{{ old('urutan', $item->urutan ?? 0) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[var(--tema-utama)] focus:outline-none focus:ring-2 focus:ring-[var(--tema-utama)]/20">
                        @error('urutan')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="nama" class="mb-1 block text-sm font-medium" style="color: var(--poles-ink)">Nama</label>
                    <input id="nama" name="nama" type="text" value="{{ old('nama', $item->nama) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[var(--tema-utama)] focus:outline-none focus:ring-2 focus:ring-[var(--tema-utama)]/20">
                    @error('nama')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="deskripsi" class="mb-1 block text-sm font-medium" style="color: var(--poles-ink)">Deskripsi</label>
                    <textarea id="deskripsi" name="deskripsi" rows="4"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[var(--tema-utama)] focus:outline-none focus:ring-2 focus:ring-[var(--tema-utama)]/20">{{ old('deskripsi', $item->deskripsi) }}</textarea>
                    @error('deskripsi')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end gap-2">
                    <a href="{{ route('obe.profil.index') }}" class="poles-btn poles-btn-secondary">Batal</a>
                    <button type="submit" class="poles-btn poles-btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
@endsection
