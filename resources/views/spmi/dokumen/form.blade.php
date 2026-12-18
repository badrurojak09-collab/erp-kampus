@extends('layouts.app')

@section('judul', $dokumen->exists ? 'Ubah Dokumen Mutu' : 'Tambah Dokumen Mutu')

@section('konten')
    <div class="max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ $dokumen->exists ? route('spmi.dokumen.update', $dokumen) : route('spmi.dokumen.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @if ($dokumen->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="kode" class="mb-1 block text-sm font-medium text-slate-700">Kode</label>
                    <input id="kode" name="kode" type="text" maxlength="50" value="{{ old('kode', $dokumen->kode) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label for="judul" class="mb-1 block text-sm font-medium text-slate-700">Judul</label>
                    <input id="judul" name="judul" type="text" maxlength="200" required value="{{ old('judul', $dokumen->judul) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="jenis" class="mb-1 block text-sm font-medium text-slate-700">Jenis</label>
                    <select id="jenis" name="jenis" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach (\App\Models\SpmiDokumen::opsiJenis() as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('jenis', $dokumen->jenis) === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="versi" class="mb-1 block text-sm font-medium text-slate-700">Versi</label>
                    <input id="versi" name="versi" type="text" maxlength="20" value="{{ old('versi', $dokumen->versi) }}" placeholder="01" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="status" class="mb-1 block text-sm font-medium text-slate-700">Status</label>
                    <select id="status" name="status" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach (\App\Models\SpmiDokumen::opsiStatus() as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('status', $dokumen->status) === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="tanggal_terbit" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Terbit</label>
                    <input id="tanggal_terbit" name="tanggal_terbit" type="date" value="{{ old('tanggal_terbit', $dokumen->tanggal_terbit?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="tahun" class="mb-1 block text-sm font-medium text-slate-700">Tahun</label>
                    <input id="tahun" name="tahun" type="number" min="2000" max="2100" value="{{ old('tahun', $dokumen->tahun ?? now()->year) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="pemilik" class="mb-1 block text-sm font-medium text-slate-700">Pemilik</label>
                    <input id="pemilik" name="pemilik" type="text" maxlength="150" value="{{ old('pemilik', $dokumen->pemilik) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="prodi_id" class="mb-1 block text-sm font-medium text-slate-700">Program Studi (opsional)</label>
                    <select id="prodi_id" name="prodi_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Institusi</option>
                        @foreach ($prodi as $item)
                            <option value="{{ $item->id }}" @selected((string) old('prodi_id', $dokumen->prodi_id) === (string) $item->id)>{{ $item->nama_lengkap }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="unit_kerja_id" class="mb-1 block text-sm font-medium text-slate-700">Unit Kerja</label>
                    <select id="unit_kerja_id" name="unit_kerja_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">- Pilih unit -</option>
                        @foreach ($unitKerja as $unit)
                            <option value="{{ $unit->id }}" @selected((string) old('unit_kerja_id', $dokumen->unit_kerja_id) === (string) $unit->id)>{{ $unit->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="ringkasan" class="mb-1 block text-sm font-medium text-slate-700">Ringkasan</label>
                <textarea id="ringkasan" name="ringkasan" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('ringkasan', $dokumen->ringkasan) }}</textarea>
            </div>

            <div>
                <label for="dasar_hukum" class="mb-1 block text-sm font-medium text-slate-700">Dasar Hukum / Rujukan</label>
                <textarea id="dasar_hukum" name="dasar_hukum" rows="2" placeholder="contoh: Permendiktisaintek 39/2025; Pedoman SPMI 2026" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('dasar_hukum', $dokumen->dasar_hukum) }}</textarea>
            </div>

            <div>
                <label for="file" class="mb-1 block text-sm font-medium text-slate-700">Berkas PDF/Word {{ $dokumen->exists ? '(kosongkan bila tidak diganti)' : '' }}</label>
                <input id="file" name="file" type="file" accept=".pdf,.doc,.docx" @required(! $dokumen->exists) class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <p class="mt-1 text-xs text-slate-500">PDF atau Word, maksimal 8 MB. Disimpan lokal, lalu dicoba unggah ke Google Drive bila dikonfigurasi.</p>
            </div>

            <div class="flex gap-2 pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('spmi.dokumen.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
