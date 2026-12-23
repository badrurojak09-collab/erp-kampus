@extends('layouts.app')

@section('judul', 'Konten Website')

@section('konten')
    @include('cms.partials.nav')

    <div class="max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <p class="mb-5 text-sm text-slate-500">
            Isi halaman beranda publik (landing page): identitas, profil, keunggulan, kontak, dan media.
            Nilai yang dikosongkan memakai default sistem.
        </p>

        <form method="POST" action="{{ route('konten-website.update') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')

            @include('master.partials.kesalahan-validasi')

            <div>
                <h2 class="mb-3 text-sm font-semibold text-slate-900">Identitas Institusi</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="nama_institusi" class="mb-1 block text-sm font-medium text-slate-700">Nama Institusi</label>
                        <input id="nama_institusi" name="nama_institusi" type="text" maxlength="150" required value="{{ old('nama_institusi', $pengaturan->nama_institusi) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="jenis_perguruan_tinggi" class="mb-1 block text-sm font-medium text-slate-700">Jenis Perguruan Tinggi</label>
                        <select id="jenis_perguruan_tinggi" name="jenis_perguruan_tinggi" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            @foreach ($jenis as $nilai => $label)
                                <option value="{{ $nilai }}" @selected(old('jenis_perguruan_tinggi', $pengaturan->jenis_perguruan_tinggi) === $nilai)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="tagline" class="mb-1 block text-sm font-medium text-slate-700">Tagline</label>
                        <input id="tagline" name="tagline" type="text" maxlength="200" value="{{ old('tagline', $pengaturan->tagline) }}" placeholder="{{ config('sistem.konten.tagline') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="sambutan" class="mb-1 block text-sm font-medium text-slate-700">Sambutan</label>
                        <textarea id="sambutan" name="sambutan" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('sambutan', $pengaturan->sambutan) }}</textarea>
                        <p class="mt-1 text-xs text-slate-500">Kosongkan untuk memakai sambutan default.</p>
                    </div>
                </div>
            </div>

            <div class="border-t border-slate-100 pt-4">
                <h2 class="mb-3 text-sm font-semibold text-slate-900">Profil</h2>
                <div class="grid gap-4">
                    <div>
                        <label for="visi" class="mb-1 block text-sm font-medium text-slate-700">Visi</label>
                        <textarea id="visi" name="visi" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('visi', $pengaturan->visi) }}</textarea>
                    </div>
                    <div>
                        <label for="misi" class="mb-1 block text-sm font-medium text-slate-700">Misi</label>
                        <textarea id="misi" name="misi" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('misi', $pengaturan->misi) }}</textarea>
                        <p class="mt-1 text-xs text-slate-500">Satu poin per baris.</p>
                    </div>
                    <div>
                        <label for="sejarah" class="mb-1 block text-sm font-medium text-slate-700">Sejarah Singkat</label>
                        <textarea id="sejarah" name="sejarah" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('sejarah', $pengaturan->sejarah) }}</textarea>
                    </div>
                </div>
            </div>

            <div class="border-t border-slate-100 pt-4">
                <h2 class="mb-1 text-sm font-semibold text-slate-900">Daftar Keunggulan</h2>
                <p class="mb-2 text-xs text-slate-500">Satu keunggulan per baris. Maksimal 12 baris.</p>
                <textarea id="keunggulan" name="keunggulan" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('keunggulan', implode("\n", (array) ($pengaturan->keunggulan ?? []))) }}</textarea>
            </div>

            <div class="border-t border-slate-100 pt-4">
                <h2 class="mb-3 text-sm font-semibold text-slate-900">Alamat &amp; Kontak</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="alamat" class="mb-1 block text-sm font-medium text-slate-700">Alamat</label>
                        <textarea id="alamat" name="alamat" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('alamat', $pengaturan->alamat) }}</textarea>
                    </div>
                    <div>
                        <label for="telepon" class="mb-1 block text-sm font-medium text-slate-700">Telepon</label>
                        <input id="telepon" name="telepon" type="text" maxlength="50" value="{{ old('telepon', $pengaturan->telepon) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="email" class="mb-1 block text-sm font-medium text-slate-700">Email</label>
                        <input id="email" name="email" type="email" maxlength="100" value="{{ old('email', $pengaturan->email) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
            </div>

            <div class="border-t border-slate-100 pt-4">
                <h2 class="mb-3 text-sm font-semibold text-slate-900">Sosial Media</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($sosialMedia as $kunci => $label)
                        <div>
                            <label for="sosial_{{ $kunci }}" class="mb-1 block text-sm font-medium text-slate-700">{{ $label }}</label>
                            <input id="sosial_{{ $kunci }}" name="sosial_media[{{ $kunci }}]" type="url" maxlength="255"
                                   value="{{ old('sosial_media.'.$kunci, $pengaturan->sosial_media[$kunci] ?? '') }}"
                                   placeholder="https://" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="border-t border-slate-100 pt-4">
                <h2 class="mb-3 text-sm font-semibold text-slate-900">Logo dan Foto (opsional)</h2>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <p class="mb-2 text-sm font-medium text-slate-700">Logo</p>
                        @if ($pengaturan->logo_url)
                            <img src="{{ $pengaturan->logo_url }}" alt="Logo institusi" class="mb-2 h-16 w-16 rounded-lg border border-slate-200 bg-white object-contain p-1">
                        @endif
                        <input id="logo" name="logo" type="file" accept=".jpg,.jpeg,.png" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <p class="mt-1 text-xs text-slate-500">JPG atau PNG, maksimal 1 MB.</p>
                        @if ($pengaturan->logo)
                            <label class="mt-2 flex items-center gap-2 text-sm text-slate-600">
                                <input type="checkbox" name="hapus_logo" value="1" class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                                Hapus logo
                            </label>
                        @endif
                    </div>
                    <div>
                        <p class="mb-2 text-sm font-medium text-slate-700">Foto Beranda</p>
                        @if ($pengaturan->foto_url)
                            <img src="{{ $pengaturan->foto_url }}" alt="Foto beranda" class="mb-2 h-24 w-full rounded-lg border border-slate-200 object-cover">
                        @endif
                        <input id="foto" name="foto" type="file" accept=".jpg,.jpeg,.png,.webp" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <p class="mt-1 text-xs text-slate-500">JPG, PNG, atau WEBP, maksimal 2 MB. Disimpan di <code>public/uploads/konten</code>.</p>
                        @if ($pengaturan->foto)
                            <label class="mt-2 flex items-center gap-2 text-sm text-slate-600">
                                <input type="checkbox" name="hapus_foto" value="1" class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                                Hapus foto
                            </label>
                        @endif
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Konten</button>
            </div>
        </form>
    </div>
@endsection
