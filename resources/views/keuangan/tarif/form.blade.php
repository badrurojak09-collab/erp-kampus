@extends('layouts.app')

@section('judul', $tarif->exists ? 'Ubah Tarif Tagihan' : 'Tambah Tarif Tagihan')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST"
              action="{{ $tarif->exists ? route('keuangan.tarif.update', $tarif) : route('keuangan.tarif.store') }}"
              class="space-y-4">
            @csrf
            @if ($tarif->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div>
                <label for="jenis_tagihan_id" class="mb-1 block text-sm font-medium text-slate-700">Jenis Tagihan</label>
                <select id="jenis_tagihan_id" name="jenis_tagihan_id" required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    @foreach ($jenisTagihan as $item)
                        <option value="{{ $item->id }}" @selected((int) old('jenis_tagihan_id', $tarif->jenis_tagihan_id) === $item->id)>{{ $item->nama }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="prodi_id" class="mb-1 block text-sm font-medium text-slate-700">Program Studi</label>
                    <select id="prodi_id" name="prodi_id"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua prodi</option>
                        @foreach ($prodi as $item)
                            <option value="{{ $item->id }}" @selected((int) old('prodi_id', $tarif->prodi_id) === $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="angkatan" class="mb-1 block text-sm font-medium text-slate-700">Angkatan</label>
                    <input id="angkatan" name="angkatan" type="number" min="2000" max="2100"
                           value="{{ old('angkatan', $tarif->angkatan) }}" placeholder="Semua angkatan"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label for="mahasiswa_id" class="mb-1 block text-sm font-medium text-slate-700">Tarif Khusus Mahasiswa</label>
                <select id="mahasiswa_id" name="mahasiswa_id"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Tidak ada (pakai prodi/angkatan)</option>
                    @foreach ($mahasiswa as $item)
                        <option value="{{ $item->id }}" @selected((int) old('mahasiswa_id', $tarif->mahasiswa_id) === $item->id)>
                            {{ $item->nim }} - {{ $item->nama }} ({{ $item->prodi?->nama }})
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-slate-500">Tarif khusus mahasiswa dipakai lebih dulu daripada tarif prodi/angkatan.</p>
            </div>

            <div>
                <label for="nominal" class="mb-1 block text-sm font-medium text-slate-700">Nominal (Rp)</label>
                <input id="nominal" name="nominal" type="number" step="1" min="0" required
                       value="{{ old('nominal', (float) ($tarif->nominal ?? 0)) }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="flex gap-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('keuangan.tarif.index') }}"
                   class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
