@extends('layouts.app')

@section('judul', 'Ubah Akreditasi Institusi')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ route('akreditasi.institusi.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            @include('master.partials.kesalahan-validasi')

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="peringkat" class="mb-1 block text-sm font-medium text-slate-700">Peringkat</label>
                    <select id="peringkat" name="peringkat" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">- Pilih peringkat -</option>
                        @foreach (\App\Models\AkreditasiProdi::PERINGKAT as $nilai)
                            <option value="{{ $nilai }}" @selected(old('peringkat', $institusi->peringkat) === $nilai)>{{ $nilai }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="lembaga" class="mb-1 block text-sm font-medium text-slate-700">Lembaga</label>
                    <input id="lembaga" name="lembaga" type="text" list="daftar-lembaga-institusi" maxlength="50" required value="{{ old('lembaga', $institusi->lembaga) }}" placeholder="BAN-PT" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <datalist id="daftar-lembaga-institusi">
                        @foreach (\App\Models\AkreditasiProdi::LEMBAGA as $lembaga)
                            <option value="{{ $lembaga }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="sm:col-span-2">
                    <label for="nomor_sk" class="mb-1 block text-sm font-medium text-slate-700">Nomor SK</label>
                    <input id="nomor_sk" name="nomor_sk" type="text" maxlength="100" required value="{{ old('nomor_sk', $institusi->nomor_sk) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="tanggal_sk" class="mb-1 block text-sm font-medium text-slate-700">Tanggal SK</label>
                    <input id="tanggal_sk" name="tanggal_sk" type="date" required value="{{ old('tanggal_sk', $institusi->tanggal_sk?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="masa_berlaku_akhir" class="mb-1 block text-sm font-medium text-slate-700">Masa Berlaku Akhir</label>
                    <input id="masa_berlaku_akhir" name="masa_berlaku_akhir" type="date" required value="{{ old('masa_berlaku_akhir', $institusi->masa_berlaku_akhir?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('akreditasi.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
            </div>
        </form>
    </div>
@endsection
