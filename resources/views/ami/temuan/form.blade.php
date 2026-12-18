@extends('layouts.app')

@section('judul', $temuan->exists ? 'Ubah Temuan Audit' : 'Catat Temuan Audit')

@section('konten')
    <div class="max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ $temuan->exists ? route('ami.temuan.update', $temuan) : route('ami.temuan.store') }}" class="space-y-4">
            @csrf
            @if ($temuan->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="periode_id" class="mb-1 block text-sm font-medium text-slate-700">Periode AMI</label>
                    <select id="periode_id" name="periode_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">- Pilih periode -</option>
                        @foreach ($periode as $item)
                            <option value="{{ $item->id }}" @selected((string) old('periode_id', $temuan->periode_id) === (string) $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="kategori" class="mb-1 block text-sm font-medium text-slate-700">Kategori</label>
                    <select id="kategori" name="kategori" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach (\App\Models\AmiTemuan::opsiKategori() as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('kategori', $temuan->kategori) === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="uraian" class="mb-1 block text-sm font-medium text-slate-700">Uraian Temuan</label>
                <textarea id="uraian" name="uraian" rows="3" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('uraian', $temuan->uraian) }}</textarea>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="standar_id" class="mb-1 block text-sm font-medium text-slate-700">Standar Mutu</label>
                    <select id="standar_id" name="standar_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">- Pilih standar -</option>
                        @foreach ($standar as $item)
                            <option value="{{ $item->id }}" @selected((string) old('standar_id', $temuan->standar_id) === (string) $item->id)>{{ $item->kode }} - {{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="instrumen_id" class="mb-1 block text-sm font-medium text-slate-700">Butir Instrumen (opsional)</label>
                    <select id="instrumen_id" name="instrumen_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">- Tanpa instrumen -</option>
                        @foreach ($instrumen as $item)
                            <option value="{{ $item->id }}" @selected((string) old('instrumen_id', $temuan->instrumen_id) === (string) $item->id)>{{ \Illuminate\Support\Str::limit($item->pertanyaan, 70) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="prodi_id" class="mb-1 block text-sm font-medium text-slate-700">Program Studi</label>
                    <select id="prodi_id" name="prodi_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">- Pilih prodi -</option>
                        @foreach ($prodi as $item)
                            <option value="{{ $item->id }}" @selected((string) old('prodi_id', $temuan->prodi_id) === (string) $item->id)>{{ $item->nama_lengkap }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="unit_kerja_id" class="mb-1 block text-sm font-medium text-slate-700">Unit Kerja</label>
                    <select id="unit_kerja_id" name="unit_kerja_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">- Pilih unit -</option>
                        @foreach ($unitKerja as $item)
                            <option value="{{ $item->id }}" @selected((string) old('unit_kerja_id', $temuan->unit_kerja_id) === (string) $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="auditor_id" class="mb-1 block text-sm font-medium text-slate-700">Auditor</label>
                    <select id="auditor_id" name="auditor_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">- Pilih auditor -</option>
                        @foreach ($auditor as $item)
                            <option value="{{ $item->id }}" @selected((string) old('auditor_id', $temuan->auditor_id) === (string) $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="tanggal" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Temuan</label>
                    <input id="tanggal" name="tanggal" type="date" required value="{{ old('tanggal', $temuan->tanggal?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="status" class="mb-1 block text-sm font-medium text-slate-700">Status</label>
                    <select id="status" name="status" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach (\App\Models\AmiTemuan::opsiStatus() as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('status', $temuan->status) === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex gap-2 pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ $temuan->exists ? route('ami.temuan.show', $temuan) : route('ami.temuan.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
