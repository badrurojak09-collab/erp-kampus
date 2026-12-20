@extends('layouts.app')

@section('judul', 'Ajukan Cuti Akademik')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-6 flex items-start justify-between gap-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Formulir Cuti Akademik</h2>
                <p class="text-sm text-slate-500">Cuti akademik diajukan per semester dan harus diverifikasi admin akademik. Mahasiswa berstatus cuti tidak dapat mengisi KRS.</p>
            </div>
            <a href="{{ route('cuti-akademik.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
        </div>

        <form method="POST" action="{{ route('cuti-akademik.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf

            @include('master.partials.kesalahan-validasi')

            @if ($hanyaDiri)
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                    <span class="font-medium">Mahasiswa:</span>
                    {{ $mahasiswaSendiri?->nama ?? '-' }} ({{ $mahasiswaSendiri?->nim ?? '-' }})
                </div>
            @else
                <div>
                    <label for="mahasiswa_id" class="mb-1 block text-sm font-medium text-slate-700">Mahasiswa <span class="text-rose-600">*</span></label>
                    <select id="mahasiswa_id" name="mahasiswa_id" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        <option value="">Pilih mahasiswa</option>
                        @foreach ($mahasiswa as $mhs)
                            <option value="{{ $mhs->id }}" @selected((int) old('mahasiswa_id') === $mhs->id)>
                                {{ $mhs->nim }} - {{ $mhs->nama }} ({{ $mhs->prodi?->nama }})
                            </option>
                        @endforeach
                    </select>
                    @error('mahasiswa_id') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
            @endif

            <div>
                <label for="tahun_akademik_id" class="mb-1 block text-sm font-medium text-slate-700">Tahun Akademik <span class="text-rose-600">*</span></label>
                <select id="tahun_akademik_id" name="tahun_akademik_id" required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    <option value="">Pilih tahun akademik</option>
                    @foreach ($daftarTahunAkademik as $tahun)
                        <option value="{{ $tahun->id }}" @selected((int) old('tahun_akademik_id', $tahunAktifId) === $tahun->id)>{{ $tahun->label }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-slate-500">Periode cuti mengikuti semester tahun akademik yang dipilih.</p>
                @error('tahun_akademik_id') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="tanggal_mulai" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Mulai <span class="text-rose-600">*</span></label>
                    <input id="tanggal_mulai" name="tanggal_mulai" type="date" value="{{ old('tanggal_mulai') }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('tanggal_mulai') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="tanggal_selesai" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Selesai <span class="text-rose-600">*</span></label>
                    <input id="tanggal_selesai" name="tanggal_selesai" type="date" value="{{ old('tanggal_selesai') }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('tanggal_selesai') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="alasan" class="mb-1 block text-sm font-medium text-slate-700">Alasan <span class="text-rose-600">*</span></label>
                <textarea id="alasan" name="alasan" rows="3" required maxlength="1000"
                          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">{{ old('alasan') }}</textarea>
                @error('alasan') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="nomor_sk" class="mb-1 block text-sm font-medium text-slate-700">Nomor SK (opsional)</label>
                    <input id="nomor_sk" name="nomor_sk" type="text" maxlength="100" value="{{ old('nomor_sk') }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('nomor_sk') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="lampiran" class="mb-1 block text-sm font-medium text-slate-700">Lampiran (opsional)</label>
                    <input id="lampiran" name="lampiran" type="file" accept=".pdf,.jpg,.jpeg,.png"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <p class="mt-1 text-xs text-slate-500">PDF/JPG/PNG, maksimal 2 MB.</p>
                    @error('lampiran') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Kirim Pengajuan</button>
                <a href="{{ route('cuti-akademik.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Batal</a>
            </div>
        </form>
    </div>
@endsection
