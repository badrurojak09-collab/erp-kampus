@extends('layouts.app')

@section('judul', $tahunAkademik->exists ? 'Ubah Tahun Akademik' : 'Tambah Tahun Akademik')

@section('konten')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-6 flex items-start justify-between gap-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">
                    {{ $tahunAkademik->exists ? 'Ubah Data Tahun Akademik' : 'Tambah Data Tahun Akademik' }}
                </h2>
                <p class="text-sm text-slate-500">Hanya satu tahun akademik yang dapat ditandai aktif.</p>
            </div>
            <a href="{{ route('tahun-akademik.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
        </div>

        <form method="POST"
              action="{{ $tahunAkademik->exists ? route('tahun-akademik.update', $tahunAkademik) : route('tahun-akademik.store') }}"
              class="space-y-4">
            @csrf
            @if ($tahunAkademik->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div>
                <label for="tahun" class="mb-1 block text-sm font-medium text-slate-700">Tahun Akademik <span class="text-rose-600">*</span></label>
                <input id="tahun" name="tahun" type="text" value="{{ old('tahun', $tahunAkademik->tahun) }}" placeholder="2026/2027" maxlength="9" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                <p class="mt-1 text-xs text-slate-500">Format: tahun awal/tahun akhir, contoh 2026/2027.</p>
                @error('tahun') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="semester" class="mb-1 block text-sm font-medium text-slate-700">Semester <span class="text-rose-600">*</span></label>
                <select id="semester" name="semester" required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    <option value="">Pilih semester</option>
                    @foreach (\App\Models\TahunAkademik::SEMESTER as $semester)
                        <option value="{{ $semester }}" @selected(old('semester', $tahunAkademik->semester) === $semester)>
                            {{ \App\Models\TahunAkademik::LABEL_SEMESTER[$semester] }}
                        </option>
                    @endforeach
                </select>
                @error('semester') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="tanggal_mulai" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Mulai Semester</label>
                    <input id="tanggal_mulai" name="tanggal_mulai" type="date" value="{{ old('tanggal_mulai', $tahunAkademik->tanggal_mulai?->format('Y-m-d')) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    <p class="mt-1 text-xs text-slate-500">Dipakai untuk kalender pertemuan dan rekap bulanan.</p>
                    @error('tanggal_mulai') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="tanggal_selesai" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Selesai Semester</label>
                    <input id="tanggal_selesai" name="tanggal_selesai" type="date" value="{{ old('tanggal_selesai', $tahunAkademik->tanggal_selesai?->format('Y-m-d')) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('tanggal_selesai') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="jumlah_pertemuan" class="mb-1 block text-sm font-medium text-slate-700">Jumlah Pertemuan per Semester</label>
                    <input id="jumlah_pertemuan" name="jumlah_pertemuan" type="number" min="1" max="60" value="{{ old('jumlah_pertemuan', $tahunAkademik->jumlah_pertemuan) }}" placeholder="Ikuti pengaturan sistem"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    <p class="mt-1 text-xs text-slate-500">Kosongkan untuk memakai default Pengaturan Sistem.</p>
                    @error('jumlah_pertemuan') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <h3 class="text-sm font-semibold text-slate-900">Kalender Proses Akademik</h3>
                <p class="mb-3 text-xs text-slate-500">Kosongkan tanggal bila proses belum diatur (dianggap terbuka). Setelah tanggal pengesahan nilai lewat, nilai terkunci otomatis.</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="krs_mulai_at" class="mb-1 block text-sm font-medium text-slate-700">Masa KRS Dibuka</label>
                        <input id="krs_mulai_at" name="krs_mulai_at" type="datetime-local"
                               value="{{ old('krs_mulai_at', $tahunAkademik->krs_mulai_at?->format('Y-m-d\TH:i')) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @error('krs_mulai_at') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="krs_selesai_at" class="mb-1 block text-sm font-medium text-slate-700">Masa KRS Ditutup</label>
                        <input id="krs_selesai_at" name="krs_selesai_at" type="datetime-local"
                               value="{{ old('krs_selesai_at', $tahunAkademik->krs_selesai_at?->format('Y-m-d\TH:i')) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @error('krs_selesai_at') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="nilai_mulai_at" class="mb-1 block text-sm font-medium text-slate-700">Masa Input Nilai Dibuka</label>
                        <input id="nilai_mulai_at" name="nilai_mulai_at" type="datetime-local"
                               value="{{ old('nilai_mulai_at', $tahunAkademik->nilai_mulai_at?->format('Y-m-d\TH:i')) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @error('nilai_mulai_at') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="nilai_selesai_at" class="mb-1 block text-sm font-medium text-slate-700">Masa Input Nilai Ditutup</label>
                        <input id="nilai_selesai_at" name="nilai_selesai_at" type="datetime-local"
                               value="{{ old('nilai_selesai_at', $tahunAkademik->nilai_selesai_at?->format('Y-m-d\TH:i')) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @error('nilai_selesai_at') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="nilai_sah_at" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Pengesahan Nilai (Kunci Otomatis)</label>
                        <input id="nilai_sah_at" name="nilai_sah_at" type="date"
                               value="{{ old('nilai_sah_at', $tahunAkademik->nilai_sah_at?->format('Y-m-d')) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @error('nilai_sah_at') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                @if (! empty($prosesAkademik))
                    <div class="mt-4 space-y-1 border-t border-slate-200 pt-3 text-xs text-slate-600">
                        <p class="font-semibold text-slate-700">Proses terjadwal saat ini:</p>
                        @foreach ($prosesAkademik as $proses)
                            <p>
                                <span class="font-medium">{{ $proses['nama'] }}:</span>
                                {{ $proses['mulai']?->locale('id')->translatedFormat('d F Y H:i') ?? 'awal' }}
                                @if ($proses['selesai'])
                                    s.d. {{ $proses['selesai']->locale('id')->translatedFormat('d F Y H:i') }}
                                @endif
                                &mdash; {{ $proses['keterangan'] }}
                            </p>
                        @endforeach
                    </div>
                @endif
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="is_aktif" value="1" @checked(old('is_aktif', $tahunAkademik->is_aktif))
                       class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                Jadikan tahun akademik aktif
            </label>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('tahun-akademik.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Batal</a>
            </div>
        </form>
    </div>
@endsection
