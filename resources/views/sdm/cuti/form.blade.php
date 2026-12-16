@extends('layouts.app')

@section('judul', 'Ajukan Cuti')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ route('sdm.cuti.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @include('master.partials.kesalahan-validasi')

            @if ($dosen)
                <p class="text-sm text-slate-600">Pengajuan atas nama: <strong>{{ $pegawai->first()?->nama }}</strong></p>
            @else
                <div>
                    <label for="pegawai_id" class="mb-1 block text-sm font-medium text-slate-700">Pegawai</label>
                    <select id="pegawai_id" name="pegawai_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Pilih pegawai</option>
                        @foreach ($pegawai as $item)
                            <option value="{{ $item->id }}" @selected((int) old('pegawai_id') === $item->id)>{{ $item->nip }} - {{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div>
                <label for="jenis_cuti_id" class="mb-1 block text-sm font-medium text-slate-700">Jenis Cuti</label>
                <select id="jenis_cuti_id" name="jenis_cuti_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Pilih jenis</option>
                    @foreach ($jenisCuti as $item)
                        <option value="{{ $item->id }}" @selected((int) old('jenis_cuti_id') === $item->id)>{{ $item->nama }}{{ $item->butuh_saldo ? '' : ' (tanpa saldo)' }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="tanggal_mulai" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Mulai</label>
                    <input id="tanggal_mulai" name="tanggal_mulai" type="date" required value="{{ old('tanggal_mulai') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="tanggal_selesai" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Selesai</label>
                    <input id="tanggal_selesai" name="tanggal_selesai" type="date" required value="{{ old('tanggal_selesai') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label for="alasan" class="mb-1 block text-sm font-medium text-slate-700">Alasan</label>
                <textarea id="alasan" name="alasan" rows="3" required minlength="5" maxlength="1000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('alasan') }}</textarea>
            </div>

            <div>
                <label for="dokumen" class="mb-1 block text-sm font-medium text-slate-700">Dokumen Pendukung</label>
                <input id="dokumen" name="dokumen" type="file" accept=".pdf,.jpg,.jpeg,.png" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <p class="mt-1 text-xs text-slate-500">
                    Wajib untuk cuti sakit (surat dokter) dan cuti melahirkan (surat dokter atau surat keterangan lahir).
                    Format PDF/JPG/PNG, maksimal 2 MB. Disimpan di <code>public/uploads/cuti</code>.
                </p>
                @if ($maksCutiMelahirkan ?? null)
                    <p class="mt-1 text-xs text-slate-500">Batas durasi cuti melahirkan saat ini: {{ $maksCutiMelahirkan }} hari.</p>
                @endif
                @error('dokumen') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="flex gap-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Kirim Pengajuan</button>
                <a href="{{ route('sdm.cuti.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</a>
            </div>
        </form>
    </div>
@endsection
