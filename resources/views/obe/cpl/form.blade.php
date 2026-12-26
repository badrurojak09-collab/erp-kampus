@extends('layouts.app')

@section('judul', $item->id ? 'Ubah CPL' : 'Tambah CPL')

@section('konten')
    <div class="mx-auto max-w-3xl space-y-5">
        <div class="poles-card poles-card-pad">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="poles-heading-md">{{ $item->id ? 'Ubah CPL' : 'Tambah CPL' }}</h2>
                    <p class="mt-1 text-sm poles-body">Lengkapi data Capaian Pembelajaran Lulusan.</p>
                </div>
                <a href="{{ route('obe.cpl.index') }}" class="poles-btn poles-btn-secondary">Kembali</a>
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
                  action="{{ $item->id ? route('obe.cpl.update', $item) : route('obe.cpl.store') }}"
                  class="mt-5 space-y-4">
                @csrf
                @if ($item->id)
                    @method('PUT')
                @endif

                <div class="grid gap-4 sm:grid-cols-2">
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
                    <div>
                        <label for="kurikulum_id" class="mb-1 block text-sm font-medium" style="color: var(--poles-ink)">Kurikulum</label>
                        <select id="kurikulum_id" name="kurikulum_id"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[var(--tema-utama)] focus:outline-none focus:ring-2 focus:ring-[var(--tema-utama)]/20">
                            <option value="">Pilih kurikulum (opsional)</option>
                            @foreach ($daftarKurikulum as $kurikulum)
                                <option value="{{ $kurikulum->id }}" @selected(old('kurikulum_id', $item->kurikulum_id) == $kurikulum->id)>
                                    {{ $kurikulum->nama }}
                                </option>
                            @endforeach
                        </select>
                        @error('kurikulum_id')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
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
                        <label for="kategori" class="mb-1 block text-sm font-medium" style="color: var(--poles-ink)">Kategori</label>
                        <select id="kategori" name="kategori" required
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[var(--tema-utama)] focus:outline-none focus:ring-2 focus:ring-[var(--tema-utama)]/20">
                            @foreach (['sikap' => 'Sikap', 'pengetahuan' => 'Pengetahuan', 'keterampilan_umum' => 'Keterampilan Umum', 'keterampilan_khusus' => 'Keterampilan Khusus'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('kategori', $item->kategori) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('kategori')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="deskripsi" class="mb-1 block text-sm font-medium" style="color: var(--poles-ink)">Deskripsi</label>
                    <textarea id="deskripsi" name="deskripsi" rows="4"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[var(--tema-utama)] focus:outline-none focus:ring-2 focus:ring-[var(--tema-utama)]/20">{{ old('deskripsi', $item->deskripsi) }}</textarea>
                    @error('deskripsi')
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

                <div class="flex justify-end gap-2">
                    <a href="{{ route('obe.cpl.index') }}" class="poles-btn poles-btn-secondary">Batal</a>
                    <button type="submit" class="poles-btn poles-btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
@endsection
