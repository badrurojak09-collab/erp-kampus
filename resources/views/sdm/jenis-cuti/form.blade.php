@extends('layouts.app')

@section('judul', $jenis->exists ? 'Ubah Jenis Cuti' : 'Tambah Jenis Cuti')

@section('konten')
    <div class="max-w-xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ $jenis->exists ? route('sdm.jenis-cuti.update', $jenis) : route('sdm.jenis-cuti.store') }}" class="space-y-4">
            @csrf
            @if ($jenis->exists)
                @method('PUT')
            @endif
            @include('master.partials.kesalahan-validasi')

            <div>
                <label for="kode" class="mb-1 block text-sm font-medium text-slate-700">Kode</label>
                <input id="kode" name="kode" type="text" maxlength="20" required value="{{ old('kode', $jenis->kode) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="nama" class="mb-1 block text-sm font-medium text-slate-700">Nama</label>
                <input id="nama" name="nama" type="text" maxlength="100" required value="{{ old('nama', $jenis->nama) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="butuh_saldo" value="1" class="rounded border-slate-300" @checked(old('butuh_saldo', $jenis->butuh_saldo ?? true))>
                Potong saldo cuti saat disetujui
            </label>

            <div class="flex gap-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('sdm.jenis-cuti.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
