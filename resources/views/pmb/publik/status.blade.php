@extends('layouts.publik')

@section('judul', 'Cek Status Pendaftaran')

@push('gaya')
    <style>
        @media print {
            header, footer, form, .cetak-sembunyi { display: none !important; }
            body { background: #fff !important; }
            .cetak-kartu { border: 1px solid #0f172a !important; box-shadow: none !important; margin: 0 auto !important; }
        }
    </style>
@endpush

@section('konten')
    <div class="mb-6">
        <h1 class="text-xl font-semibold text-slate-900">Cek Status Pendaftaran</h1>
        <p class="mt-1 text-sm text-slate-500">Masukkan nomor pendaftaran dan tanggal lahir yang dipakai saat mendaftar.</p>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
        <form method="GET" action="{{ route('pmb.publik.status') }}" class="grid gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
            <div>
                <label for="nomor_pendaftaran" class="mb-1 block text-sm font-medium text-slate-700">Nomor Pendaftaran</label>
                <input id="nomor_pendaftaran" name="nomor_pendaftaran" type="text" required value="{{ $nomor }}"
                       placeholder="PMB-2026-01-0001" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono uppercase">
            </div>
            <div>
                <label for="tanggal_lahir" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Lahir</label>
                <input id="tanggal_lahir" name="tanggal_lahir" type="date" required value="{{ $tanggal }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                Cek Status
            </button>
        </form>

        @if ($errors->any())
            <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                {{ $errors->first() }}
            </div>
        @endif

        @if (session('sukses'))
            <div class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('sukses') }}
            </div>
        @endif
    </div>

    @if ($dicari && ! $pendaftaran && ! $errors->any())
        <div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-6 text-sm text-amber-800">
            Data pendaftaran tidak ditemukan. Periksa kembali nomor pendaftaran dan tanggal lahir Anda.
        </div>
    @endif

    @if ($pendaftaran)
        @php
            $status = $pendaftaran->status;
            $warna = match ($status) {
                'lulus', 'daftar_ulang' => 'bg-emerald-100 text-emerald-800',
                'cadangan' => 'bg-amber-100 text-amber-800',
                'tidak_lulus', 'gugur' => 'bg-rose-100 text-rose-800',
                'terverifikasi' => 'bg-sky-100 text-sky-800',
                default => 'bg-slate-100 text-slate-700',
            };
            $pengumuman = in_array($status, ['lulus', 'cadangan', 'tidak_lulus', 'daftar_ulang', 'gugur'], true);
        @endphp

        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <p class="text-xs uppercase tracking-wide text-slate-500">Nomor Pendaftaran</p>
                    <p class="font-mono text-lg font-bold text-slate-900">{{ $pendaftaran->nomor_pendaftaran }}</p>
                    <p class="mt-1 text-sm text-slate-600">{{ $pendaftaran->nama }}</p>
                </div>
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $warna }}">{{ $pendaftaran->label_status }}</span>
            </div>

            <dl class="mt-4 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-slate-500">Gelombang</dt>
                    <dd class="font-medium text-slate-800">{{ $pendaftaran->gelombang?->nama }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Jalur Masuk</dt>
                    <dd class="font-medium text-slate-800">{{ $pendaftaran->jalur?->nama }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Pilihan 1</dt>
                    <dd class="font-medium text-slate-800">{{ $pendaftaran->prodiPilihan1?->nama_lengkap }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Pilihan 2</dt>
                    <dd class="font-medium text-slate-800">{{ $pendaftaran->prodiPilihan2?->nama_lengkap ?? '-' }}</dd>
                </div>
            </dl>

            <div class="mt-5 rounded-xl bg-slate-50 p-4 text-sm">
                <h2 class="mb-2 font-semibold text-slate-900">Hasil Seleksi</h2>

                @if (! $pengumuman)
                    <p class="text-slate-600">Hasil seleksi belum diumumkan. Silakan cek kembali saat pengumuman dibuka.</p>
                @else
                    <dl class="grid gap-x-6 gap-y-2 sm:grid-cols-3">
                        <div>
                            <dt class="text-slate-500">Skor Rapor</dt>
                            <dd class="font-medium text-slate-800">{{ $pendaftaran->skor_rapor !== null ? number_format((float) $pendaftaran->skor_rapor, 2, ',', '.') : '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Skor Tes</dt>
                            <dd class="font-medium text-slate-800">{{ $pendaftaran->skor_tes !== null ? number_format((float) $pendaftaran->skor_tes, 2, ',', '.') : '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Skor Akhir</dt>
                            <dd class="font-semibold text-slate-900">{{ $pendaftaran->skor_akhir !== null ? number_format((float) $pendaftaran->skor_akhir, 2, ',', '.') : '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Peringkat (prodi pilihan 1)</dt>
                            <dd class="font-medium text-slate-800">{{ $pendaftaran->peringkat ?? '-' }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-slate-500">Keterangan</dt>
                            <dd class="font-medium text-slate-800">
                                @switch($status)
                                    @case('lulus') Lulus seleksi @break
                                    @case('cadangan') Lulus cadangan @break
                                    @case('tidak_lulus') Tidak lulus seleksi @break
                                    @case('daftar_ulang') Lulus dan sudah daftar ulang @break
                                    @case('gugur') Gugur (tidak daftar ulang sampai batas tanggal) @break
                                @endswitch
                            </dd>
                        </div>
                    </dl>
                @endif
            </div>

            @if (in_array($status, ['lulus', 'daftar_ulang'], true))
                <div class="mt-5 rounded-xl border border-indigo-100 bg-indigo-50 p-4 text-sm text-indigo-900">
                    <h2 class="mb-2 font-semibold">Daftar Ulang</h2>
                    <p>Periode daftar ulang: <span class="font-semibold">{{ $pengaturan->label_periode_daftar_ulang }}</span></p>
                    <p>Biaya daftar ulang: <span class="font-semibold">Rp {{ number_format((float) $pengaturan->biaya_daftar_ulang, 0, ',', '.') }}</span></p>

                    @if ($pendaftaran->kode_daftar_ulang)
                        @include('pmb.publik._kode-daftar-ulang', ['pendaftaran' => $pendaftaran])
                    @endif

                    @if ($status === 'daftar_ulang')
                        <p class="mt-3 text-emerald-800">
                            Daftar ulang selesai. NIM Anda: <span class="font-mono font-bold">{{ $pendaftaran->nim }}</span>.
                            Akun mahasiswa dibuat dengan email <span class="font-semibold">{{ $pendaftaran->email }}</span>
                            dan kata sandi awal tanggal lahir (format DDMMYYYY). Segera ubah kata sandi setelah masuk.
                            Pembayaran daftar ulang sudah tercatat di modul keuangan.
                        </p>
                    @elseif ($pendaftaran->tanggal_daftar_ulang !== null)
                        <p class="mt-3 text-amber-800">
                            Konfirmasi daftar ulang tercatat pada {{ $pendaftaran->tanggal_daftar_ulang->format('d/m/Y') }}.
                            Status pembayaran: <span class="font-semibold">{{ $pendaftaran->label_status_pembayaran }}</span>.
                            Harap tunggu verifikasi admin PMB. NIM dan akun mahasiswa dibuat setelah pembayaran diverifikasi.
                        </p>
                    @elseif ($pendaftaran->bisaKonfirmasiDaftarUlang())
                        <p class="mt-2">Masukkan kode daftar ulang Anda untuk verifikasi otomatis. Setelah kode valid, NIM dan akun mahasiswa langsung dibuat dan pembayaran daftar ulang tercatat di modul keuangan.</p>
                        <form method="POST" action="{{ route('pmb.publik.daftar-ulang') }}" class="mt-3 space-y-3">
                            @csrf
                            <input type="hidden" name="nomor_pendaftaran" value="{{ $pendaftaran->nomor_pendaftaran }}">
                            <input type="hidden" name="tanggal_lahir" value="{{ $pendaftaran->tanggal_lahir->toDateString() }}">
                            <div class="max-w-xs">
                                <label for="kode_daftar_ulang" class="mb-1 block text-xs font-medium text-indigo-900">Kode Daftar Ulang</label>
                                <input id="kode_daftar_ulang" name="kode_daftar_ulang" type="text" required maxlength="30"
                                       value="{{ old('kode_daftar_ulang') }}" placeholder="DU-XXXXXXXX"
                                       class="w-full rounded-lg border border-indigo-200 bg-white px-3 py-2 font-mono text-sm uppercase">
                            </div>
                            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                                Verifikasi Daftar Ulang dengan Kode
                            </button>
                        </form>

                        <div class="mt-4 border-t border-indigo-100 pt-3">
                            <p class="text-xs text-indigo-800">Belum bisa memakai kode? Anda tetap dapat mengonfirmasi daftar ulang dan menunggu verifikasi admin PMB.</p>
                            <form method="POST" action="{{ route('pmb.publik.daftar-ulang') }}" class="mt-2">
                                @csrf
                                <input type="hidden" name="nomor_pendaftaran" value="{{ $pendaftaran->nomor_pendaftaran }}">
                                <input type="hidden" name="tanggal_lahir" value="{{ $pendaftaran->tanggal_lahir->toDateString() }}">
                                <button type="submit" class="rounded-lg border border-indigo-300 bg-white px-4 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-100">
                                    Konfirmasi Daftar Ulang
                                </button>
                            </form>
                        </div>
                    @else
                        <p class="mt-3 text-amber-800">Daftar ulang sedang tidak dibuka atau sudah melewati batas tanggal.</p>
                    @endif
                </div>
            @endif

            @if ($status === 'gugur')
                <div class="mt-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                    Anda dinyatakan gugur karena tidak melakukan daftar ulang sampai batas tanggal {{ $pengaturan->daftar_ulang_selesai?->format('d/m/Y') ?? '-' }}.
                    Hubungi panitia PMB bila ada pertanyaan.
                </div>
            @endif
        </div>
    @endif
@endsection
