@extends('layouts.app')

@section('judul', $akreditasi->exists ? 'Ubah Akreditasi Prodi' : 'Tambah Akreditasi Prodi')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ $akreditasi->exists ? route('akreditasi.prodi.update', $akreditasi) : route('akreditasi.prodi.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @if ($akreditasi->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div>
                <label for="prodi_id" class="mb-1 block text-sm font-medium text-slate-700">Program Studi</label>
                <select id="prodi_id" name="prodi_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">- Pilih program studi -</option>
                    @foreach ($prodi as $p)
                        <option value="{{ $p->id }}" @selected((string) old('prodi_id', $akreditasi->prodi_id) === (string) $p->id)>{{ $p->nama_lengkap }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-slate-500">Satu prodi dapat memiliki lebih dari satu riwayat akreditasi.</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="peringkat" class="mb-1 block text-sm font-medium text-slate-700">Peringkat</label>
                    <select id="peringkat" name="peringkat" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">- Pilih peringkat -</option>
                        @foreach (\App\Models\AkreditasiProdi::opsiPeringkat() as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('peringkat', $akreditasi->peringkat) === (string) $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="lembaga" class="mb-1 block text-sm font-medium text-slate-700">Lembaga</label>
                    <input id="lembaga" name="lembaga" type="text" list="daftar-lembaga" maxlength="50" required value="{{ old('lembaga', $akreditasi->lembaga) }}" placeholder="BAN-PT" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <datalist id="daftar-lembaga">
                        @foreach (\App\Models\AkreditasiProdi::opsiLembaga() as $lembaga)
                            <option value="{{ $lembaga }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="sm:col-span-2">
                    <label for="nomor_sk" class="mb-1 block text-sm font-medium text-slate-700">Nomor SK</label>
                    <input id="nomor_sk" name="nomor_sk" type="text" maxlength="100" required value="{{ old('nomor_sk', $akreditasi->nomor_sk) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="tanggal_sk" class="mb-1 block text-sm font-medium text-slate-700">Tanggal SK</label>
                    <input id="tanggal_sk" name="tanggal_sk" type="date" required value="{{ old('tanggal_sk', $akreditasi->tanggal_sk?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="masa_berlaku_akhir" class="mb-1 block text-sm font-medium text-slate-700">Masa Berlaku Akhir</label>
                    <input id="masa_berlaku_akhir" name="masa_berlaku_akhir" type="date" required value="{{ old('masa_berlaku_akhir', $akreditasi->masa_berlaku_akhir?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="status" class="mb-1 block text-sm font-medium text-slate-700">Status Data</label>
                    <select id="status" name="status" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach (\App\Models\AkreditasiProdi::opsiStatus() as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('status', $akreditasi->status ?? 'aktif') === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="file_sk" class="mb-1 block text-sm font-medium text-slate-700">Berkas SK (PDF)</label>
                    <input id="file_sk" name="file_sk" type="file" accept=".pdf" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @if ($akreditasi->file_sk)
                        <a href="{{ asset('uploads/'.$akreditasi->file_sk) }}" target="_blank" class="text-xs text-indigo-700 hover:underline">Lihat berkas saat ini</a>
                    @endif
                </div>
            </div>

            <div>
                <label for="dasar_hukum" class="mb-1 block text-sm font-medium text-slate-700">Dasar Hukum / Rujukan</label>
                <textarea id="dasar_hukum" name="dasar_hukum" rows="2" placeholder="contoh: PerBAN-PT 20/2025; IAPS 5.1" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('dasar_hukum', $akreditasi->dasar_hukum) }}</textarea>
            </div>

            <div>
                <label for="keterangan" class="mb-1 block text-sm font-medium text-slate-700">Keterangan</label>
                <textarea id="keterangan" name="keterangan" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('keterangan', $akreditasi->keterangan) }}</textarea>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('akreditasi.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
            </div>
        </form>
    </div>
@endsection
