@extends('layouts.app')

@section('judul', 'Detail Pengajuan Mahasiswa Pindahan')

@section('konten')
    @php
        $statusBadge = match ($pindahan->status) {
            'draft' => 'bg-slate-100 text-slate-700',
            'menunggu' => 'bg-amber-100 text-amber-800',
            'diverifikasi' => 'bg-sky-100 text-sky-800',
            'disetujui' => 'bg-emerald-100 text-emerald-800',
            'ditolak' => 'bg-rose-100 text-rose-800',
            default => 'bg-slate-100 text-slate-700',
        };
    @endphp

    <div class="space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <a href="{{ route('pindahan.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali ke daftar</a>
                <div class="mt-1 flex flex-wrap items-center gap-2">
                    <h2 class="text-lg font-semibold text-slate-900">{{ $pindahan->nama }}</h2>
                    <span class="inline-block rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusBadge }}">{{ $pindahan->label_status }}</span>
                </div>
                <p class="text-sm text-slate-500">{{ $pindahan->perguruan_tinggi_asal }} &middot; NIM asal {{ $pindahan->nim_asal }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('pindahan.bukti-pdf', $pindahan) }}" target="_blank"
                   class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Cetak Bukti PDF</a>
                @if ($pindahan->status === 'disetujui')
                    <a href="{{ route('pindahan.sk-pdf', $pindahan) }}" target="_blank"
                       class="rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-100">Cetak SK Pindah PDF</a>
                @endif
                @can('update', $pindahan)
                    <a href="{{ route('pindahan.edit', $pindahan) }}"
                       class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Edit</a>
                @endcan
            </div>
        </div>

        @if ($pindahan->status === 'ditolak')
            <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <p class="font-semibold">Pengajuan ditolak</p>
                <p class="mt-1">Alasan: {{ $pindahan->alasan_penolakan ?: '-' }}</p>
                <p class="mt-1 text-xs text-rose-700">Pengajuan dapat diperbaiki melalui tombol Edit, lalu diajukan ulang.</p>
            </div>
        @endif

        <div class="grid gap-4 lg:grid-cols-3">
            <div class="space-y-4 lg:col-span-2">
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h3 class="text-sm font-semibold text-slate-900">Ringkasan Pengajuan</h3>
                    </div>
                    <div class="grid gap-x-6 gap-y-3 p-5 text-sm sm:grid-cols-2">
                        <div><p class="text-xs text-slate-500">Nama Lengkap</p><p class="font-medium text-slate-800">{{ $pindahan->nama }}</p></div>
                        <div><p class="text-xs text-slate-500">Email</p><p class="text-slate-700">{{ $pindahan->email }}</p></div>
                        <div><p class="text-xs text-slate-500">NIK</p><p class="text-slate-700">{{ $pindahan->nik }}</p></div>
                        <div><p class="text-xs text-slate-500">NISN</p><p class="text-slate-700">{{ $pindahan->nisn }}</p></div>
                        <div><p class="text-xs text-slate-500">Jenis Kelamin</p><p class="text-slate-700">{{ \App\Models\MahasiswaPindahan::JENIS_KELAMIN[$pindahan->jenis_kelamin] ?? $pindahan->jenis_kelamin }}</p></div>
                        <div><p class="text-xs text-slate-500">Tanggal Lahir</p><p class="text-slate-700">{{ $pindahan->tanggal_lahir?->format('d/m/Y') ?? '-' }}</p></div>
                        <div><p class="text-xs text-slate-500">Nomor HP</p><p class="text-slate-700">{{ $pindahan->no_hp }}</p></div>
                        <div class="sm:col-span-2"><p class="text-xs text-slate-500">Alamat</p><p class="text-slate-700">{{ $pindahan->alamat }}</p></div>
                        <div class="sm:col-span-2 border-t border-slate-100 pt-3"><p class="text-xs text-slate-500">Alasan Pindah</p><p class="text-slate-700">{{ $pindahan->alasan_pindah }}</p></div>
                    </div>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h3 class="mb-3 text-sm font-semibold text-slate-900">Asal Perguruan Tinggi</h3>
                        <dl class="space-y-2 text-sm">
                            <div><dt class="text-xs text-slate-500">Perguruan Tinggi</dt><dd class="text-slate-800">{{ $pindahan->perguruan_tinggi_asal }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Program Studi</dt><dd class="text-slate-800">{{ $pindahan->prodi_asal }} ({{ $pindahan->jenjang_asal }})</dd></div>
                            <div><dt class="text-xs text-slate-500">NIM Asal</dt><dd class="text-slate-800">{{ $pindahan->nim_asal }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Semester / IPK</dt><dd class="text-slate-800">Semester {{ $pindahan->semester_asal }} &middot; IPK {{ number_format((float) $pindahan->ipk_asal, 2, ',', '.') }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Akreditasi Prodi Asal</dt><dd class="text-slate-800">{{ $pindahan->akreditasi_prodi_asal ?: '-' }}</dd></div>
                        </dl>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h3 class="mb-3 text-sm font-semibold text-slate-900">Tujuan Pindah</h3>
                        <dl class="space-y-2 text-sm">
                            <div><dt class="text-xs text-slate-500">Program Studi Tujuan</dt><dd class="text-slate-800">{{ $pindahan->prodi?->nama ?? '-' }} ({{ $pindahan->prodi?->jenjang ?? '-' }})</dd></div>
                            <div><dt class="text-xs text-slate-500">Fakultas</dt><dd class="text-slate-800">{{ $pindahan->prodi?->fakultas?->nama ?? '-' }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Angkatan</dt><dd class="text-slate-800">{{ $pindahan->angkatan }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Tahun Akademik Masuk</dt><dd class="text-slate-800">{{ $pindahan->tahunAkademik?->label ?? '-' }}</dd></div>
                        </dl>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-sm font-semibold text-slate-900">Berkas Pendukung</h3>
                    <div class="flex flex-wrap gap-2">
                        @if ($pindahan->transkrip)
                            <a href="{{ route('pindahan.berkas', [$pindahan, 'transkrip']) }}"
                               class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Unduh Transkrip Nilai</a>
                        @else
                            <span class="text-xs text-slate-500">Transkrip nilai belum ada.</span>
                        @endif
                        @if ($pindahan->surat_pindah)
                            <a href="{{ route('pindahan.berkas', [$pindahan, 'surat_pindah']) }}"
                               class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Unduh Surat Pindah</a>
                        @else
                            <span class="text-xs text-slate-500">Surat pindah belum ada.</span>
                        @endif
                        @if ($pindahan->akreditasi)
                            <a href="{{ route('pindahan.berkas', [$pindahan, 'akreditasi']) }}"
                               class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Unduh Berkas Akreditasi</a>
                        @endif
                    </div>
                </div>

                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h3 class="text-sm font-semibold text-slate-900">Riwayat Proses</h3>
                    </div>
                    <div class="p-5">
                        @php
                            $tahapan = [];
                            $tahapan[] = [
                                'label' => 'Pengajuan dibuat',
                                'oleh' => $pindahan->pengaju?->name,
                                'waktu' => $pindahan->created_at,
                                'ket' => 'Status draft',
                            ];
                            if (in_array($pindahan->status, ['menunggu', 'diverifikasi', 'disetujui', 'ditolak'], true)) {
                                $tahapan[] = [
                                    'label' => 'Diajukan untuk verifikasi',
                                    'oleh' => $pindahan->pengaju?->name,
                                    'waktu' => null,
                                    'ket' => 'Menunggu verifikasi',
                                ];
                            }
                            if (in_array($pindahan->status, ['diverifikasi', 'disetujui'], true)) {
                                $tahapan[] = [
                                    'label' => 'Diverifikasi',
                                    'oleh' => $pindahan->verifikator?->name,
                                    'waktu' => null,
                                    'ket' => $pindahan->catatan_verifikasi ?: 'Terverifikasi',
                                ];
                            }
                            if ($pindahan->status === 'disetujui') {
                                $tahapan[] = [
                                    'label' => 'Disetujui',
                                    'oleh' => $pindahan->pemroses?->name,
                                    'waktu' => $pindahan->tanggal_sk,
                                    'ket' => 'NIM baru: '.($pindahan->mahasiswa?->nim ?? '-').' · Nomor SK: '.($pindahan->nomor_sk ?? '-'),
                                ];
                            }
                            if ($pindahan->status === 'ditolak') {
                                $tahapan[] = [
                                    'label' => 'Ditolak',
                                    'oleh' => $pindahan->pemroses?->name,
                                    'waktu' => null,
                                    'ket' => $pindahan->alasan_penolakan ?: '-',
                                ];
                            }
                        @endphp
                        <ol class="space-y-3">
                            @foreach ($tahapan as $langkah)
                                <li class="flex gap-3">
                                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-indigo-600"></span>
                                    <div class="text-sm">
                                        <p class="font-medium text-slate-800">{{ $langkah['label'] }}</p>
                                        <p class="text-slate-600">{{ $langkah['ket'] }}</p>
                                        <p class="text-xs text-slate-500">
                                            {{ $langkah['oleh'] ? 'Oleh '.$langkah['oleh'] : '' }}
                                            @if ($langkah['waktu'])
                                                {{ $langkah['oleh'] ? ' · ' : '' }}{{ $langkah['waktu'] instanceof \Illuminate\Support\Carbon ? $langkah['waktu']->format('d/m/Y H:i') : $langkah['waktu'] }}
                                            @endif
                                        </p>
                                    </div>
                                </li>
                            @endforeach
                        </ol>

                        @if ($riwayatProses->isNotEmpty())
                            <div class="mt-5 border-t border-slate-100 pt-4">
                                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Jejak Audit</p>
                                <ul class="space-y-1.5 text-xs text-slate-600">
                                    @foreach ($riwayatProses as $log)
                                        <li>
                                            <span class="font-medium text-slate-700">{{ $log->aksi }}</span>
                                            &middot; {{ $log->user?->name ?? 'Sistem' }}
                                            &middot; {{ $log->created_at?->format('d/m/Y H:i') }}
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="space-y-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-sm font-semibold text-slate-900">Data Proses</h3>
                    <dl class="space-y-2 text-sm">
                        <div><dt class="text-xs text-slate-500">Diajukan Oleh</dt><dd class="text-slate-800">{{ $pindahan->pengaju?->name ?? '-' }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Tanggal Pengajuan</dt><dd class="text-slate-800">{{ $pindahan->diajukan_at?->format('d/m/Y H:i') ?? $pindahan->created_at?->format('d/m/Y H:i') ?? '-' }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Diverifikasi Oleh</dt><dd class="text-slate-800">{{ $pindahan->verifikator?->name ?? '-' }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Catatan Verifikasi</dt><dd class="text-slate-800">{{ $pindahan->catatan_verifikasi ?: '-' }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Diproses Oleh</dt><dd class="text-slate-800">{{ $pindahan->pemroses?->name ?? '-' }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Nomor SK</dt><dd class="text-slate-800">{{ $pindahan->nomor_sk ?: '-' }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Tanggal SK</dt><dd class="text-slate-800">{{ $pindahan->tanggal_sk?->format('d/m/Y') ?? '-' }}</dd></div>
                        @if ($pindahan->status === 'ditolak')
                            <div><dt class="text-xs text-slate-500">Alasan Penolakan</dt><dd class="text-rose-700">{{ $pindahan->alasan_penolakan }}</dd></div>
                        @endif
                        @if ($pindahan->mahasiswa)
                            <div class="border-t border-slate-100 pt-3">
                                <dt class="text-xs text-slate-500">Mahasiswa Baru</dt>
                                <dd class="text-slate-800">
                                    {{ $pindahan->mahasiswa->nama }}<br>
                                    NIM {{ $pindahan->mahasiswa->nim }}<br>
                                    {{ $pindahan->mahasiswa->prodi?->nama }}
                                </dd>
                            </div>
                        @endif
                    </dl>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-semibold text-slate-900">Konversi Mata Kuliah</h3>
                    <p class="mt-1 text-sm text-slate-700">
                        <strong>{{ $pindahan->konversi->count() }} baris</strong>, <strong>{{ $pindahan->total_sks_diakui }} SKS diakui</strong>
                    </p>
                    <p class="mt-1 text-xs text-slate-500">Kelola pemetaan dan pengakuan mata kuliah dari kampus asal.</p>
                    <a href="{{ route('pindahan.konversi.index', $pindahan) }}"
                       class="mt-3 inline-block w-full rounded-lg border border-indigo-300 bg-indigo-50 px-3 py-2 text-center text-xs font-semibold text-indigo-800 hover:bg-indigo-100">Kelola Konversi</a>
                </div>

                @can('ajukan', $pindahan)
                    <form method="POST" action="{{ route('pindahan.ajukan', $pindahan) }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        @csrf
                        <h3 class="text-sm font-semibold text-slate-900">{{ $pindahan->status === 'ditolak' ? 'Ajukan Ulang Pengajuan' : 'Ajukan Pengajuan' }}</h3>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ $pindahan->status === 'ditolak'
                                ? 'Pengajuan akan dikirim ulang untuk verifikasi. Alasan penolakan dan catatan verifikasi lama akan dibersihkan.'
                                : 'Pengajuan akan dikirim untuk verifikasi. Pastikan seluruh data dan berkas sudah benar.' }}
                        </p>
                        <button type="submit" class="mt-3 w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">{{ $pindahan->status === 'ditolak' ? 'Ajukan Ulang' : 'Ajukan' }}</button>
                    </form>
                @endcan

                @can('verifikasi', $pindahan)
                    <form method="POST" action="{{ route('pindahan.verifikasi', $pindahan) }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        @csrf
                        <h3 class="text-sm font-semibold text-slate-900">Verifikasi Pengajuan</h3>
                        <label for="catatan_verifikasi" class="mt-2 mb-1 block text-xs font-medium text-slate-500">Catatan verifikasi (opsional)</label>
                        <textarea id="catatan_verifikasi" name="catatan_verifikasi" rows="3" maxlength="1000"
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('catatan_verifikasi') }}</textarea>
                        @error('catatan_verifikasi') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        <button type="submit" class="mt-3 w-full rounded-lg bg-sky-700 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800">Verifikasi</button>
                    </form>
                @endcan

                @can('setujui', $pindahan)
                    <form method="POST" action="{{ route('pindahan.setujui', $pindahan) }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        @csrf
                        <h3 class="text-sm font-semibold text-slate-900">Setujui Pengajuan</h3>
                        <p class="mt-1 text-xs text-slate-500">Persetujuan otomatis membuat NIM baru, akun mahasiswa, dan data mahasiswa aktif.</p>
                        <label for="nomor_sk" class="mt-3 mb-1 block text-xs font-medium text-slate-500">Nomor SK (opsional, otomatis jika kosong)</label>
                        <input id="nomor_sk" name="nomor_sk" type="text" maxlength="100" value="{{ old('nomor_sk') }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @error('nomor_sk') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        <label for="tanggal_sk" class="mt-3 mb-1 block text-xs font-medium text-slate-500">Tanggal SK (opsional)</label>
                        <input id="tanggal_sk" name="tanggal_sk" type="date" value="{{ old('tanggal_sk', now()->format('Y-m-d')) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @error('tanggal_sk') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        <button type="submit" class="mt-3 w-full rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Setujui</button>
                    </form>
                @endcan

                @can('tolak', $pindahan)
                    <form method="POST" action="{{ route('pindahan.tolak', $pindahan) }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        @csrf
                        <h3 class="text-sm font-semibold text-slate-900">Tolak Pengajuan</h3>
                        <label for="alasan_penolakan" class="mt-2 mb-1 block text-xs font-medium text-slate-500">Alasan penolakan <span class="text-rose-600">*</span></label>
                        <textarea id="alasan_penolakan" name="alasan_penolakan" rows="3" required maxlength="1000"
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('alasan_penolakan') }}</textarea>
                        @error('alasan_penolakan') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        <button type="submit" class="mt-3 w-full rounded-lg bg-rose-700 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-800">Tolak</button>
                    </form>
                @endcan

                @can('delete', $pindahan)
                    <form method="POST" action="{{ route('pindahan.destroy', $pindahan) }}" class="rounded-2xl border border-rose-200 bg-rose-50 p-5"
                          onsubmit="return confirm('Hapus pengajuan draft ini?')">
                        @csrf
                        @method('DELETE')
                        <h3 class="text-sm font-semibold text-rose-800">Hapus Draft</h3>
                        <p class="mt-1 text-xs text-rose-700">Pengajuan berstatus draft dan berkasnya akan dihapus permanen.</p>
                        <button type="submit" class="mt-3 w-full rounded-lg border border-rose-300 bg-white px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-100">Hapus Pengajuan</button>
                    </form>
                @endcan
            </div>
        </div>
    </div>
@endsection
