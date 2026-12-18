@extends('layouts.app')

@section('judul', $siklus->exists ? 'Ubah Siklus PPEPP' : 'Buat Siklus PPEPP')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ $siklus->exists ? route('spmi.siklus.update', $siklus) : route('spmi.siklus.store') }}" class="space-y-4">
            @csrf
            @if ($siklus->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div>
                <label for="nama" class="mb-1 block text-sm font-medium text-slate-700">Nama Siklus</label>
                <input id="nama" name="nama" type="text" maxlength="150" required value="{{ old('nama', $siklus->nama) }}" placeholder="Siklus SPMI 2026/2027 Ganjil" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="periode" class="mb-1 block text-sm font-medium text-slate-700">Periode</label>
                    <input id="periode" name="periode" type="text" maxlength="50" required value="{{ old('periode', $siklus->periode) }}" placeholder="2026/2027-Ganjil" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="tahun_akademik_id" class="mb-1 block text-sm font-medium text-slate-700">Tahun Akademik</label>
                    <select id="tahun_akademik_id" name="tahun_akademik_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">- Pilih tahun akademik -</option>
                        @foreach ($tahunAkademik as $tahun)
                            <option value="{{ $tahun->id }}" @selected((string) old('tahun_akademik_id', $siklus->tahun_akademik_id) === (string) $tahun->id)>{{ $tahun->label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="status" class="mb-1 block text-sm font-medium text-slate-700">Status</label>
                    <select id="status" name="status" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach (\App\Models\SpmiSiklus::STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('status', $siklus->status) === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="tanggal_mulai" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Mulai</label>
                    <input id="tanggal_mulai" name="tanggal_mulai" type="date" value="{{ old('tanggal_mulai', $siklus->tanggal_mulai?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="tanggal_selesai" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Selesai</label>
                    <input id="tanggal_selesai" name="tanggal_selesai" type="date" value="{{ old('tanggal_selesai', $siklus->tanggal_selesai?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label for="keterangan" class="mb-1 block text-sm font-medium text-slate-700">Keterangan (opsional)</label>
                <textarea id="keterangan" name="keterangan" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('keterangan', $siklus->keterangan) }}</textarea>
            </div>

            <div class="flex gap-2 pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ $siklus->exists ? route('spmi.siklus.show', $siklus) : route('spmi.siklus.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
