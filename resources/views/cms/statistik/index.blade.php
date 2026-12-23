@extends('layouts.app')

@section('judul', 'Statistik Kampus')

@section('konten')
    @include('cms.partials.nav')

    @include('master.partials.kesalahan-validasi')

    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-sm font-semibold uppercase tracking-wide text-indigo-700">Tambah Statistik / Capaian</h2>
        <p class="mt-1 text-xs text-slate-500">
            Pilih sumber <strong>Otomatis</strong> agar angka mengikuti data master real-time, atau <strong>Manual</strong> untuk mengisi capaian khusus (mis. Alumni, Mitra Industri, Rasio Kelulusan).
        </p>

        <form method="POST" action="{{ route('cms.statistik.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
            @csrf
            <div class="lg:col-span-2">
                <label class="mb-1 block text-xs font-semibold text-slate-700">Label</label>
                <input name="label" type="text" required maxlength="100" value="{{ old('label') }}" placeholder="Contoh: Mahasiswa Aktif"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Sumber Data</label>
                <select name="sumber" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    @foreach ($sumberPilihan as $kode => $label)
                        <option value="{{ $kode }}" @selected(old('sumber', 'manual') === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Nilai / Cadangan</label>
                <input name="nilai" type="text" maxlength="50" value="{{ old('nilai') }}" placeholder="Contoh: 1.500"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Akhiran</label>
                <input name="suffix" type="text" maxlength="20" value="{{ old('suffix') }}" placeholder="+ / %"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Urutan</label>
                <input name="urutan" type="number" min="0" max="999" value="{{ old('urutan', 0) }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2 lg:col-span-4">
                <label class="mb-1 block text-xs font-semibold text-slate-700">Keterangan Singkat (opsional)</label>
                <input name="keterangan" type="text" maxlength="160" value="{{ old('keterangan') }}" placeholder="Terdaftar pada semester berjalan"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="flex items-end justify-between gap-3 sm:col-span-2 lg:col-span-2">
                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="is_aktif" value="1" checked class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                    Aktif
                </label>
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    + Tambah
                </button>
            </div>
        </form>
    </div>

    <div class="space-y-4">
        @forelse ($daftar as $item)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <form method="POST" action="{{ route('cms.statistik.update', $item) }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
                    @csrf
                    @method('PUT')
                    <div class="lg:col-span-2">
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Label</label>
                        <input name="label" type="text" required maxlength="100" value="{{ $item->label }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Sumber</label>
                        <select name="sumber" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            @foreach ($sumberPilihan as $kode => $label)
                                <option value="{{ $kode }}" @selected($item->sumber === $kode)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Nilai / Cadangan</label>
                        <input name="nilai" type="text" maxlength="50" value="{{ $item->nilai }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Akhiran</label>
                        <input name="suffix" type="text" maxlength="20" value="{{ $item->suffix }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Urutan</label>
                        <input name="urutan" type="number" min="0" max="999" value="{{ $item->urutan }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Keterangan</label>
                        <input name="keterangan" type="text" maxlength="160" value="{{ $item->keterangan }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="flex items-end text-xs text-slate-500">
                        <p>Tampil di beranda: <strong class="text-slate-900">{{ $item->nilaiTampil($ringkasanDb) }}{{ $item->suffix }}</strong></p>
                    </div>
                    <div class="flex flex-wrap items-end justify-end gap-2 sm:col-span-2">
                        <label class="mr-auto flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="is_aktif" value="1" @checked($item->is_aktif) class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                            Aktif
                        </label>
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700">
                            Simpan
                        </button>
                    </div>
                </form>

                <div class="mt-3 flex justify-end border-t border-slate-100 pt-3">
                    <form method="POST" action="{{ route('cms.statistik.destroy', $item) }}" onsubmit="return confirm('Hapus statistik ini?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
                Belum ada statistik khusus. Halaman depan otomatis menampilkan ringkasan dari data master.
            </div>
        @endforelse
    </div>
@endsection
