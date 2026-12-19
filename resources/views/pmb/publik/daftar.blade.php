@extends('layouts.publik')

@section('judul', 'Pendaftaran Mahasiswa Baru')

@section('konten')
    @if (session('nomor_pendaftaran'))
        <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-6 shadow-sm">
            <p class="text-sm font-medium text-emerald-800">Pendaftaran berhasil dikirim.</p>
            <p class="mt-1 text-xs text-emerald-700">Simpan nomor pendaftaran berikut untuk mengecek status seleksi:</p>
            <p class="mt-3 rounded-lg bg-white px-4 py-3 text-center font-mono text-xl font-bold tracking-wider text-emerald-900">
                {{ session('nomor_pendaftaran') }}
            </p>
            <a href="{{ route('pmb.publik.status', ['nomor_pendaftaran' => session('nomor_pendaftaran')]) }}"
               class="mt-4 inline-block rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                Cek Status Pendaftaran
            </a>
        </div>
    @endif

    <div class="mb-6">
        <h1 class="text-xl font-semibold text-slate-900">Formulir Pendaftaran Mahasiswa Baru</h1>
        <p class="mt-1 text-sm text-slate-500">Isi data calon mahasiswa dengan benar. Kolom bertanda * wajib diisi.</p>
    </div>

    @if ($gelombang->isEmpty())
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-sm text-amber-800">
            Belum ada gelombang pendaftaran yang dibuka. Silakan kembali lagi nanti.
        </div>
    @else
        <form method="POST" action="{{ route('pmb.publik.store') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf

            @include('master.partials.kesalahan-validasi')

            @if ($errors->has('pendaftaran'))
                <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    {{ $errors->first('pendaftaran') }}
                </div>
            @endif

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="mb-4 text-base font-semibold text-slate-900">Gelombang, Jalur, dan Program Studi</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="gelombang_id" class="mb-1 block text-sm font-medium text-slate-700">Gelombang Pendaftaran *</label>
                        <select id="gelombang_id" name="gelombang_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">- Pilih gelombang -</option>
                            @foreach ($gelombang as $g)
                                <option value="{{ $g->id }}" @selected((string) old('gelombang_id') === (string) $g->id)>
                                    {{ $g->nama }} (tutup {{ $g->tanggal_tutup->format('d/m/Y') }}, sisa kuota {{ $g->sisa_kuota }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="jalur_id" class="mb-1 block text-sm font-medium text-slate-700">Jalur Masuk *</label>
                        <select id="jalur_id" name="jalur_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">- Pilih jalur -</option>
                            @foreach ($jalur as $j)
                                <option value="{{ $j->id }}" @selected((string) old('jalur_id') === (string) $j->id)>
                                    {{ $j->nama }} (biaya Rp {{ number_format((float) $j->biaya_pendaftaran, 0, ',', '.') }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="prodi_pilihan_1_id" class="mb-1 block text-sm font-medium text-slate-700">Pilihan Program Studi 1 *</label>
                        <select id="prodi_pilihan_1_id" name="prodi_pilihan_1_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">- Pilih program studi -</option>
                            @foreach ($prodi as $p)
                                <option value="{{ $p->id }}" @selected((string) old('prodi_pilihan_1_id') === (string) $p->id)>{{ $p->nama_lengkap }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="prodi_pilihan_2_id" class="mb-1 block text-sm font-medium text-slate-700">Pilihan Program Studi 2 (opsional)</label>
                        <select id="prodi_pilihan_2_id" name="prodi_pilihan_2_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">- Tidak ada -</option>
                            @foreach ($prodi as $p)
                                <option value="{{ $p->id }}" @selected((string) old('prodi_pilihan_2_id') === (string) $p->id)>{{ $p->nama_lengkap }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="mb-4 text-base font-semibold text-slate-900">Data Diri Calon Mahasiswa</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="nama" class="mb-1 block text-sm font-medium text-slate-700">Nama Lengkap *</label>
                        <input id="nama" name="nama" type="text" maxlength="100" required value="{{ old('nama') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="nik" class="mb-1 block text-sm font-medium text-slate-700">NIK (16 digit) *</label>
                        <input id="nik" name="nik" type="text" inputmode="numeric" maxlength="16" required value="{{ old('nik') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="nisn" class="mb-1 block text-sm font-medium text-slate-700">NISN (10 digit, opsional)</label>
                        <input id="nisn" name="nisn" type="text" inputmode="numeric" maxlength="10" value="{{ old('nisn') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="jenis_kelamin" class="mb-1 block text-sm font-medium text-slate-700">Jenis Kelamin *</label>
                        <select id="jenis_kelamin" name="jenis_kelamin" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">- Pilih -</option>
                            @foreach (\App\Models\PendaftaranPmb::JENIS_KELAMIN as $nilai => $label)
                                <option value="{{ $nilai }}" @selected(old('jenis_kelamin') === $nilai)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="tanggal_lahir" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Lahir *</label>
                        <input id="tanggal_lahir" name="tanggal_lahir" type="date" required value="{{ old('tanggal_lahir') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <p class="mt-1 text-xs text-slate-500">Ingat tanggal ini untuk cek status pendaftaran.</p>
                    </div>
                    <div>
                        <label for="email" class="mb-1 block text-sm font-medium text-slate-700">Email *</label>
                        <input id="email" name="email" type="email" maxlength="100" required value="{{ old('email') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="telepon" class="mb-1 block text-sm font-medium text-slate-700">Nomor Telepon *</label>
                        <input id="telepon" name="telepon" type="text" maxlength="20" required value="{{ old('telepon') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="asal_sekolah" class="mb-1 block text-sm font-medium text-slate-700">Asal Sekolah *</label>
                        <input id="asal_sekolah" name="asal_sekolah" type="text" maxlength="150" required value="{{ old('asal_sekolah') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="jurusan_sekolah" class="mb-1 block text-sm font-medium text-slate-700">Jurusan Sekolah (opsional)</label>
                        <input id="jurusan_sekolah" name="jurusan_sekolah" type="text" maxlength="100" value="{{ old('jurusan_sekolah') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="kota" class="mb-1 block text-sm font-medium text-slate-700">Kota (opsional)</label>
                        <input id="kota" name="kota" type="text" maxlength="100" value="{{ old('kota') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="alamat" class="mb-1 block text-sm font-medium text-slate-700">Alamat *</label>
                        <textarea id="alamat" name="alamat" rows="3" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('alamat') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="mb-4 text-base font-semibold text-slate-900">Data Orang Tua</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="nama_orang_tua" class="mb-1 block text-sm font-medium text-slate-700">Nama Orang Tua *</label>
                        <input id="nama_orang_tua" name="nama_orang_tua" type="text" maxlength="100" required value="{{ old('nama_orang_tua') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="kontak_orang_tua" class="mb-1 block text-sm font-medium text-slate-700">Kontak Orang Tua *</label>
                        <input id="kontak_orang_tua" name="kontak_orang_tua" type="text" maxlength="30" required value="{{ old('kontak_orang_tua') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="mb-1 text-base font-semibold text-slate-900">Lampiran (opsional)</h2>
                <p class="mb-4 text-xs text-slate-500">
                    Format PDF, JPG, atau PNG. Ukuran maksimal {{ (int) ceil(((int) config('pmb.batas_berkas_kb', 2048)) / 1024) }} MB per berkas.
                </p>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="berkas_ijazah" class="mb-1 block text-sm font-medium text-slate-700">Ijazah / SKL</label>
                        <input id="berkas_ijazah" name="berkas_ijazah" type="file" accept=".pdf,.jpg,.jpeg,.png" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="berkas_rapor" class="mb-1 block text-sm font-medium text-slate-700">Rapor</label>
                        <input id="berkas_rapor" name="berkas_rapor" type="file" accept=".pdf,.jpg,.jpeg,.png" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="berkas_foto" class="mb-1 block text-sm font-medium text-slate-700">Foto</label>
                        <input id="berkas_foto" name="berkas_foto" type="file" accept=".jpg,.jpeg,.png" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3">
                <a href="{{ route('pmb.publik.status') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                    Cek Status
                </a>
                <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                    Kirim Pendaftaran
                </button>
            </div>
        </form>
    @endif
@endsection
