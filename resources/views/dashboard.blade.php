@extends('layouts.app')

@section('judul', 'Dasbor')

@section('konten')
    @php
        $pengaturanDasbor = \App\Models\PengaturanSistem::aktif();
        $kacaAktif = (bool) ($pengaturanDasbor->dashboard_gaya_kaca ?? true);
        $kacaTingkat = (string) ($pengaturanDasbor->dashboard_kaca_tingkat ?? 'halus');
        if (! in_array($kacaTingkat, ['halus', 'penuh'], true)) {
            $kacaTingkat = 'halus';
        }
    @endphp
    <div class="dasbor-root {{ $kacaAktif ? 'dasbor-kaca' : 'dasbor-standar' }}" data-kaca-tingkat="{{ $kacaAktif ? $kacaTingkat : 'mati' }}">
        <div class="dasbor-latar" aria-hidden="true">
            <span class="dasbor-blob dasbor-blob--satu"></span>
            <span class="dasbor-blob dasbor-blob--dua"></span>
            <span class="dasbor-blob dasbor-blob--tiga"></span>
        </div>
        <div class="dasbor-konten relative z-10">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="poles-display-md">Ringkasan Akademik</h2>
            <p class="poles-caption mt-1">Selamat datang, {{ auth()->user()->name }}.</p>
        </div>

        @if ($tahunAkademikAktif)
            <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">
                Tahun akademik aktif: {{ $tahunAkademikAktif->label }}
            </span>
        @else
            <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">
                Belum ada tahun akademik aktif
            </span>
        @endif
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['judul' => 'Mahasiswa Aktif', 'nilai' => $statistik['mahasiswa_aktif'], 'warna' => 'text-indigo-700', 'ikon' => 'mahasiswa'],
            ['judul' => 'Dosen Aktif', 'nilai' => $statistik['dosen'], 'warna' => 'text-indigo-700', 'ikon' => 'dosen'],
            ['judul' => 'Program Studi', 'nilai' => $statistik['prodi'], 'warna' => 'text-indigo-700', 'ikon' => 'prodi'],
            ['judul' => 'Mata Kuliah', 'nilai' => $statistik['mata_kuliah'], 'warna' => 'text-indigo-700', 'ikon' => 'mata-kuliah'],
        ] as $kartu)
            <div class="dashboard-stat rounded-2xl dasbor-panel border border-slate-200 bg-white p-6 shadow-sm lg:p-7">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="poles-caption font-medium">{{ $kartu['judul'] }}</p>
                        <p class="poles-stat-number poles-tabular mt-3 text-3xl {{ $kartu['warna'] }}">{{ number_format($kartu['nilai'], 0, ',', '.') }}</p>
                    </div>
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-indigo-700">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true">
                            @switch($kartu['ikon'])
                                @case('mahasiswa')
                                    <path d="M16 20v-1.5a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4V20"/><circle cx="10" cy="7" r="3.5"/><path d="M16 11a3.5 3.5 0 1 0 0-7M20 20v-1.5a4 4 0 0 0-2.8-3.8"/>
                                    @break
                                @case('dosen')
                                    <path d="M4 19.5h16M6 16V5.5h12V16M9 9h6M9 12h6M9 15h3"/>
                                    @break
                                @case('prodi')
                                    <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21.5v-16Z"/><path d="M4 5.5v16M8 7h8M8 10h8"/>
                                    @break
                                @default
                                    <path d="M12 3 3.5 7.5 12 12l8.5-4.5L12 3Z"/><path d="M6 9v5.5c3.6 2.7 8.4 2.7 12 0V9M20.5 8v6"/>
                            @endswitch
                        </svg>
                    </span>
                </div>
            </div>
        @endforeach
    </div>

    @if ($widgetPerpustakaan)
        <div class="mt-6">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h2 class="poles-heading-md">Ringkasan Perpustakaan</h2>
                <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-800">
                    Total {{ number_format($widgetPerpustakaan['eksemplar_total'], 0, ',', '.') }} eksemplar aktif
                </span>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
                <a href="{{ route('perpustakaan.buku.index') }}" class="rounded-2xl dasbor-panel border border-slate-200 bg-white p-4 shadow-sm transition hover:border-indigo-300 hover:bg-slate-50">
                    <p class="text-xs font-medium text-slate-500">Koleksi Buku</p>
                    <p class="mt-2 text-2xl font-bold text-indigo-700">{{ number_format($widgetPerpustakaan['koleksi'], 0, ',', '.') }}</p>
                    <p class="mt-1 text-[11px] text-slate-500">Judul terdaftar</p>
                </a>
                <a href="{{ route('perpustakaan.buku.index', ['ketersediaan' => 'tersedia']) }}" class="rounded-2xl dasbor-panel border border-slate-200 bg-white p-4 shadow-sm transition hover:border-emerald-300 hover:bg-slate-50">
                    <p class="text-xs font-medium text-slate-500">Eksemplar Tersedia</p>
                    <p class="mt-2 text-2xl font-bold text-emerald-700">{{ number_format($widgetPerpustakaan['eksemplar_tersedia'], 0, ',', '.') }}</p>
                    <p class="mt-1 text-[11px] text-slate-500">Siap dipinjam</p>
                </a>
                <a href="{{ route('perpustakaan.peminjaman.index', ['status' => 'aktif']) }}" class="rounded-2xl dasbor-panel border border-slate-200 bg-white p-4 shadow-sm transition hover:border-indigo-300 hover:bg-slate-50">
                    <p class="text-xs font-medium text-slate-500">Sedang Dipinjam</p>
                    <p class="mt-2 text-2xl font-bold text-indigo-600">{{ number_format($widgetPerpustakaan['dipinjam'], 0, ',', '.') }}</p>
                    <p class="mt-1 text-[11px] text-slate-500">Transaksi aktif</p>
                </a>
                <a href="{{ route('perpustakaan.peminjaman.index', ['status' => 'terlambat']) }}" class="rounded-2xl dasbor-panel border border-slate-200 bg-white p-4 shadow-sm transition hover:border-amber-300 hover:bg-slate-50">
                    <p class="text-xs font-medium text-slate-500">Pinjaman Terlambat</p>
                    <p class="mt-2 text-2xl font-bold text-amber-700">{{ number_format($widgetPerpustakaan['terlambat'], 0, ',', '.') }}</p>
                    <p class="mt-1 text-[11px] text-slate-500">Lewat jatuh tempo</p>
                </a>
                <a href="{{ route('perpustakaan.reservasi.index', ['status' => 'menunggu']) }}" class="rounded-2xl dasbor-panel border border-slate-200 bg-white p-4 shadow-sm transition hover:border-indigo-300 hover:bg-slate-50">
                    <p class="text-xs font-medium text-slate-500">Reservasi Menunggu</p>
                    <p class="mt-2 text-2xl font-bold text-slate-800">{{ number_format($widgetPerpustakaan['reservasi_menunggu'], 0, ',', '.') }}</p>
                    <p class="mt-1 text-[11px] text-slate-500">Antrean buku</p>
                </a>
                <a href="{{ route('perpustakaan.denda.index', ['status' => 'belum_lunas']) }}" class="rounded-2xl dasbor-panel border border-slate-200 bg-white p-4 shadow-sm transition hover:border-rose-300 hover:bg-slate-50">
                    <p class="text-xs font-medium text-slate-500">Denda Belum Lunas</p>
                    <p class="mt-2 text-xl font-bold text-rose-700">Rp {{ number_format($widgetPerpustakaan['denda_belum_lunas_total'], 0, ',', '.') }}</p>
                    <p class="mt-1 text-[11px] text-slate-500">{{ number_format($widgetPerpustakaan['denda_belum_lunas_jumlah'], 0, ',', '.') }} transaksi</p>
                </a>
            </div>
            <div class="mt-3 flex flex-wrap gap-2 text-sm">
                <a href="{{ route('perpustakaan.peminjaman.create') }}" class="poles-btn poles-btn-primary">Catat Peminjaman</a>
                <a href="{{ route('perpustakaan.label.index') }}" class="poles-btn poles-btn-secondary">Label QR Eksemplar</a>
                <a href="{{ route('perpustakaan.laporan.index') }}" class="poles-btn poles-btn-secondary">Laporan Perpustakaan</a>
                <a href="{{ route('perpustakaan.anggota.index') }}" class="poles-btn poles-btn-secondary">Anggota</a>
            </div>
        </div>
    @endif

    @if ($widgetMutu)
        <div class="mt-6">
            <h2 class="poles-heading-md mb-4">Ringkasan SPMI &amp; AMI</h2>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-2xl dasbor-panel border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">Standar Mutu Aktif</p>
                    <p class="mt-2 text-3xl font-bold text-indigo-600">{{ number_format($widgetMutu['standar_aktif'], 0, ',', '.') }}</p>
                    <p class="text-xs text-slate-500">{{ $widgetMutu['dokumen_berlaku'] }} dokumen berlaku</p>
                </div>
                <div class="rounded-2xl dasbor-panel border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">Siklus PPEPP Berjalan</p>
                    <p class="mt-2 text-3xl font-bold text-emerald-600">{{ number_format($widgetMutu['siklus_berjalan'], 0, ',', '.') }}</p>
                    <p class="text-xs text-slate-500">{{ $widgetMutu['temuan_terbuka'] }} temuan AMI terbuka</p>
                </div>
                <div class="rounded-2xl dasbor-panel border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">Temuan AMI Selesai</p>
                    <p class="mt-2 text-3xl font-bold text-amber-600">{{ number_format($widgetMutu['temuan_selesai'], 0, ',', '.') }}</p>
                    <p class="text-xs text-slate-500">{{ $widgetMutu['akreditasi_hampir_habis'] }} akreditasi perlu perhatian</p>
                </div>
                <div class="rounded-2xl dasbor-panel border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">Jadwal Mendatang</p>
                    <p class="mt-2 text-3xl font-bold text-rose-600">{{ $widgetMutu['jadwal_audit']->count() + $widgetMutu['jadwal_rtm']->count() }}</p>
                    <p class="text-xs text-slate-500">{{ $widgetMutu['jadwal_audit']->count() }} audit &middot; {{ $widgetMutu['jadwal_rtm']->count() }} RTM</p>
                </div>
            </div>
            <div class="mt-3 flex flex-wrap gap-2 text-sm">
                <a href="{{ route('spmi.index') }}" class="poles-btn poles-btn-primary">Buka Dasbor SPMI</a>
                <a href="{{ route('spmi.laporan.index') }}" class="poles-btn poles-btn-secondary">Laporan Mutu</a>
                <a href="{{ route('ami.temuan.index') }}" class="poles-btn poles-btn-secondary">Temuan AMI</a>
                <a href="{{ route('akreditasi.prodi.index') }}" class="poles-btn poles-btn-secondary">Akreditasi Prodi</a>
            </div>
        </div>
    @endif

    @if ($widgetMahasiswa)
        <div class="mt-6">
            <h2 class="poles-heading-md mb-4">Ringkasan Saya</h2>
            <div class="grid gap-4 lg:grid-cols-3">
                <div class="rounded-2xl dasbor-panel border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <p class="text-sm text-slate-500">Jadwal Hari Ini ({{ $widgetMahasiswa['hari_ini'] ?? '-' }})</p>
                    </div>
                    <ul class="mt-3 space-y-2 text-sm">
                        @forelse ($widgetMahasiswa['jadwal'] as $kelas)
                            <li class="rounded-lg bg-slate-50 px-3 py-2">
                                <p class="font-medium text-slate-800">{{ $kelas->mataKuliah?->nama }}</p>
                                <p class="text-xs text-slate-500">{{ substr($kelas->jam_mulai, 0, 5) }}–{{ substr($kelas->jam_selesai, 0, 5) }} &middot; {{ $kelas->ruang ?? '-' }} &middot; {{ $kelas->dosen?->nama ?? '-' }}</p>
                            </li>
                        @empty
                            <li class="text-slate-500">Tidak ada jadwal kuliah hari ini.</li>
                        @endforelse
                    </ul>
                </div>
                <div class="rounded-2xl dasbor-panel border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">Status KRS</p>
                    @if ($widgetMahasiswa['krs'])
                        <p class="mt-2 text-xl font-bold text-slate-900">{{ $widgetMahasiswa['krs']->label_status }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $widgetMahasiswa['krs']->tahunAkademik?->label }} &middot; {{ $widgetMahasiswa['krs']->total_sks }} SKS</p>
                    @else
                        <p class="mt-2 text-xl font-bold text-slate-900">Belum ada KRS</p>
                        <p class="mt-1 text-xs text-slate-500">KRS semester aktif belum dibuat.</p>
                    @endif
                    <a href="{{ route('krs.index') }}" class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:text-indigo-800">Buka KRS</a>
                </div>
                <div class="rounded-2xl dasbor-panel border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">Tagihan Belum Lunas</p>
                    <p class="mt-2 text-3xl font-bold text-rose-600">{{ $widgetMahasiswa['tagihan']['jumlah'] }}</p>
                    <p class="mt-1 text-xs text-slate-500">Total sisa Rp {{ number_format($widgetMahasiswa['tagihan']['total'], 0, ',', '.') }}</p>
                    <a href="{{ route('keuangan.tagihan-saya.index') }}" class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:text-indigo-800">Lihat tagihan</a>
                </div>
            </div>
        </div>
        <div class="mt-4 rounded-2xl dasbor-panel border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-900">Kelas Saya</h3>
            <ul class="mt-3 space-y-2 text-sm">
                @forelse ($widgetMahasiswa['kelas'] as $kelas)
                    <li class="rounded-lg bg-slate-50 px-3 py-2">
                                                    <a href="{{ route('lms.kelas.show', $kelas) }}" class="font-medium text-indigo-600 hover:text-indigo-800">
                            {{ $kelas->mataKuliah?->kode }} &middot; {{ $kelas->mataKuliah?->nama }} (Kelas {{ $kelas->kode_kelas }})
                        </a>
                        @if (($widgetMahasiswa['tugasBelum'][$kelas->id] ?? 0) > 0)
                            <span class="ml-2 inline-flex rounded-full bg-rose-100 px-2 py-0.5 text-xs font-semibold text-rose-700">
                                {{ $widgetMahasiswa['tugasBelum'][$kelas->id] }} tugas belum dikumpulkan
                            </span>
                        @endif
                        @if (($widgetMahasiswa['kuisBelum'][$kelas->id] ?? 0) > 0)
                            <span class="ml-2 inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-700">
                                {{ $widgetMahasiswa['kuisBelum'][$kelas->id] }} kuis belum dikerjakan
                            </span>
                        @endif
                        @if (($widgetMahasiswa['forumBelum'][$kelas->id] ?? 0) > 0)
                            <span class="ml-2 inline-flex rounded-full bg-sky-100 px-2 py-0.5 text-xs font-semibold text-sky-700">
                                {{ $widgetMahasiswa['forumBelum'][$kelas->id] }} topik forum baru
                            </span>
                        @endif
                        @if (($widgetMahasiswa['presensiBuka'][$kelas->id] ?? 0) > 0)
                            <span class="ml-2 inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-700">
                                Presensi sedang buka
                            </span>
                        @endif
                        <p class="text-xs text-slate-500">{{ $kelas->dosen?->nama ?? '-' }} &middot; {{ $kelas->tahunAkademik?->label }}</p>
                    </li>
                @empty
                    <li class="text-slate-500">Belum ada kelas dari KRS yang disetujui.</li>
                @endforelse
            </ul>
        </div>
    @endif

    @if ($widgetDosen)
        <div class="mt-6">
            <h2 class="poles-heading-md mb-4">Ringkasan Mengajar</h2>
            <div class="grid gap-4 lg:grid-cols-3">
                <div class="rounded-2xl dasbor-panel border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">Kelas Diampu</p>
                    <p class="mt-2 text-3xl font-bold text-indigo-600">{{ $widgetDosen['kelas']->count() }}</p>
                    <ul class="mt-3 space-y-1 text-xs text-slate-600">
                        @foreach ($widgetDosen['kelas']->take(5) as $kelas)
                            <li>{{ $kelas->mataKuliah?->kode }} {{ $kelas->mataKuliah?->nama }} &middot; {{ $kelas->jadwal }}</li>
                        @endforeach
                        @if ($widgetDosen['kelas']->count() > 5)
                            <li class="text-slate-500">dan {{ $widgetDosen['kelas']->count() - 5 }} kelas lain.</li>
                        @endif
                    </ul>
                    <a href="{{ route('kelas.index') }}" class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:text-indigo-800">Lihat kelas</a>
                </div>
                <div class="rounded-2xl dasbor-panel border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">Jadwal Hari Ini ({{ $widgetDosen['hari_ini'] ?? '-' }})</p>
                    <ul class="mt-3 space-y-2 text-sm">
                        @forelse ($widgetDosen['jadwal'] as $kelas)
                            <li class="rounded-lg bg-slate-50 px-3 py-2">
                                <p class="font-medium text-slate-800">{{ $kelas->mataKuliah?->nama }}</p>
                                <p class="text-xs text-slate-500">{{ substr($kelas->jam_mulai, 0, 5) }}–{{ substr($kelas->jam_selesai, 0, 5) }} &middot; {{ $kelas->ruang ?? '-' }}</p>
                            </li>
                        @empty
                            <li class="text-slate-500">Tidak ada jadwal mengajar hari ini.</li>
                        @endforelse
                    </ul>
                </div>
                <div class="rounded-2xl dasbor-panel border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">Honor Mengajar</p>
                    @if ($widgetDosen['honor'])
                        <p class="mt-2 text-xl font-bold text-emerald-700">Rp {{ number_format($widgetDosen['honor']['honor_bulanan'], 0, ',', '.') }} / bulan</p>
                        <p class="mt-1 text-xs text-slate-500">Rp {{ number_format($widgetDosen['honor']['honor_semester'], 0, ',', '.') }} per semester &middot; {{ $widgetDosen['honor']['total_sks'] }} SKS</p>
                    @else
                        <p class="mt-2 text-sm text-slate-500">Belum ada data honor.</p>
                    @endif
                    <a href="{{ route('sdm.honor.index') }}" class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:text-indigo-800">Lihat honor</a>
                </div>
                <div class="rounded-2xl dasbor-panel border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">Perwalian</p>
                    <p class="mt-2 text-3xl font-bold text-indigo-600">{{ $widgetDosen['catatan_terbuka'] }}</p>
                    <p class="mt-1 text-xs text-slate-500">Catatan terbuka</p>
                    <p class="mt-2 text-sm text-slate-700">{{ $widgetDosen['mahasiswa_tanpa_catatan'] }} mahasiswa wali tanpa catatan</p>
                    <a href="{{ route('perwalian.index') }}" class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:text-indigo-800">Lihat perwalian</a>
                </div>
            </div>
        </div>
    @endif

    @if ($widgetKeuangan)
        <div class="mt-6">
            <h2 class="poles-heading-md mb-4">Ringkasan Keuangan</h2>
            <div class="grid gap-4 lg:grid-cols-3">
                <div class="rounded-2xl dasbor-panel border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">Tunggakan</p>
                    <p class="mt-2 text-3xl font-bold text-rose-600">{{ $widgetKeuangan['tunggakan_jumlah'] }}</p>
                    <p class="mt-1 text-xs text-slate-500">Total sisa Rp {{ number_format($widgetKeuangan['tunggakan_total'], 0, ',', '.') }} &middot; {{ number_format($widgetKeuangan['tunggakan_jumlah'], 0, ',', '.') }} tagihan belum lunas</p>
                    <a href="{{ route('keuangan.tunggakan.index') }}" class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:text-indigo-800">Lihat tunggakan</a>
                </div>
                <div class="rounded-2xl dasbor-panel border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2">
                    <div class="flex items-center justify-between">
                        <p class="text-sm text-slate-500">Pembayaran Terbaru</p>
                        <a href="{{ route('keuangan.pembayaran.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">Semua</a>
                    </div>
                    <ul class="mt-3 divide-y divide-slate-100 text-sm">
                        @forelse ($widgetKeuangan['pembayaran_terbaru'] as $bayar)
                            <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                                <span>
                                    <span class="font-medium text-slate-800">{{ $bayar->tagihan?->mahasiswa?->nama ?? '-' }}</span>
                                    <span class="text-xs text-slate-500"> &middot; {{ $bayar->tagihan?->jenisTagihan?->nama ?? '-' }} &middot; {{ $bayar->tanggal_bayar?->format('d/m/Y') }}</span>
                                </span>
                                <span class="font-semibold text-slate-800">Rp {{ number_format((float) $bayar->nominal, 0, ',', '.') }}</span>
                            </li>
                        @empty
                            <li class="py-2 text-slate-500">Belum ada pembayaran.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    @endif

    @if ($widgetSdm)
        <div class="mt-6">
            <h2 class="poles-heading-md mb-4">Ringkasan SDM</h2>
            <div class="grid gap-4 lg:grid-cols-3">
                <div class="rounded-2xl dasbor-panel border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">Presensi Hari Ini</p>
                    <p class="mt-2 text-3xl font-bold text-indigo-600">{{ $widgetSdm['presensi']['tercatat'] }}</p>
                    <p class="mt-1 text-xs text-slate-500">Hadir {{ $widgetSdm['presensi']['hadir'] }} &middot; Telat {{ $widgetSdm['presensi']['telat'] }} &middot; Alfa {{ $widgetSdm['presensi']['alfa'] }}</p>
                    <a href="{{ route('sdm.presensi.index') }}" class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:text-indigo-800">Lihat presensi</a>
                </div>
                <div class="rounded-2xl dasbor-panel border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2">
                    <div class="flex items-center justify-between">
                        <p class="text-sm text-slate-500">Cuti Menunggu Persetujuan ({{ $widgetSdm['cuti_menunggu_jumlah'] }})</p>
                        <a href="{{ route('sdm.cuti.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">Semua</a>
                    </div>
                    <ul class="mt-3 divide-y divide-slate-100 text-sm">
                        @forelse ($widgetSdm['cuti_menunggu'] as $cuti)
                            <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                                <span>
                                    <span class="font-medium text-slate-800">{{ $cuti->pegawai?->nama ?? '-' }}</span>
                                    <span class="text-xs text-slate-500"> &middot; {{ $cuti->jenisCuti?->nama ?? '-' }}</span>
                                </span>
                                <span class="text-xs text-slate-600">{{ $cuti->tanggal_mulai?->format('d/m/Y') }}–{{ $cuti->tanggal_selesai?->format('d/m/Y') }} ({{ $cuti->jumlah_hari }} hari)</span>
                            </li>
                        @empty
                            <li class="py-2 text-slate-500">Tidak ada cuti yang menunggu persetujuan.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    @endif

    @if ($widgetPmb)
        <div class="mt-6">
            <h2 class="poles-heading-md mb-4">Ringkasan PMB</h2>
            <div class="mb-4">
                @include('pmb.partials.tautan-publik', ['idUnik' => 'dasbor'])
            </div>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @forelse ($widgetPmb['gelombang'] as $gelombang)
                    <div class="rounded-2xl dasbor-panel border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm font-medium text-slate-800">{{ $gelombang->nama }}</p>
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600">{{ $gelombang->label_status }}</span>
                        </div>
                        <p class="mt-2 text-3xl font-bold text-indigo-600">{{ number_format($gelombang->pendaftaran_count, 0, ',', '.') }}</p>
                        <p class="text-xs text-slate-500">pendaftar dari kuota {{ $gelombang->kuota }}</p>
                        <a href="{{ route('pmb.pendaftaran.index', ['gelombang_id' => $gelombang->id]) }}" class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:text-indigo-800">Lihat pendaftar</a>
                    </div>
                @empty
                    <div class="rounded-2xl dasbor-panel border border-slate-200 bg-white p-5 text-sm text-slate-500 shadow-sm">Belum ada gelombang PMB.</div>
                @endforelse
            </div>
        </div>
    @endif

    <div class="mt-6 rounded-2xl dasbor-panel border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <h3 class="poles-heading-md">5 Mahasiswa Terbaru</h3>
            @if (auth()->user()->bisaMelihatMasterData())
                <a href="{{ route('mahasiswa.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">Lihat semua</a>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="tabel-kartu w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">NIM</th>
                        <th class="px-5 py-3">Nama</th>
                        <th class="px-5 py-3">Program Studi</th>
                        <th class="px-5 py-3">Angkatan</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($mahasiswaTerbaru as $mahasiswa)
                        <tr>
                            <td class="px-5 py-3 font-medium text-slate-700" data-label="NIM">{{ $mahasiswa->nim }}</td>
                            <td class="tabel-kartu-judul px-5 py-3">{{ $mahasiswa->nama }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Program Studi">{{ $mahasiswa->prodi?->nama ?? '-' }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Angkatan">{{ $mahasiswa->angkatan }}</td>
                            <td class="px-5 py-3" data-label="Status">
                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">
                                    {{ $mahasiswa->label_status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada data mahasiswa.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-6">
        <h2 class="poles-heading-md mb-4">Ringkasan Penunjang</h2>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-2xl dasbor-panel border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">Buku Perpustakaan</p>
                <p class="mt-2 text-3xl font-bold text-indigo-600">{{ number_format($ringkasanPenunjang['buku'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl dasbor-panel border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">Pinjaman Aktif</p>
                <p class="mt-2 text-3xl font-bold text-emerald-600">{{ number_format($ringkasanPenunjang['pinjaman_aktif'], 0, ',', '.') }}</p>
                <p class="text-xs text-slate-500">{{ $ringkasanPenunjang['pinjaman_terlambat'] }} terlambat</p>
            </div>
            <div class="rounded-2xl dasbor-panel border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">Aset Aktif</p>
                <p class="mt-2 text-3xl font-bold text-amber-600">{{ number_format($ringkasanPenunjang['aset'], 0, ',', '.') }}</p>
                <p class="text-xs text-slate-500">Baik {{ $ringkasanPenunjang['aset_baik'] }} &middot; Rusak ringan {{ $ringkasanPenunjang['aset_rusak_ringan'] }} &middot; Rusak berat {{ $ringkasanPenunjang['aset_rusak_berat'] }}</p>
            </div>
            <div class="rounded-2xl dasbor-panel border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">Surat Bulan Ini</p>
                <p class="mt-2 text-3xl font-bold text-rose-600">{{ number_format($ringkasanPenunjang['surat_bulan_ini'], 0, ',', '.') }}</p>
                <p class="text-xs text-slate-500">{{ $ringkasanPenunjang['pengumuman_terbit'] }} pengumuman aktif</p>
            </div>
        </div>
    </div>

    <div class="mt-6 rounded-2xl dasbor-panel border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <h3 class="poles-heading-md">Pengumuman Aktif</h3>
            <a href="{{ route('pengumuman.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">Lihat semua</a>
        </div>
        <ul class="divide-y divide-slate-100">
            @forelse ($pengumumanAktif as $item)
                <li class="px-5 py-3">
                    <a href="{{ route('pengumuman.show', $item) }}" class="font-medium text-slate-800 hover:text-indigo-700">{{ $item->judul }}</a>
                    <p class="text-xs text-slate-500">Berlaku {{ $item->tanggal_mulai?->format('d/m/Y') }} - {{ $item->tanggal_berakhir?->format('d/m/Y') }} &middot; {{ $item->label_target }}</p>
                </li>
            @empty
                <li class="px-5 py-6 text-center text-sm text-slate-500">Belum ada pengumuman aktif untuk Anda.</li>
            @endforelse
        </ul>
    </div>
        </div>
    </div>
@endsection
