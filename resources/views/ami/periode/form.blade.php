@extends('layouts.app')

@section('judul', $periode->exists ? 'Ubah Periode AMI' : 'Buat Periode AMI')

@section('konten')
    <div class="max-w-4xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ $periode->exists ? route('ami.periode.update', $periode) : route('ami.periode.store') }}" class="space-y-4">
            @csrf
            @if ($periode->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="nama" class="mb-1 block text-sm font-medium text-slate-700">Nama Periode</label>
                    <input id="nama" name="nama" type="text" maxlength="150" required value="{{ old('nama', $periode->nama) }}" placeholder="AMI Tahun Akademik 2026/2027" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="tahun_akademik_id" class="mb-1 block text-sm font-medium text-slate-700">Tahun Akademik</label>
                    <select id="tahun_akademik_id" name="tahun_akademik_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">- Pilih tahun akademik -</option>
                        @foreach ($tahunAkademik as $tahun)
                            <option value="{{ $tahun->id }}" @selected((string) old('tahun_akademik_id', $periode->tahun_akademik_id) === (string) $tahun->id)>{{ $tahun->label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <label for="tahun" class="mb-1 block text-sm font-medium text-slate-700">Tahun</label>
                        <input id="tahun" name="tahun" type="number" min="2000" max="2100" required value="{{ old('tahun', $periode->tahun) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="tanggal_mulai" class="mb-1 block text-sm font-medium text-slate-700">Mulai</label>
                        <input id="tanggal_mulai" name="tanggal_mulai" type="date" value="{{ old('tanggal_mulai', $periode->tanggal_mulai?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="tanggal_selesai" class="mb-1 block text-sm font-medium text-slate-700">Selesai</label>
                        <input id="tanggal_selesai" name="tanggal_selesai" type="date" value="{{ old('tanggal_selesai', $periode->tanggal_selesai?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="status" class="mb-1 block text-sm font-medium text-slate-700">Status</label>
                    <select id="status" name="status" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach (\App\Models\AmiPeriode::STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('status', $periode->status) === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="lingkup" class="mb-1 block text-sm font-medium text-slate-700">Lingkup Audit (ringkas)</label>
                    <input id="lingkup" name="lingkup" type="text" maxlength="3000" value="{{ old('lingkup', $periode->lingkup) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="grid gap-4 lg:grid-cols-3">
                <fieldset class="rounded-xl border border-slate-200 p-3">
                    <legend class="px-1 text-xs font-semibold uppercase tracking-wide text-slate-500">Program Studi</legend>
                    <div class="max-h-44 space-y-1 overflow-y-auto text-sm">
                        @forelse ($prodi as $item)
                            <label class="flex items-center gap-2 text-slate-700">
                                <input type="checkbox" name="prodi_ids[]" value="{{ $item->id }}" @checked(in_array($item->id, $terpilih['prodi_ids'], true)) class="h-4 w-4 rounded border-slate-300">
                                {{ $item->nama_lengkap }}
                            </label>
                        @empty
                            <p class="text-xs text-slate-500">Belum ada prodi.</p>
                        @endforelse
                    </div>
                </fieldset>
                <fieldset class="rounded-xl border border-slate-200 p-3">
                    <legend class="px-1 text-xs font-semibold uppercase tracking-wide text-slate-500">Unit Kerja</legend>
                    <div class="max-h-44 space-y-1 overflow-y-auto text-sm">
                        @forelse ($unitKerja as $item)
                            <label class="flex items-center gap-2 text-slate-700">
                                <input type="checkbox" name="unit_ids[]" value="{{ $item->id }}" @checked(in_array($item->id, $terpilih['unit_ids'], true)) class="h-4 w-4 rounded border-slate-300">
                                {{ $item->nama }}
                            </label>
                        @empty
                            <p class="text-xs text-slate-500">Belum ada unit kerja.</p>
                        @endforelse
                    </div>
                </fieldset>
                <fieldset class="rounded-xl border border-slate-200 p-3">
                    <legend class="px-1 text-xs font-semibold uppercase tracking-wide text-slate-500">Standar Diaudit</legend>
                    <div class="max-h-44 space-y-1 overflow-y-auto text-sm">
                        @forelse ($standar as $item)
                            <label class="flex items-center gap-2 text-slate-700">
                                <input type="checkbox" name="standar_ids[]" value="{{ $item->id }}" @checked(in_array($item->id, $terpilih['standar_ids'], true)) class="h-4 w-4 rounded border-slate-300">
                                {{ $item->kode }} - {{ $item->nama }}
                            </label>
                        @empty
                            <p class="text-xs text-slate-500">Belum ada standar.</p>
                        @endforelse
                    </div>
                </fieldset>
            </div>

            <div>
                <label for="keterangan" class="mb-1 block text-sm font-medium text-slate-700">Keterangan (opsional)</label>
                <textarea id="keterangan" name="keterangan" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('keterangan', $periode->keterangan) }}</textarea>
            </div>

            <div class="flex gap-2 pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('ami.periode.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
