@extends('layouts.app')

@section('judul', $pengumuman->exists ? 'Ubah Pengumuman' : 'Tambah Pengumuman')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ $pengumuman->exists ? route('pengumuman.kelola.update', $pengumuman) : route('pengumuman.kelola.store') }}" class="space-y-4">
            @csrf
            @if ($pengumuman->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div>
                <label for="judul" class="mb-1 block text-sm font-medium text-slate-700">Judul</label>
                <input id="judul" name="judul" type="text" maxlength="200" required value="{{ old('judul', $pengumuman->judul) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label for="isi" class="mb-1 block text-sm font-medium text-slate-700">Isi</label>
                <textarea id="isi" name="isi" rows="6" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('isi', $pengumuman->isi) }}</textarea>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="target" class="mb-1 block text-sm font-medium text-slate-700">Target Pembaca</label>
                    <select id="target" name="target" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach (\App\Models\Pengumuman::TARGET as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('target', $pengumuman->target ?? 'semua') === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="target_peran" class="mb-1 block text-sm font-medium text-slate-700">Peran (bila target Peran)</label>
                    <select id="target_peran" name="target_peran" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">-</option>
                        @foreach ($daftarPeran as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('target_peran', $pengumuman->target_peran) === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="target_prodi_id" class="mb-1 block text-sm font-medium text-slate-700">Program Studi (bila target Prodi)</label>
                <select id="target_prodi_id" name="target_prodi_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">-</option>
                    @foreach ($prodi as $item)
                        <option value="{{ $item->id }}" @selected((int) old('target_prodi_id', $pengumuman->target_prodi_id) === $item->id)>{{ $item->nama }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="tanggal_mulai" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Mulai</label>
                    <input id="tanggal_mulai" name="tanggal_mulai" type="date" required value="{{ old('tanggal_mulai', $pengumuman->tanggal_mulai?->format('Y-m-d') ?? now()->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="tanggal_berakhir" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Berakhir</label>
                    <input id="tanggal_berakhir" name="tanggal_berakhir" type="date" required value="{{ old('tanggal_berakhir', $pengumuman->tanggal_berakhir?->format('Y-m-d') ?? now()->addWeek()->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="status" class="mb-1 block text-sm font-medium text-slate-700">Status</label>
                    <select id="status" name="status" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach (\App\Models\Pengumuman::STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('status', $pengumuman->status ?? 'draf') === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('pengumuman.kelola.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
