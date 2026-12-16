@extends('layouts.app')

@section('judul', 'Detail Pendaftar '.$pendaftaran->nomor_pendaftaran)

@section('konten')
    @php
        $warna = match ($pendaftaran->status) {
            'lulus', 'daftar_ulang' => 'bg-emerald-100 text-emerald-800',
            'cadangan' => 'bg-amber-100 text-amber-800',
            'tidak_lulus', 'gugur' => 'bg-rose-100 text-rose-800',
            'terverifikasi' => 'bg-sky-100 text-sky-800',
            default => 'bg-slate-100 text-slate-700',
        };
    @endphp

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('pmb.pendaftaran.index') }}" class="text-sm font-medium text-indigo-600 hover:underline">&larr; Kembali ke daftar pendaftar</a>
        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $warna }}">{{ $pendaftaran->label_status }}</span>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="mb-4 text-base font-semibold text-slate-900">Data Calon Mahasiswa</h2>
                <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-500">Nomor Pendaftaran</dt><dd class="font-mono font-semibold text-slate-800">{{ $pendaftaran->nomor_pendaftaran }}</dd></div>
                    <div><dt class="text-slate-500">Nama Lengkap</dt><dd class="font-medium text-slate-800">{{ $pendaftaran->nama }}</dd></div>
                    <div><dt class="text-slate-500">NIK</dt><dd class="text-slate-800">{{ $pendaftaran->nik }}</dd></div>
                    <div><dt class="text-slate-500">NISN</dt><dd class="text-slate-800">{{ $pendaftaran->nisn ?? '-' }}</dd></div>
                    <div><dt class="text-slate-500">Jenis Kelamin</dt><dd class="text-slate-800">{{ $pendaftaran->label_jenis_kelamin }}</dd></div>
                    <div><dt class="text-slate-500">Tanggal Lahir</dt><dd class="text-slate-800">{{ $pendaftaran->tanggal_lahir?->format('d/m/Y') }}</dd></div>
                    <div><dt class="text-slate-500">Asal Sekolah</dt><dd class="text-slate-800">{{ $pendaftaran->asal_sekolah }}</dd></div>
                    <div><dt class="text-slate-500">Jurusan Sekolah</dt><dd class="text-slate-800">{{ $pendaftaran->jurusan_sekolah ?? '-' }}</dd></div>
                    <div><dt class="text-slate-500">Kota</dt><dd class="text-slate-800">{{ $pendaftaran->kota ?? '-' }}</dd></div>
                    <div><dt class="text-slate-500">Email</dt><dd class="text-slate-800">{{ $pendaftaran->email }}</dd></div>
                    <div><dt class="text-slate-500">Telepon</dt><dd class="text-slate-800">{{ $pendaftaran->telepon }}</dd></div>
                    <div><dt class="text-slate-500">Orang Tua</dt><dd class="text-slate-800">{{ $pendaftaran->nama_orang_tua }} ({{ $pendaftaran->kontak_orang_tua }})</dd></div>
                    <div class="sm:col-span-2"><dt class="text-slate-500">Alamat</dt><dd class="text-slate-800">{{ $pendaftaran->alamat }}</dd></div>
                </dl>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="mb-4 text-base font-semibold text-slate-900">Pilihan dan Berkas</h2>
                <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-500">Gelombang</dt><dd class="font-medium text-slate-800">{{ $pendaftaran->gelombang?->nama }}</dd></div>
                    <div><dt class="text-slate-500">Jalur Masuk</dt><dd class="font-medium text-slate-800">{{ $pendaftaran->jalur?->nama }}</dd></div>
                    <div><dt class="text-slate-500">Pilihan 1</dt><dd class="font-medium text-slate-800">{{ $pendaftaran->prodiPilihan1?->nama_lengkap }}</dd></div>
                    <div><dt class="text-slate-500">Pilihan 2</dt><dd class="text-slate-800">{{ $pendaftaran->prodiPilihan2?->nama_lengkap ?? '-' }}</dd></div>
                </dl>

                <div class="mt-4 border-t border-slate-100 pt-4">
                    <p class="mb-2 text-sm font-medium text-slate-700">Lampiran</p>
                    <ul class="space-y-1 text-sm">
                        @foreach ($pendaftaran->berkas as $label => $path)
                            <li>
                                <span class="text-slate-500">{{ $label }}:</span>
                                @if ($path)
                                    <a href="{{ asset('uploads/'.$path) }}" target="_blank" class="font-medium text-indigo-600 hover:underline">Lihat berkas</a>
                                @else
                                    <span class="text-slate-400">Tidak dilampirkan</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 text-base font-semibold text-slate-900">Verifikasi dan Skor</h2>

                @if ($pendaftaran->status === 'baru')
                    <form method="POST" action="{{ route('pmb.pendaftaran.verifikasi', $pendaftaran) }}" class="mb-4">
                        @csrf
                        <p class="mb-2 text-xs text-slate-500">Verifikasi berkas pendaftar agar bisa masuk tahap skor.</p>
                        <button type="submit" class="w-full rounded-lg bg-sky-600 px-3 py-2 text-sm font-semibold text-white hover:bg-sky-700">Verifikasi Pendaftaran</button>
                    </form>
                @endif

                @if (in_array($pendaftaran->status, ['baru', 'terverifikasi'], true))
                    <form method="POST" action="{{ route('pmb.pendaftaran.skor', $pendaftaran) }}" class="space-y-3">
                        @csrf
                        <div>
                            <label for="skor_rapor" class="mb-1 block text-xs font-medium text-slate-700">Skor Rapor (0-100)</label>
                            <input id="skor_rapor" name="skor_rapor" type="number" min="0" max="100" step="0.01" value="{{ old('skor_rapor', $pendaftaran->skor_rapor) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label for="skor_tes" class="mb-1 block text-xs font-medium text-slate-700">Skor Tes (0-100)</label>
                            <input id="skor_tes" name="skor_tes" type="number" min="0" max="100" step="0.01" value="{{ old('skor_tes', $pendaftaran->skor_tes) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <button type="submit" class="w-full rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Skor</button>
                    </form>
                @endif

                <dl class="mt-4 space-y-2 border-t border-slate-100 pt-3 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Skor Rapor</dt><dd class="font-medium text-slate-800">{{ $pendaftaran->skor_rapor !== null ? number_format((float) $pendaftaran->skor_rapor, 2, ',', '.') : '-' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Skor Tes</dt><dd class="font-medium text-slate-800">{{ $pendaftaran->skor_tes !== null ? number_format((float) $pendaftaran->skor_tes, 2, ',', '.') : '-' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Skor Akhir</dt><dd class="font-semibold text-slate-900">{{ $pendaftaran->skor_akhir !== null ? number_format((float) $pendaftaran->skor_akhir, 2, ',', '.') : '-' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Peringkat (prodi 1)</dt><dd class="font-medium text-slate-800">{{ $pendaftaran->peringkat ?? '-' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Bobot</dt><dd class="text-xs text-slate-600">{{ (float) $pengaturan->bobot_rapor }}% rapor : {{ (float) $pengaturan->bobot_tes }}% tes</dd></div>
                </dl>
            </div>

            @if (in_array($pendaftaran->status, ['terverifikasi', 'lulus', 'cadangan', 'tidak_lulus'], true))
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="mb-3 text-base font-semibold text-slate-900">Ubah Status Seleksi</h2>
                    <form method="POST" action="{{ route('pmb.pendaftaran.status', $pendaftaran) }}" class="space-y-3">
                        @csrf
                        <select name="status" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            @foreach (['lulus' => 'Lulus', 'cadangan' => 'Cadangan', 'tidak_lulus' => 'Tidak Lulus'] as $nilai => $label)
                                <option value="{{ $nilai }}" @selected($pendaftaran->status === $nilai)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <textarea name="catatan" rows="2" placeholder="Catatan (opsional)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $pendaftaran->catatan }}</textarea>
                        <button type="submit" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100">Simpan Status</button>
                    </form>
                </div>
            @endif

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 text-base font-semibold text-slate-900">Daftar Ulang</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Periode</dt><dd class="text-right text-xs font-medium text-slate-700">{{ $pengaturan->label_periode_daftar_ulang }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Biaya</dt><dd class="font-medium text-slate-800">Rp {{ number_format((float) $pengaturan->biaya_daftar_ulang, 0, ',', '.') }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Konfirmasi Calon</dt><dd class="font-medium text-slate-800">{{ $pendaftaran->tanggal_daftar_ulang?->format('d/m/Y') ?? 'Belum' }}</dd></div>
                    @if ($pendaftaran->kode_daftar_ulang)
                        <div class="flex justify-between"><dt class="text-slate-500">Kode Daftar Ulang</dt><dd class="font-mono font-semibold text-slate-800">{{ $pendaftaran->kode_daftar_ulang }}</dd></div>
                    @endif
                    <div class="flex justify-between"><dt class="text-slate-500">Pembayaran</dt><dd class="font-medium text-slate-800">{{ $pendaftaran->label_status_pembayaran }}</dd></div>
                    @if ($pendaftaran->nim)
                        <div class="flex justify-between"><dt class="text-slate-500">NIM</dt><dd class="font-mono font-semibold text-slate-800">{{ $pendaftaran->nim }}</dd></div>
                    @endif
                    @if ($pendaftaran->mahasiswa)
                        <div class="flex justify-between"><dt class="text-slate-500">Data Mahasiswa</dt><dd class="font-medium text-emerald-700">Terhubung</dd></div>
                    @endif
                </dl>

                @if ($pendaftaran->status === 'lulus')
                    <form method="POST" action="{{ route('pmb.pendaftaran.daftar-ulang', $pendaftaran) }}" class="mt-4"
                          onsubmit="return confirm('Verifikasi pembayaran daftar ulang dan buat NIM serta akun mahasiswa?')">
                        @csrf
                        <button type="submit" class="w-full rounded-lg bg-emerald-600 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                            Verifikasi Pembayaran &amp; Proses Daftar Ulang
                        </button>
                    </form>
                    <p class="mt-2 text-xs text-slate-500">Hanya bisa dilakukan dalam periode daftar ulang.</p>
                @endif
            </div>
        </div>
    </div>
@endsection
