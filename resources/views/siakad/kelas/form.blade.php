@extends('layouts.app')

@section('judul', $kelas->exists ? 'Ubah Kelas' : 'Tambah Kelas')

@section('konten')
    <div class="max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-6 flex items-start justify-between gap-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">
                    {{ $kelas->exists ? 'Ubah Data Kelas' : 'Tambah Data Kelas' }}
                </h2>
                <p class="text-sm text-slate-500">Jadwal dosen dan ruang tidak boleh bentrok pada tahun akademik yang sama.</p>
            </div>
            <a href="{{ route('kelas.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
        </div>

        <form method="POST" action="{{ $kelas->exists ? route('kelas.update', $kelas) : route('kelas.store') }}" class="space-y-4">
            @csrf
            @if ($kelas->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="mata_kuliah_id" class="mb-1 block text-sm font-medium text-slate-700">Mata Kuliah <span class="text-rose-600">*</span></label>
                    <select id="mata_kuliah_id" name="mata_kuliah_id" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        <option value="">Pilih mata kuliah</option>
                        @foreach ($daftarMataKuliah as $mataKuliah)
                            <option value="{{ $mataKuliah->id }}" @selected((int) old('mata_kuliah_id', $kelas->mata_kuliah_id) === $mataKuliah->id)>
                                {{ $mataKuliah->kode }} - {{ $mataKuliah->nama }} ({{ $mataKuliah->sks }} SKS, {{ $mataKuliah->prodi?->nama }})
                            </option>
                        @endforeach
                    </select>
                    @error('mata_kuliah_id') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="tahun_akademik_id" class="mb-1 block text-sm font-medium text-slate-700">Tahun Akademik <span class="text-rose-600">*</span></label>
                    <select id="tahun_akademik_id" name="tahun_akademik_id" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        <option value="">Pilih tahun akademik</option>
                        @foreach ($daftarTahunAkademik as $tahun)
                            <option value="{{ $tahun->id }}" @selected((int) old('tahun_akademik_id', $kelas->tahun_akademik_id) === $tahun->id)>{{ $tahun->label }}</option>
                        @endforeach
                    </select>
                    @error('tahun_akademik_id') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="dosen_id" class="mb-1 block text-sm font-medium text-slate-700">Dosen Pengampu <span class="text-rose-600">*</span></label>
                    <select id="dosen_id" name="dosen_id" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        <option value="">Pilih dosen</option>
                        @foreach ($daftarDosen as $dosen)
                            <option value="{{ $dosen->id }}" @selected((int) old('dosen_id', $kelas->dosen_id) === $dosen->id)>
                                {{ $dosen->nama }} ({{ $dosen->prodi?->nama }})
                            </option>
                        @endforeach
                    </select>
                    @error('dosen_id') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="kode_kelas" class="mb-1 block text-sm font-medium text-slate-700">Kode Kelas <span class="text-rose-600">*</span></label>
                    <input id="kode_kelas" name="kode_kelas" type="text" value="{{ old('kode_kelas', $kelas->kode_kelas) }}" placeholder="A" maxlength="5" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('kode_kelas') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="ruang" class="mb-1 block text-sm font-medium text-slate-700">Ruang <span class="text-rose-600">*</span></label>
                    <input id="ruang" name="ruang" type="text" value="{{ old('ruang', $kelas->ruang) }}" placeholder="Ruang A-201" maxlength="50" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('ruang') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="hari" class="mb-1 block text-sm font-medium text-slate-700">Hari <span class="text-rose-600">*</span></label>
                    <select id="hari" name="hari" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        <option value="">Pilih hari</option>
                        @foreach (\App\Models\Kelas::HARI as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('hari', $kelas->hari) === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('hari') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="jam_mulai" class="mb-1 block text-sm font-medium text-slate-700">Jam Mulai <span class="text-rose-600">*</span></label>
                    <input id="jam_mulai" name="jam_mulai" type="time" value="{{ old('jam_mulai', $kelas->jam_mulai ? substr($kelas->jam_mulai, 0, 5) : '') }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('jam_mulai') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="jam_selesai" class="mb-1 block text-sm font-medium text-slate-700">Jam Selesai <span class="text-rose-600">*</span></label>
                    <input id="jam_selesai" name="jam_selesai" type="time" value="{{ old('jam_selesai', $kelas->jam_selesai ? substr($kelas->jam_selesai, 0, 5) : '') }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('jam_selesai') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="kapasitas" class="mb-1 block text-sm font-medium text-slate-700">Kapasitas <span class="text-rose-600">*</span></label>
                    <input id="kapasitas" name="kapasitas" type="number" value="{{ old('kapasitas', $kelas->kapasitas) }}" min="1" max="200" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('kapasitas') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('kelas.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Batal</a>
            </div>
        </form>
    </div>
@endsection
