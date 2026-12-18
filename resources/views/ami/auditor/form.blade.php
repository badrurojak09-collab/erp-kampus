@extends('layouts.app')

@section('judul', $auditor->exists ? 'Ubah Auditor' : 'Tambah Auditor')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ $auditor->exists ? route('ami.auditor.update', $auditor) : route('ami.auditor.store') }}" class="space-y-4">
            @csrf
            @if ($auditor->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div>
                <label for="nama" class="mb-1 block text-sm font-medium text-slate-700">Nama Auditor</label>
                <input id="nama" name="nama" type="text" maxlength="150" required value="{{ old('nama', $auditor->nama) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="pegawai_id" class="mb-1 block text-sm font-medium text-slate-700">Pegawai/Dosen (opsional)</label>
                    <select id="pegawai_id" name="pegawai_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">- Pilih pegawai -</option>
                        @foreach ($pegawai as $item)
                            <option value="{{ $item->id }}" @selected((string) old('pegawai_id', $auditor->pegawai_id) === (string) $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="unit_kerja_id" class="mb-1 block text-sm font-medium text-slate-700">Unit Kerja</label>
                    <select id="unit_kerja_id" name="unit_kerja_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">- Pilih unit -</option>
                        @foreach ($unitKerja as $item)
                            <option value="{{ $item->id }}" @selected((string) old('unit_kerja_id', $auditor->unit_kerja_id) === (string) $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="sertifikat" class="mb-1 block text-sm font-medium text-slate-700">Nomor Sertifikat Auditor</label>
                <input id="sertifikat" name="sertifikat" type="text" maxlength="150" value="{{ old('sertifikat', $auditor->sertifikat) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                <input type="hidden" name="is_ketua" value="0">
                <input type="checkbox" name="is_ketua" value="1" @checked(old('is_ketua', $auditor->is_ketua)) class="h-4 w-4 rounded border-slate-300">
                Ketua Auditor
            </label>

            <div class="flex gap-2 pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('ami.auditor.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
