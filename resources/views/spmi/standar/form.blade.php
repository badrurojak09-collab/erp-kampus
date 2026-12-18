@extends('layouts.app')

@section('judul', $standar->exists ? 'Ubah Standar Mutu' : 'Tambah Standar Mutu')

@section('konten')
    <div class="max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ $standar->exists ? route('spmi.standar.update', $standar) : route('spmi.standar.store') }}" class="space-y-4">
            @csrf
            @if ($standar->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="kode" class="mb-1 block text-sm font-medium text-slate-700">Kode Standar</label>
                    <input id="kode" name="kode" type="text" maxlength="30" required value="{{ old('kode', $standar->kode) }}" placeholder="SNP-1" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="nomor_urut" class="mb-1 block text-sm font-medium text-slate-700">Nomor Urut</label>
                    <input id="nomor_urut" name="nomor_urut" type="number" min="0" max="999" value="{{ old('nomor_urut', $standar->nomor_urut) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label for="nama" class="mb-1 block text-sm font-medium text-slate-700">Nama Standar</label>
                <input id="nama" name="nama" type="text" maxlength="150" required value="{{ old('nama', $standar->nama) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="kategori" class="mb-1 block text-sm font-medium text-slate-700">Kategori (SNP Dikti)</label>
                    <select id="kategori" name="kategori" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach (\App\Models\SpmiStandar::opsiKategori() as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('kategori', $standar->kategori) === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="penanggung_jawab_unit_id" class="mb-1 block text-sm font-medium text-slate-700">Penanggung Jawab Unit</label>
                    <select id="penanggung_jawab_unit_id" name="penanggung_jawab_unit_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">- Pilih unit -</option>
                        @foreach ($unitKerja as $unit)
                            <option value="{{ $unit->id }}" @selected((string) old('penanggung_jawab_unit_id', $standar->penanggung_jawab_unit_id) === (string) $unit->id)>{{ $unit->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="pernyataan" class="mb-1 block text-sm font-medium text-slate-700">Pernyataan Standar</label>
                <textarea id="pernyataan" name="pernyataan" rows="5" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('pernyataan', $standar->pernyataan) }}</textarea>
            </div>

            <div>
                <label for="dasar_hukum" class="mb-1 block text-sm font-medium text-slate-700">Dasar Hukum / Rujukan</label>
                <textarea id="dasar_hukum" name="dasar_hukum" rows="2" placeholder="contoh: Permendiktisaintek 39/2025; Pedoman SPMI 2026; IAPS 5.1" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('dasar_hukum', $standar->dasar_hukum) }}</textarea>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="tahun_berlaku" class="mb-1 block text-sm font-medium text-slate-700">Tahun Berlaku</label>
                    <input id="tahun_berlaku" name="tahun_berlaku" type="number" min="2000" max="2100" value="{{ old('tahun_berlaku', $standar->tahun_berlaku) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="flex items-end">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input type="hidden" name="is_aktif" value="0">
                        <input type="checkbox" name="is_aktif" value="1" @checked(old('is_aktif', $standar->is_aktif ?? true)) class="h-4 w-4 rounded border-slate-300">
                        Aktif
                    </label>
                </div>
            </div>

            <div class="flex gap-2 pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('spmi.standar.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
