@extends('layouts.app')

@section('judul', $modeEdit ? 'Edit Berita / Agenda' : 'Tulis Berita / Agenda')

@section('konten')
    @include('cms.partials.nav')

    <div class="max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST"
              action="{{ $modeEdit ? route('cms.artikel.update', $artikel) : route('cms.artikel.store') }}"
              enctype="multipart/form-data"
              class="space-y-4">
            @csrf
            @if ($modeEdit)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="tipe" class="mb-1 block text-sm font-medium text-slate-700">Tipe</label>
                    <select id="tipe" name="tipe" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach ($tipePilihan as $kode => $label)
                            <option value="{{ $kode }}" @selected(old('tipe', $artikel->tipe) === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="mb-1 block text-sm font-medium text-slate-700">Status Publikasi</label>
                    <select id="status" name="status" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach ($statusPilihan as $kode => $label)
                            <option value="{{ $kode }}" @selected(old('status', $artikel->status) === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="tanggal_publikasi" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Publikasi</label>
                    <input id="tanggal_publikasi" name="tanggal_publikasi" type="date" required
                           value="{{ old('tanggal_publikasi', $artikel->tanggal_publikasi?->toDateString() ?? now()->toDateString()) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label for="judul" class="mb-1 block text-sm font-medium text-slate-700">Judul</label>
                <input id="judul" name="judul" type="text" required maxlength="200" value="{{ old('judul', $artikel->judul) }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label for="ringkasan" class="mb-1 block text-sm font-medium text-slate-700">Ringkasan (opsional)</label>
                <textarea id="ringkasan" name="ringkasan" rows="2" maxlength="400"
                          placeholder="Jika dikosongkan, otomatis diringkas dari isi."
                          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('ringkasan', $artikel->ringkasan) }}</textarea>
            </div>

            <div>
                <label for="isi" class="mb-1 block text-sm font-medium text-slate-700">Isi Lengkap</label>
                <textarea id="isi" name="isi" rows="9" required
                          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('isi', $artikel->isi) }}</textarea>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-600">Detail Khusus Agenda (opsional untuk Berita)</p>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="tanggal_acara" class="mb-1 block text-xs font-medium text-slate-700">Tanggal Acara</label>
                        <input id="tanggal_acara" name="tanggal_acara" type="date"
                               value="{{ old('tanggal_acara', $artikel->tanggal_acara?->toDateString()) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="waktu_acara" class="mb-1 block text-xs font-medium text-slate-700">Waktu</label>
                        <input id="waktu_acara" name="waktu_acara" type="text" maxlength="50"
                               value="{{ old('waktu_acara', $artikel->waktu_acara) }}" placeholder="09.00 – 12.00 WIB"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="lokasi" class="mb-1 block text-xs font-medium text-slate-700">Lokasi</label>
                        <input id="lokasi" name="lokasi" type="text" maxlength="180"
                               value="{{ old('lokasi', $artikel->lokasi) }}" placeholder="Auditorium Kampus"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
            </div>

            <div>
                <label for="gambar" class="mb-1 block text-sm font-medium text-slate-700">Gambar Utama (opsional)</label>
                @if ($artikel->gambar_url)
                    <img src="{{ $artikel->gambar_url }}" alt="{{ $artikel->judul }}" class="mb-2 h-28 w-48 rounded-xl border border-slate-200 object-cover">
                @endif
                <input id="gambar" name="gambar" type="file" accept=".jpg,.jpeg,.png,.webp"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <p class="mt-1 text-xs text-slate-500">JPG, PNG, atau WEBP maksimal 2 MB.</p>
                @if ($modeEdit && $artikel->gambar)
                    <label class="mt-2 flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="hapus_gambar" value="1" class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                        Hapus gambar
                    </label>
                @endif
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="is_unggulan" value="1" @checked(old('is_unggulan', $artikel->is_unggulan)) class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                Jadikan Sorotan Utama di Beranda
            </label>

            <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                <a href="{{ route('cms.artikel.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    {{ $modeEdit ? 'Simpan Perubahan' : 'Simpan Berita / Agenda' }}
                </button>
            </div>
        </form>
    </div>
@endsection
