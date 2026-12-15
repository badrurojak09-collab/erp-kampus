@extends('layouts.app')

@section('judul', 'Generate Tagihan Massal')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <p class="mb-5 text-sm text-slate-600">
            Sistem membuat satu tagihan untuk setiap mahasiswa aktif sesuai cakupan. Tagihan yang sudah ada
            pada tahun akademik dan jenis yang sama dilewati. Beasiswa aktif otomatis dipotongkan.
        </p>

        <form method="POST" action="{{ route('keuangan.tagihan.generate') }}" class="space-y-4">
            @csrf

            @include('master.partials.kesalahan-validasi')

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="tahun_akademik_id" class="mb-1 block text-sm font-medium text-slate-700">Tahun Akademik</label>
                    <select id="tahun_akademik_id" name="tahun_akademik_id" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach ($daftarTahun as $tahun)
                            <option value="{{ $tahun->id }}" @selected((int) old('tahun_akademik_id') === $tahun->id || ($loop->first && ! old('tahun_akademik_id')))>{{ $tahun->label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="jenis_tagihan_id" class="mb-1 block text-sm font-medium text-slate-700">Jenis Tagihan</label>
                    <select id="jenis_tagihan_id" name="jenis_tagihan_id" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach ($jenisTagihan as $jenis)
                            <option value="{{ $jenis->id }}" @selected((int) old('jenis_tagihan_id') === $jenis->id)>{{ $jenis->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="prodi_id" class="mb-1 block text-sm font-medium text-slate-700">Program Studi</label>
                    <select id="prodi_id" name="prodi_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua prodi</option>
                        @foreach ($prodi as $item)
                            <option value="{{ $item->id }}" @selected((int) old('prodi_id') === $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="angkatan" class="mb-1 block text-sm font-medium text-slate-700">Angkatan</label>
                    <select id="angkatan" name="angkatan" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua angkatan</option>
                        @foreach ($angkatan as $tahun)
                            <option value="{{ $tahun }}" @selected((int) old('angkatan') === (int) $tahun)>{{ $tahun }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="jatuh_tempo" class="mb-1 block text-sm font-medium text-slate-700">Jatuh Tempo</label>
                    <input id="jatuh_tempo" name="jatuh_tempo" type="date" required
                           value="{{ old('jatuh_tempo', $jatuhTempoBawaan) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label for="keterangan" class="mb-1 block text-sm font-medium text-slate-700">Keterangan (opsional)</label>
                <input id="keterangan" name="keterangan" type="text" maxlength="255" value="{{ old('keterangan') }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="flex gap-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700"
                        onclick="return confirm('Generate tagihan untuk semua mahasiswa pada cakupan ini?');">
                    Generate
                </button>
                <a href="{{ route('keuangan.tagihan.index') }}"
                   class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
