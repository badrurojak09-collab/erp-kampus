@extends('layouts.app')

@section('judul', $anggota->exists ? 'Ubah Anggota Perpustakaan' : 'Tambah Anggota Perpustakaan')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ $anggota->exists ? route('perpustakaan.anggota.update', $anggota) : route('perpustakaan.anggota.store') }}" class="space-y-4">
            @csrf
            @if ($anggota->exists)
                @method('PUT')
            @endif
            @include('master.partials.kesalahan-validasi')

            @if ($anggota->exists)
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm">
                    <p class="font-mono text-xs text-slate-500">{{ $anggota->nomor_anggota }}</p>
                    <p class="font-semibold text-slate-900">{{ $anggota->nama }}</p>
                    <p class="text-xs text-slate-600">{{ $anggota->label_tipe }} &middot; {{ $anggota->identitas }} &middot; {{ $anggota->unit }}</p>
                </div>
            @else
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="tipe" class="mb-1 block text-sm font-medium text-slate-700">Tipe Anggota</label>
                        <select id="tipe" name="tipe" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            @foreach (\App\Models\AnggotaPerpustakaan::TIPE as $nilai => $label)
                                <option value="{{ $nilai }}" @selected(old('tipe') === $nilai)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="mahasiswa_id" class="mb-1 block text-sm font-medium text-slate-700">Mahasiswa</label>
                    <select id="mahasiswa_id" name="mahasiswa_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Pilih mahasiswa</option>
                        @foreach ($mahasiswa as $item)
                            <option value="{{ $item->id }}" @selected((int) old('mahasiswa_id') === $item->id)>{{ $item->nim }} - {{ $item->nama }} ({{ $item->prodi?->nama }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="dosen_id" class="mb-1 block text-sm font-medium text-slate-700">Dosen</label>
                    <select id="dosen_id" name="dosen_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Pilih dosen</option>
                        @foreach ($dosen as $item)
                            <option value="{{ $item->id }}" @selected((int) old('dosen_id') === $item->id)>{{ $item->nidn }} - {{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="pegawai_id" class="mb-1 block text-sm font-medium text-slate-700">Pegawai</label>
                    <select id="pegawai_id" name="pegawai_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Pilih pegawai</option>
                        @foreach ($pegawai as $item)
                            <option value="{{ $item->id }}" @selected((int) old('pegawai_id') === $item->id)>{{ $item->nip }} - {{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <p class="text-xs text-slate-500">Isi kolom sesuai tipe anggota. Kolom lain boleh kosong.</p>
            @endif

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="tanggal_daftar" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Daftar</label>
                    <input id="tanggal_daftar" name="tanggal_daftar" type="date" required value="{{ old('tanggal_daftar', optional($anggota->tanggal_daftar)->format('Y-m-d') ?? now()->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="masa_berlaku" class="mb-1 block text-sm font-medium text-slate-700">Masa Berlaku</label>
                    <input id="masa_berlaku" name="masa_berlaku" type="date" value="{{ old('masa_berlaku', optional($anggota->masa_berlaku)->format('Y-m-d')) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="status" class="mb-1 block text-sm font-medium text-slate-700">Status</label>
                    <select id="status" name="status" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach (\App\Models\AnggotaPerpustakaan::STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('status', $anggota->status_efektif) === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="catatan" class="mb-1 block text-sm font-medium text-slate-700">Catatan (opsional)</label>
                <input id="catatan" name="catatan" type="text" maxlength="255" value="{{ old('catatan', $anggota->catatan) }}" placeholder="Contoh: Alasan blokir atau keterangan khusus" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="flex flex-wrap gap-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                @if ($anggota->exists)
                    <a href="{{ route('perpustakaan.anggota.kartu', $anggota) }}" target="_blank" class="rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2.5 text-sm font-medium text-indigo-800 hover:bg-indigo-100">Cetak Kartu PDF</a>
                @endif
                <a href="{{ route('perpustakaan.anggota.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
