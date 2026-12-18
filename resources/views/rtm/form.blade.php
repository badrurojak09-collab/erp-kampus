@extends('layouts.app')

@section('judul', $rtm->exists ? 'Ubah RTM' : 'Tambah RTM')

@section('konten')
    <div class="max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ $rtm->exists ? route('rtm.update', $rtm) : route('rtm.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @if ($rtm->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="tanggal" class="mb-1 block text-sm font-medium text-slate-700">Tanggal RTM</label>
                    <input id="tanggal" name="tanggal" type="date" required value="{{ old('tanggal', $rtm->tanggal?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="tahun_akademik_id" class="mb-1 block text-sm font-medium text-slate-700">Tahun Akademik</label>
                    <select id="tahun_akademik_id" name="tahun_akademik_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">- Pilih tahun akademik -</option>
                        @foreach ($tahunAkademik as $tahun)
                            <option value="{{ $tahun->id }}" @selected((string) old('tahun_akademik_id', $rtm->tahun_akademik_id) === (string) $tahun->id)>{{ $tahun->label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="agenda" class="mb-1 block text-sm font-medium text-slate-700">Agenda</label>
                <textarea id="agenda" name="agenda" rows="3" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('agenda', $rtm->agenda) }}</textarea>
            </div>

            <div>
                <label for="peserta" class="mb-1 block text-sm font-medium text-slate-700">Peserta</label>
                <textarea id="peserta" name="peserta" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('peserta', $rtm->peserta) }}</textarea>
            </div>

            <div>
                <label for="notulen" class="mb-1 block text-sm font-medium text-slate-700">Notulen</label>
                <textarea id="notulen" name="notulen" rows="5" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('notulen', $rtm->notulen) }}</textarea>
            </div>

            <div>
                <label for="lampiran" class="mb-1 block text-sm font-medium text-slate-700">Lampiran (opsional)</label>
                <input id="lampiran" name="lampiran" type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @if ($rtm->lampiran)
                    <p class="mt-1 text-xs text-slate-500">Lampiran saat ini: <a href="{{ asset('uploads/'.$rtm->lampiran) }}" target="_blank" class="text-indigo-700 hover:underline">lihat</a></p>
                @endif
            </div>

            <div class="flex gap-2 pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ $rtm->exists ? route('rtm.show', $rtm) : route('rtm.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
