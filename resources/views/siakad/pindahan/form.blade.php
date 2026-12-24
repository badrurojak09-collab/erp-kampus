@extends('layouts.app')

@section('judul', $pindahan->exists ? 'Edit Pengajuan Mahasiswa Pindahan' : 'Tambah Pengajuan Mahasiswa Pindahan')

@section('konten')
    @php
        $baru = ! $pindahan->exists;
        $inputClass = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200';
    @endphp

    <div class="max-w-4xl rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="mb-6 flex items-start justify-between gap-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Formulir Mahasiswa Pindahan</h2>
                <p class="text-sm text-slate-500">Lengkapi data calon, perguruan tinggi asal, program studi tujuan, dan berkas pendukung. Simpan sebagai draft terlebih dahulu, lalu ajukan untuk verifikasi.</p>
            </div>
            <a href="{{ route('pindahan.index') }}" class="shrink-0 text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
        </div>

        <form method="POST" action="{{ $baru ? route('pindahan.store') : route('pindahan.update', $pindahan) }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @unless ($baru)
                @method('PUT')
            @endunless

            @include('master.partials.kesalahan-validasi')

            @if ($pindahan->status === 'ditolak')
                <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <p class="font-semibold">Pengajuan sebelumnya ditolak</p>
                    <p class="mt-1">Alasan penolakan: {{ $pindahan->alasan_penolakan ?: '-' }}</p>
                    <p class="mt-1 text-xs text-rose-700">Perbaiki data atau berkas, simpan perubahan, lalu ajukan ulang dari halaman detail.</p>
                </div>
            @endif

            <div>
                <h3 class="mb-3 border-b border-slate-200 pb-2 text-sm font-semibold uppercase tracking-wide text-slate-700">Data Calon Mahasiswa</h3>
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label for="nama" class="mb-1 block text-sm font-medium text-slate-700">Nama Lengkap <span class="text-rose-600">*</span></label>
                        <input id="nama" name="nama" type="text" required maxlength="150" value="{{ old('nama', $pindahan->nama) }}" class="{{ $inputClass }}">
                        @error('nama') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="email" class="mb-1 block text-sm font-medium text-slate-700">Email <span class="text-rose-600">*</span></label>
                        <input id="email" name="email" type="email" required maxlength="100" value="{{ old('email', $pindahan->email) }}" class="{{ $inputClass }}">
                        @error('email') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="nik" class="mb-1 block text-sm font-medium text-slate-700">NIK <span class="text-rose-600">*</span></label>
                        <input id="nik" name="nik" type="text" required maxlength="30" value="{{ old('nik', $pindahan->nik) }}" class="{{ $inputClass }}">
                        @error('nik') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="nisn" class="mb-1 block text-sm font-medium text-slate-700">NISN <span class="text-rose-600">*</span></label>
                        <input id="nisn" name="nisn" type="text" required maxlength="30" value="{{ old('nisn', $pindahan->nisn) }}" class="{{ $inputClass }}">
                        @error('nisn') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="jenis_kelamin" class="mb-1 block text-sm font-medium text-slate-700">Jenis Kelamin <span class="text-rose-600">*</span></label>
                        <select id="jenis_kelamin" name="jenis_kelamin" required class="{{ $inputClass }}">
                            <option value="">Pilih jenis kelamin</option>
                            @foreach (\App\Models\MahasiswaPindahan::JENIS_KELAMIN as $nilai => $label)
                                <option value="{{ $nilai }}" @selected(old('jenis_kelamin', $pindahan->jenis_kelamin) === $nilai)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('jenis_kelamin') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="tanggal_lahir" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Lahir <span class="text-rose-600">*</span></label>
                        <input id="tanggal_lahir" name="tanggal_lahir" type="date" required value="{{ old('tanggal_lahir', $pindahan->tanggal_lahir?->format('Y-m-d')) }}" class="{{ $inputClass }}">
                        <p class="mt-1 text-xs text-slate-500">Dipakai sebagai sandi awal akun mahasiswa (DDMMYYYY).</p>
                        @error('tanggal_lahir') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="no_hp" class="mb-1 block text-sm font-medium text-slate-700">Nomor HP <span class="text-rose-600">*</span></label>
                        <input id="no_hp" name="no_hp" type="text" required maxlength="30" value="{{ old('no_hp', $pindahan->no_hp) }}" class="{{ $inputClass }}">
                        @error('no_hp') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="md:col-span-2">
                        <label for="alamat" class="mb-1 block text-sm font-medium text-slate-700">Alamat <span class="text-rose-600">*</span></label>
                        <textarea id="alamat" name="alamat" rows="2" required maxlength="500" class="{{ $inputClass }}">{{ old('alamat', $pindahan->alamat) }}</textarea>
                        @error('alamat') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div>
                <h3 class="mb-3 border-b border-slate-200 pb-2 text-sm font-semibold uppercase tracking-wide text-slate-700">Asal Perguruan Tinggi</h3>
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label for="perguruan_tinggi_asal" class="mb-1 block text-sm font-medium text-slate-700">Perguruan Tinggi Asal <span class="text-rose-600">*</span></label>
                        <input id="perguruan_tinggi_asal" name="perguruan_tinggi_asal" type="text" required maxlength="150" value="{{ old('perguruan_tinggi_asal', $pindahan->perguruan_tinggi_asal) }}" class="{{ $inputClass }}">
                        @error('perguruan_tinggi_asal') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="prodi_asal" class="mb-1 block text-sm font-medium text-slate-700">Program Studi Asal <span class="text-rose-600">*</span></label>
                        <input id="prodi_asal" name="prodi_asal" type="text" required maxlength="150" value="{{ old('prodi_asal', $pindahan->prodi_asal) }}" class="{{ $inputClass }}">
                        @error('prodi_asal') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="jenjang_asal" class="mb-1 block text-sm font-medium text-slate-700">Jenjang Asal <span class="text-rose-600">*</span></label>
                        <select id="jenjang_asal" name="jenjang_asal" required class="{{ $inputClass }}">
                            @foreach (['D3', 'D4', 'S1', 'S2', 'S3'] as $jenjang)
                                <option value="{{ $jenjang }}" @selected(old('jenjang_asal', $pindahan->jenjang_asal ?? 'S1') === $jenjang)>{{ $jenjang }}</option>
                            @endforeach
                        </select>
                        @error('jenjang_asal') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="nim_asal" class="mb-1 block text-sm font-medium text-slate-700">NIM Asal <span class="text-rose-600">*</span></label>
                        <input id="nim_asal" name="nim_asal" type="text" required maxlength="50" value="{{ old('nim_asal', $pindahan->nim_asal) }}" class="{{ $inputClass }}">
                        @error('nim_asal') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="semester_asal" class="mb-1 block text-sm font-medium text-slate-700">Semester Asal <span class="text-rose-600">*</span></label>
                        <input id="semester_asal" name="semester_asal" type="number" min="1" max="14" required value="{{ old('semester_asal', $pindahan->semester_asal) }}" class="{{ $inputClass }}">
                        @error('semester_asal') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="ipk_asal" class="mb-1 block text-sm font-medium text-slate-700">IPK Asal <span class="text-rose-600">*</span></label>
                        <input id="ipk_asal" name="ipk_asal" type="number" min="0" max="4" step="0.01" required value="{{ old('ipk_asal', $pindahan->ipk_asal) }}" class="{{ $inputClass }}">
                        @error('ipk_asal') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="md:col-span-2">
                        <label for="akreditasi_prodi_asal" class="mb-1 block text-sm font-medium text-slate-700">Akreditasi Program Studi Asal (opsional)</label>
                        <input id="akreditasi_prodi_asal" name="akreditasi_prodi_asal" type="text" maxlength="50" placeholder="Contoh: Baik Sekali" value="{{ old('akreditasi_prodi_asal', $pindahan->akreditasi_prodi_asal) }}" class="{{ $inputClass }}">
                        @error('akreditasi_prodi_asal') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div>
                <h3 class="mb-3 border-b border-slate-200 pb-2 text-sm font-semibold uppercase tracking-wide text-slate-700">Tujuan Pindah</h3>
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label for="prodi_id" class="mb-1 block text-sm font-medium text-slate-700">Program Studi Tujuan <span class="text-rose-600">*</span></label>
                        @if ($hanyaProdiSendiri)
                            @php $prodiSendiri = $daftarProdi->first(); @endphp
                            <input type="hidden" name="prodi_id" value="{{ $prodiSendiriId }}">
                            <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">
                                {{ $prodiSendiri?->nama ?? 'Program studi Anda' }}
                            </div>
                        @else
                            <select id="prodi_id" name="prodi_id" required class="{{ $inputClass }}">
                                <option value="">Pilih program studi</option>
                                @foreach ($daftarProdi as $prodi)
                                    <option value="{{ $prodi->id }}" @selected((int) old('prodi_id', $pindahan->prodi_id) === $prodi->id)>
                                        {{ $prodi->nama }} ({{ $prodi->jenjang }})
                                    </option>
                                @endforeach
                            </select>
                        @endif
                        @error('prodi_id') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="angkatan" class="mb-1 block text-sm font-medium text-slate-700">Angkatan <span class="text-rose-600">*</span></label>
                        <input id="angkatan" name="angkatan" type="number" min="2000" max="2100" required value="{{ old('angkatan', $pindahan->angkatan ?? now()->year) }}" class="{{ $inputClass }}">
                        @error('angkatan') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="tahun_akademik_id" class="mb-1 block text-sm font-medium text-slate-700">Tahun Akademik Masuk <span class="text-rose-600">*</span></label>
                        <select id="tahun_akademik_id" name="tahun_akademik_id" required class="{{ $inputClass }}">
                            <option value="">Pilih tahun akademik</option>
                            @foreach ($daftarTahunAkademik as $tahun)
                                <option value="{{ $tahun->id }}" @selected((int) old('tahun_akademik_id', $pindahan->tahun_akademik_id ?? $tahunAktifId) === $tahun->id)>
                                    {{ $tahun->label }}
                                </option>
                            @endforeach
                        </select>
                        @error('tahun_akademik_id') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="md:col-span-2">
                        <label for="alasan_pindah" class="mb-1 block text-sm font-medium text-slate-700">Alasan Pindah <span class="text-rose-600">*</span></label>
                        <textarea id="alasan_pindah" name="alasan_pindah" rows="3" required maxlength="1000" class="{{ $inputClass }}">{{ old('alasan_pindah', $pindahan->alasan_pindah) }}</textarea>
                        @error('alasan_pindah') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div>
                <h3 class="mb-3 border-b border-slate-200 pb-2 text-sm font-semibold uppercase tracking-wide text-slate-700">Berkas Pendukung</h3>
                <p class="mb-3 text-xs text-slate-500">Format PDF, JPG, atau PNG. Ukuran maksimal 4 MB per berkas.</p>
                <div class="grid gap-4 md:grid-cols-3">
                    <div>
                        <label for="transkrip" class="mb-1 block text-sm font-medium text-slate-700">Transkrip Nilai @unless ($baru) <span class="text-xs font-normal text-slate-500">(kosongkan jika tetap)</span> @endunless @if ($baru)<span class="text-rose-600">*</span>@endif</label>
                        <input id="transkrip" name="transkrip" type="file" accept=".pdf,.jpg,.jpeg,.png" @required($baru) class="{{ $inputClass }}">
                        @if ($pindahan->transkrip)
                            <p class="mt-1 text-xs text-slate-500">Berkas saat ini: {{ basename($pindahan->transkrip) }}</p>
                        @endif
                        @error('transkrip') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="surat_pindah" class="mb-1 block text-sm font-medium text-slate-700">Surat Pindah @unless ($baru) <span class="text-xs font-normal text-slate-500">(kosongkan jika tetap)</span> @endunless @if ($baru)<span class="text-rose-600">*</span>@endif</label>
                        <input id="surat_pindah" name="surat_pindah" type="file" accept=".pdf,.jpg,.jpeg,.png" @required($baru) class="{{ $inputClass }}">
                        @if ($pindahan->surat_pindah)
                            <p class="mt-1 text-xs text-slate-500">Berkas saat ini: {{ basename($pindahan->surat_pindah) }}</p>
                        @endif
                        @error('surat_pindah') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="akreditasi" class="mb-1 block text-sm font-medium text-slate-700">Akreditasi Prodi Asal (opsional)</label>
                        <input id="akreditasi" name="akreditasi" type="file" accept=".pdf,.jpg,.jpeg,.png" class="{{ $inputClass }}">
                        @if ($pindahan->akreditasi)
                            <p class="mt-1 text-xs text-slate-500">Berkas saat ini: {{ basename($pindahan->akreditasi) }}</p>
                        @endif
                        @error('akreditasi') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 border-t border-slate-200 pt-4">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                    {{ $baru ? 'Simpan sebagai Draft' : 'Simpan Perubahan' }}
                </button>
                <a href="{{ $pindahan->exists ? route('pindahan.show', $pindahan) : route('pindahan.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Batal</a>
            </div>
        </form>
    </div>
@endsection
