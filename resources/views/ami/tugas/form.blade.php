@extends('layouts.app')

@section('judul', $tugas->exists ? 'Ubah Tugas Audit' : 'Tambah Tugas Audit')

@section('konten')
    <div class="max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ $tugas->exists ? route('ami.tugas.update', $tugas) : route('ami.tugas.store') }}" class="space-y-4">
            @csrf
            @if ($tugas->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="periode_id" class="mb-1 block text-sm font-medium text-slate-700">Periode AMI</label>
                    <select id="periode_id" name="periode_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">- Pilih periode -</option>
                        @foreach ($periode as $item)
                            <option value="{{ $item->id }}" @selected((string) old('periode_id', $tugas->periode_id) === (string) $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="auditor_id" class="mb-1 block text-sm font-medium text-slate-700">Auditor</label>
                    <select id="auditor_id" name="auditor_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">- Pilih auditor -</option>
                        @foreach ($auditor as $item)
                            <option value="{{ $item->id }}" @selected((string) old('auditor_id', $tugas->auditor_id) === (string) $item->id)>{{ $item->nama }}{{ $item->is_ketua ? ' (Ketua)' : '' }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="unit_kerja_id" class="mb-1 block text-sm font-medium text-slate-700">Unit Kerja</label>
                    <select id="unit_kerja_id" name="unit_kerja_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">- Pilih unit -</option>
                        @foreach ($unitKerja as $item)
                            <option value="{{ $item->id }}" @selected((string) old('unit_kerja_id', $tugas->unit_kerja_id) === (string) $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="prodi_id" class="mb-1 block text-sm font-medium text-slate-700">Program Studi</label>
                    <select id="prodi_id" name="prodi_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">- Pilih prodi -</option>
                        @foreach ($prodi as $item)
                            <option value="{{ $item->id }}" @selected((string) old('prodi_id', $tugas->prodi_id) === (string) $item->id)>{{ $item->nama_lengkap }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="tanggal" class="mb-1 block text-sm font-medium text-slate-700">Tanggal</label>
                    <input id="tanggal" name="tanggal" type="date" required value="{{ old('tanggal', $tugas->tanggal?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="ruang" class="mb-1 block text-sm font-medium text-slate-700">Ruang</label>
                    <input id="ruang" name="ruang" type="text" maxlength="100" value="{{ old('ruang', $tugas->ruang) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="status" class="mb-1 block text-sm font-medium text-slate-700">Status</label>
                    <select id="status" name="status" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach (\App\Models\AmiTugas::STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('status', $tugas->status) === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="catatan" class="mb-1 block text-sm font-medium text-slate-700">Catatan</label>
                <textarea id="catatan" name="catatan" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('catatan', $tugas->catatan) }}</textarea>
            </div>

            <div class="flex gap-2 pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('ami.tugas.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
