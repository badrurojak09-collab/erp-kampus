@extends('layouts.app')

@section('judul', $jenis->exists ? 'Ubah Jenis Tagihan' : 'Tambah Jenis Tagihan')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST"
              action="{{ $jenis->exists ? route('keuangan.jenis-tagihan.update', $jenis) : route('keuangan.jenis-tagihan.store') }}"
              class="space-y-4">
            @csrf
            @if ($jenis->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="kode" class="mb-1 block text-sm font-medium text-slate-700">Kode</label>
                    <input id="kode" name="kode" type="text" maxlength="20" required
                           value="{{ old('kode', $jenis->kode) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                </div>
                <div>
                    <label for="kategori" class="mb-1 block text-sm font-medium text-slate-700">Kategori</label>
                    <select id="kategori" name="kategori" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        @foreach (\App\Models\JenisTagihan::KATEGORI as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('kategori', $jenis->kategori) === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="nama" class="mb-1 block text-sm font-medium text-slate-700">Nama</label>
                <input id="nama" name="nama" type="text" maxlength="100" required
                       value="{{ old('nama', $jenis->nama) }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="denda_persen" class="mb-1 block text-sm font-medium text-slate-700">Denda Persen (%)</label>
                    <input id="denda_persen" name="denda_persen" type="number" step="0.01" min="0" max="100" required
                           value="{{ old('denda_persen', $jenis->denda_persen ?? 0) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                </div>
                <div>
                    <label for="denda_nominal" class="mb-1 block text-sm font-medium text-slate-700">Denda Nominal (Rp)</label>
                    <input id="denda_nominal" name="denda_nominal" type="number" step="1" min="0" required
                           value="{{ old('denda_nominal', (float) ($jenis->denda_nominal ?? 0)) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                </div>
            </div>
            <p class="text-xs text-slate-500">
                Denda nominal dipakai bila lebih dari nol. Jika nol, denda persen dihitung dari nominal tagihan
                setelah jatuh tempo terlewati.
            </p>

            <div class="flex gap-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('keuangan.jenis-tagihan.index') }}"
                   class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
