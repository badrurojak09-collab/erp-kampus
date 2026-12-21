@extends('layouts.app')

@section('judul', 'Bagan Akun')

@section('konten')
    <div class="space-y-4">
        @if (session('sukses'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('sukses') }}</div>
        @endif
        @include('master.partials.kesalahan-validasi')

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-900">Tambah Akun</h2>
            <form method="POST" action="{{ route('keuangan.akun.store') }}" class="mt-3 flex flex-wrap items-end gap-2">
                @csrf
                <div>
                    <label for="kode" class="mb-1 block text-xs font-medium text-slate-500">Kode</label>
                    <input id="kode" name="kode" type="text" maxlength="20" required value="{{ old('kode') }}" class="w-28 rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm">
                </div>
                <div class="min-w-[200px] flex-1">
                    <label for="nama" class="mb-1 block text-xs font-medium text-slate-500">Nama Akun</label>
                    <input id="nama" name="nama" type="text" maxlength="120" required value="{{ old('nama') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="tipe" class="mb-1 block text-xs font-medium text-slate-500">Tipe</label>
                    <select id="tipe" name="tipe" required class="w-40 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach ($tipe as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('tipe') === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <input type="hidden" name="is_aktif" value="1">
                <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Tambah</button>
            </form>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Kode</th>
                            <th class="px-5 py-3">Nama Akun</th>
                            <th class="px-5 py-3">Tipe</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($akun as $item)
                            <tr>
                                <td class="px-5 py-3 font-mono text-xs">{{ $item->kode }}</td>
                                <td class="px-5 py-3" colspan="4">
                                    <form method="POST" action="{{ route('keuangan.akun.update', $item) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        @method('PUT')
                                        <input name="kode" type="text" maxlength="20" required value="{{ $item->kode }}" class="w-24 rounded-lg border border-slate-300 px-2 py-1 font-mono text-xs">
                                        <input name="nama" type="text" maxlength="120" required value="{{ $item->nama }}" class="min-w-[180px] flex-1 rounded-lg border border-slate-300 px-2 py-1 text-sm">
                                        <select name="tipe" class="rounded-lg border border-slate-300 bg-white px-2 py-1 text-sm">
                                            @foreach ($tipe as $nilai => $label)
                                                <option value="{{ $nilai }}" @selected($item->tipe === $nilai)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <label class="flex items-center gap-1 text-xs text-slate-600">
                                            <input type="checkbox" name="is_aktif" value="1" class="h-4 w-4 rounded border-slate-300 text-emerald-700" @checked($item->is_aktif)>
                                            Aktif
                                        </label>
                                        <button type="submit" class="rounded-lg border border-emerald-200 px-3 py-1 text-xs font-medium text-emerald-700 hover:bg-emerald-50">Simpan</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
