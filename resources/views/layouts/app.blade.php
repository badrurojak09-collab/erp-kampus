@php
    $pengguna = auth()->user();
    $sistem = \App\Models\PengaturanSistem::aktif();
    $menuMaster = [];

    if (\App\Models\Fakultas::ada()) {
        $menuMaster[] = ['label' => 'Fakultas', 'rute' => 'fakultas.index', 'aktif' => 'fakultas.*'];
    }

    $menuMaster = array_merge($menuMaster, [
        ['label' => 'Program Studi', 'rute' => 'prodi.index', 'aktif' => 'prodi.*'],
        ['label' => 'Tahun Akademik', 'rute' => 'tahun-akademik.index', 'aktif' => 'tahun-akademik.*'],
        ['label' => 'Mahasiswa', 'rute' => 'mahasiswa.index', 'aktif' => 'mahasiswa.*'],
        ['label' => 'Dosen', 'rute' => 'dosen.index', 'aktif' => 'dosen.*'],
        ['label' => 'Mata Kuliah', 'rute' => 'mata-kuliah.index', 'aktif' => 'mata-kuliah.*'],
    ]);

    if ($pengguna->hasRole('super_admin') || $pengguna->hasRole('admin_akademik')) {
        $menuMaster[] = ['label' => 'Impor Data', 'rute' => 'master.impor.index', 'aktif' => 'master.impor.*'];
    }

    $menuSiakad = [];

    if ($pengguna->isAdminAkademik() || $pengguna->isOperatorProdi()) {
        $menuSiakad[] = ['label' => 'Kurikulum', 'rute' => 'kurikulum.index', 'aktif' => ['kurikulum.*']];
        $menuSiakad[] = ['label' => 'Kelas Kuliah', 'rute' => 'kelas.index', 'aktif' => ['kelas.*', 'absensi.*', 'nilai.*']];
        $menuSiakad[] = ['label' => 'Persetujuan KRS', 'rute' => 'persetujuan-krs.index', 'aktif' => ['persetujuan-krs.*']];
        $menuSiakad[] = ['label' => 'Pemantauan KRS', 'rute' => 'pemantauan-krs.index', 'aktif' => ['pemantauan-krs.*']];
    }

    if ($pengguna->isDosen()) {
        $menuSiakad[] = ['label' => 'Kelas Kuliah', 'rute' => 'kelas.index', 'aktif' => ['kelas.*', 'absensi.*', 'nilai.*']];
        $menuSiakad[] = ['label' => 'Persetujuan KRS', 'rute' => 'persetujuan-krs.index', 'aktif' => ['persetujuan-krs.*']];
    }

    if ($pengguna->isMahasiswa()) {
        $menuSiakad[] = ['label' => 'Kartu Rencana Studi', 'rute' => 'krs.index', 'aktif' => ['krs.*']];
        $menuSiakad[] = ['label' => 'Kartu Hasil Studi', 'rute' => 'khs.index', 'aktif' => ['khs.*']];
        $menuSiakad[] = ['label' => 'Transkrip Akademik', 'rute' => 'transkrip.index', 'aktif' => ['transkrip.*']];
    }

    if ($pengguna->isAdminAkademik()) {
        $menuSiakad[] = ['label' => 'Pengaturan Nilai', 'rute' => 'pengaturan-nilai.index', 'aktif' => ['pengaturan-nilai.*']];

    }

    $menuKeuangan = [];

    if ($pengguna->isAdminKeuangan()) {
        $menuKeuangan[] = ['label' => 'Jenis Tagihan', 'rute' => 'keuangan.jenis-tagihan.index', 'aktif' => ['keuangan.jenis-tagihan.*']];
        $menuKeuangan[] = ['label' => 'Tarif Tagihan', 'rute' => 'keuangan.tarif.index', 'aktif' => ['keuangan.tarif.*']];
        $menuKeuangan[] = ['label' => 'Beasiswa', 'rute' => 'keuangan.beasiswa.index', 'aktif' => ['keuangan.beasiswa.*']];
        $menuKeuangan[] = ['label' => 'Tagihan Mahasiswa', 'rute' => 'keuangan.tagihan.index', 'aktif' => ['keuangan.tagihan.*']];
        $menuKeuangan[] = ['label' => 'Verifikasi Pembayaran', 'rute' => 'keuangan.pembayaran.index', 'aktif' => ['keuangan.pembayaran.*']];
        $menuKeuangan[] = ['label' => 'Tunggakan & Blokir', 'rute' => 'keuangan.tunggakan.index', 'aktif' => ['keuangan.tunggakan.*']];
        $menuKeuangan[] = ['label' => 'Kuitansi', 'rute' => 'keuangan.kuitansi.index', 'aktif' => ['keuangan.kuitansi.*']];
        $menuKeuangan[] = ['label' => 'Laporan Keuangan', 'rute' => 'keuangan.laporan.index', 'aktif' => ['keuangan.laporan.*']];
    } elseif ($pengguna->isOperatorProdi()) {
        $menuKeuangan[] = ['label' => 'Tagihan Mahasiswa', 'rute' => 'keuangan.tagihan.index', 'aktif' => ['keuangan.tagihan.*']];
        $menuKeuangan[] = ['label' => 'Pembayaran', 'rute' => 'keuangan.pembayaran.index', 'aktif' => ['keuangan.pembayaran.*']];
        $menuKeuangan[] = ['label' => 'Tunggakan & Blokir', 'rute' => 'keuangan.tunggakan.index', 'aktif' => ['keuangan.tunggakan.*']];
        $menuKeuangan[] = ['label' => 'Kuitansi', 'rute' => 'keuangan.kuitansi.index', 'aktif' => ['keuangan.kuitansi.*']];
        $menuKeuangan[] = ['label' => 'Laporan Keuangan', 'rute' => 'keuangan.laporan.index', 'aktif' => ['keuangan.laporan.*']];
    }

    if ($pengguna->isMahasiswa()) {
        $menuKeuangan[] = ['label' => 'Tagihan Saya', 'rute' => 'keuangan.tagihan-saya.index', 'aktif' => ['keuangan.tagihan-saya.*']];
        $menuKeuangan[] = ['label' => 'Kuitansi Saya', 'rute' => 'keuangan.kuitansi-saya.index', 'aktif' => ['keuangan.kuitansi-saya.*']];
    }

    $menuSdm = [];

    if ($pengguna->isAdminSdm()) {
        $menuSdm[] = ['label' => 'Unit Kerja', 'rute' => 'sdm.unit-kerja.index', 'aktif' => ['sdm.unit-kerja.*']];
        $menuSdm[] = ['label' => 'Jabatan', 'rute' => 'sdm.jabatan.index', 'aktif' => ['sdm.jabatan.*']];
        $menuSdm[] = ['label' => 'Data Pegawai', 'rute' => 'sdm.pegawai.index', 'aktif' => ['sdm.pegawai.*', 'sdm.riwayat-*']];
        $menuSdm[] = ['label' => 'Presensi', 'rute' => 'sdm.presensi.index', 'aktif' => ['sdm.presensi.*']];
        $menuSdm[] = ['label' => 'Cuti', 'rute' => 'sdm.cuti.index', 'aktif' => ['sdm.cuti.*', 'sdm.jenis-cuti.*', 'sdm.saldo-cuti.*']];
        $menuSdm[] = ['label' => 'Honor Mengajar', 'rute' => 'sdm.honor.index', 'aktif' => ['sdm.honor.*']];
    } elseif ($pengguna->isOperatorProdi()) {
        $menuSdm[] = ['label' => 'Data Pegawai', 'rute' => 'sdm.pegawai.index', 'aktif' => ['sdm.pegawai.*']];
        $menuSdm[] = ['label' => 'Presensi', 'rute' => 'sdm.presensi.index', 'aktif' => ['sdm.presensi.*']];
        $menuSdm[] = ['label' => 'Cuti', 'rute' => 'sdm.cuti.index', 'aktif' => ['sdm.cuti.*']];
        $menuSdm[] = ['label' => 'Honor Mengajar', 'rute' => 'sdm.honor.index', 'aktif' => ['sdm.honor.*']];
    } elseif ($pengguna->isDosen()) {
        $menuSdm[] = ['label' => 'Presensi Saya', 'rute' => 'sdm.presensi.index', 'aktif' => ['sdm.presensi.*']];
        $menuSdm[] = ['label' => 'Cuti Saya', 'rute' => 'sdm.cuti.index', 'aktif' => ['sdm.cuti.*']];
        $menuSdm[] = ['label' => 'Honor Saya', 'rute' => 'sdm.honor.index', 'aktif' => ['sdm.honor.*']];
    }

    $menuPenunjang = [];

    if ($pengguna->hasRole('super_admin')) {
        $menuPenunjang[] = ['label' => 'Data Buku', 'rute' => 'perpustakaan.buku.index', 'aktif' => ['perpustakaan.buku.*', 'perpustakaan.pengaturan.*']];
        $menuPenunjang[] = ['label' => 'Anggota Perpustakaan', 'rute' => 'perpustakaan.anggota.index', 'aktif' => ['perpustakaan.anggota.*']];
        $menuPenunjang[] = ['label' => 'Peminjaman', 'rute' => 'perpustakaan.peminjaman.index', 'aktif' => ['perpustakaan.peminjaman.*']];
        $menuPenunjang[] = ['label' => 'Katalog Buku', 'rute' => 'perpustakaan.katalog.index', 'aktif' => ['perpustakaan.katalog.*']];
        $menuPenunjang[] = ['label' => 'Inventaris Aset', 'rute' => 'inventaris.aset.index', 'aktif' => ['inventaris.aset.*', 'inventaris.mutasi.*']];
        $menuPenunjang[] = ['label' => 'Laporan Nilai Aset', 'rute' => 'inventaris.laporan.index', 'aktif' => ['inventaris.laporan.*']];
        $menuPenunjang[] = ['label' => 'Surat Menyurat', 'rute' => 'surat.index', 'aktif' => ['surat.index', 'surat.create', 'surat.store', 'surat.show', 'surat.edit', 'surat.update', 'surat.destroy', 'surat.pengajuan.*', 'surat.cetak', 'surat.pdf']];
        $menuPenunjang[] = ['label' => 'Pengajuan Surat', 'rute' => 'surat.pengajuan.index', 'aktif' => ['surat.pengajuan.*']];
        $menuPenunjang[] = ['label' => 'Template Surat', 'rute' => 'surat.template.form', 'aktif' => ['surat.template.*']];
        $menuPenunjang[] = ['label' => 'Kelola Pengumuman', 'rute' => 'pengumuman.kelola.index', 'aktif' => ['pengumuman.kelola.*']];
        $menuPenunjang[] = ['label' => 'Pengumuman', 'rute' => 'pengumuman.index', 'aktif' => ['pengumuman.index', 'pengumuman.show']];
    } elseif ($pengguna->hasRole('pustakawan')) {
        $menuPenunjang[] = ['label' => 'Data Buku', 'rute' => 'perpustakaan.buku.index', 'aktif' => ['perpustakaan.buku.*', 'perpustakaan.pengaturan.*']];
        $menuPenunjang[] = ['label' => 'Anggota Perpustakaan', 'rute' => 'perpustakaan.anggota.index', 'aktif' => ['perpustakaan.anggota.*']];
        $menuPenunjang[] = ['label' => 'Peminjaman', 'rute' => 'perpustakaan.peminjaman.index', 'aktif' => ['perpustakaan.peminjaman.*']];
        $menuPenunjang[] = ['label' => 'Katalog Buku', 'rute' => 'perpustakaan.katalog.index', 'aktif' => ['perpustakaan.katalog.*']];
        $menuPenunjang[] = ['label' => 'Pengumuman', 'rute' => 'pengumuman.index', 'aktif' => ['pengumuman.index', 'pengumuman.show']];
    } elseif ($pengguna->hasRole('admin_umum')) {
        $menuPenunjang[] = ['label' => 'Inventaris Aset', 'rute' => 'inventaris.aset.index', 'aktif' => ['inventaris.aset.*', 'inventaris.mutasi.*']];
        $menuPenunjang[] = ['label' => 'Laporan Nilai Aset', 'rute' => 'inventaris.laporan.index', 'aktif' => ['inventaris.laporan.*']];
        $menuPenunjang[] = ['label' => 'Surat Menyurat', 'rute' => 'surat.index', 'aktif' => ['surat.index', 'surat.create', 'surat.store', 'surat.show', 'surat.edit', 'surat.update', 'surat.destroy', 'surat.pengajuan.*', 'surat.cetak', 'surat.pdf']];
        $menuPenunjang[] = ['label' => 'Pengajuan Surat', 'rute' => 'surat.pengajuan.index', 'aktif' => ['surat.pengajuan.*']];
        $menuPenunjang[] = ['label' => 'Template Surat', 'rute' => 'surat.template.form', 'aktif' => ['surat.template.*']];
        $menuPenunjang[] = ['label' => 'Kelola Pengumuman', 'rute' => 'pengumuman.kelola.index', 'aktif' => ['pengumuman.kelola.*']];
        $menuPenunjang[] = ['label' => 'Pengumuman', 'rute' => 'pengumuman.index', 'aktif' => ['pengumuman.index', 'pengumuman.show']];
    } else {
        $menuPenunjang[] = ['label' => 'Katalog Buku', 'rute' => 'perpustakaan.katalog.index', 'aktif' => ['perpustakaan.katalog.*']];

        if ($pengguna->isMahasiswa() || $pengguna->isDosen()) {
            $menuPenunjang[] = ['label' => 'Pinjaman Saya', 'rute' => 'perpustakaan.pinjaman-saya.index', 'aktif' => ['perpustakaan.pinjaman-saya.*']];
        }

        if ($pengguna->isMahasiswa()) {
            $menuPenunjang[] = ['label' => 'Surat Keterangan', 'rute' => 'surat-saya.index', 'aktif' => ['surat-saya.*']];
        }

        $menuPenunjang[] = ['label' => 'Pengumuman', 'rute' => 'pengumuman.index', 'aktif' => ['pengumuman.index', 'pengumuman.show']];
    }
    $temaAktif = \App\Models\PengaturanSistem::temaAktif($sistem);
    $menuPmb = [];

    if ($pengguna->isAdminPmb()) {
        $menuPmb[] = ['label' => 'Gelombang PMB', 'rute' => 'pmb.gelombang.index', 'aktif' => ['pmb.gelombang.*']];
        $menuPmb[] = ['label' => 'Jalur Masuk', 'rute' => 'pmb.jalur.index', 'aktif' => ['pmb.jalur.*']];
        $menuPmb[] = ['label' => 'Data Pendaftar', 'rute' => 'pmb.pendaftaran.index', 'aktif' => ['pmb.pendaftaran.*']];
        $menuPmb[] = ['label' => 'Seleksi', 'rute' => 'pmb.seleksi.index', 'aktif' => ['pmb.seleksi.*']];
        $menuPmb[] = ['label' => 'Pengaturan PMB', 'rute' => 'pmb.pengaturan.edit', 'aktif' => ['pmb.pengaturan.*']];
        $menuPmb[] = ['label' => 'Laporan PDDikti', 'rute' => 'pmb.laporan.index', 'aktif' => ['pmb.laporan.*']];
        $menuPmb[] = ['label' => 'Akreditasi', 'rute' => 'akreditasi.index', 'aktif' => ['akreditasi.*']];
        $menuPmb[] = ['label' => 'SPMI', 'rute' => 'spmi.index', 'aktif' => ['spmi.*']];
        $menuPmb[] = ['label' => 'AMI', 'rute' => 'ami.index', 'aktif' => ['ami.*']];
    } else {
        $menuPmb[] = ['label' => 'Akreditasi', 'rute' => 'akreditasi.index', 'aktif' => ['akreditasi.index']];
    }
@endphp
<!DOCTYPE html>
<html lang="id" data-tema="{{ $temaAktif['kunci'] }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Dasbor') &middot; {{ $sistem->nama_institusi }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.tema')
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 antialiased">
<a href="#konten-utama" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-indigo-600 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
    Lewati ke konten
</a>

<div class="min-h-screen lg:flex">
    <div id="menu-latar" class="app-backdrop fixed inset-0 z-30 hidden bg-slate-900/50 backdrop-blur-[1px] lg:hidden" data-menu-close></div>

    <aside id="menu-samping" aria-label="Menu utama"
           class="app-sidebar fixed inset-y-0 left-0 z-40 flex w-72 max-w-[85vw] -translate-x-full flex-col border-r border-slate-200 bg-white text-slate-800 shadow-2xl lg:sticky lg:top-0 lg:z-auto lg:h-screen lg:w-64 lg:max-w-none lg:translate-x-0 lg:shadow-none">
        <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
            <div class="flex min-w-0 items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-sm font-bold text-white shadow-sm">{{ $sistem->inisial }}</span>
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold leading-tight text-slate-900">{{ $sistem->nama_institusi }}</p>
                    <p class="text-xs text-slate-500">Sistem Informasi Akademik</p>
                </div>
            </div>
            <button type="button" data-menu-close aria-label="Tutup menu"
                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-100 lg:hidden">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/>
                </svg>
            </button>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4 text-sm">
            <a href="{{ route('dashboard') }}"
               class="block rounded-xl px-3 py-2.5 {{ request()->routeIs('dashboard') ? 'bg-indigo-600 font-semibold text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                Dasbor
            </a>

            @if ($pengguna->bisaMelihatMasterData())
                <p class="px-3 pb-1 pt-4 text-[0.68rem] font-semibold uppercase tracking-[0.14em] text-slate-500">Master Data</p>

                @foreach ($menuMaster as $menu)
                    <a href="{{ route($menu['rute']) }}"
                       class="block rounded-xl px-3 py-2.5 {{ request()->routeIs($menu['aktif']) ? 'bg-indigo-600 font-semibold text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                        {{ $menu['label'] }}
                    </a>
                @endforeach
            @endif

            @if ($menuSiakad !== [])
                <p class="px-3 pb-1 pt-4 text-[0.68rem] font-semibold uppercase tracking-[0.14em] text-slate-500">SIAKAD</p>

                @foreach ($menuSiakad as $menu)
                    <a href="{{ route($menu['rute']) }}"
                       class="block rounded-xl px-3 py-2.5 {{ request()->routeIs($menu['aktif']) ? 'bg-indigo-600 font-semibold text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                        {{ $menu['label'] }}
                    </a>
                @endforeach
            @endif

            @if ($menuSdm !== [])
                <p class="px-3 pb-1 pt-4 text-[0.68rem] font-semibold uppercase tracking-[0.14em] text-slate-500">SDM</p>

                @foreach ($menuSdm as $menu)
                    <a href="{{ route($menu['rute']) }}"
                       class="block rounded-xl px-3 py-2.5 {{ request()->routeIs($menu['aktif']) ? 'bg-indigo-600 font-semibold text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                        {{ $menu['label'] }}
                    </a>
                @endforeach
            @endif

            @if ($menuPenunjang !== [])
                <p class="px-3 pb-1 pt-4 text-[0.68rem] font-semibold uppercase tracking-[0.14em] text-slate-500">PENUNJANG</p>

                @foreach ($menuPenunjang as $menu)
                    <a href="{{ route($menu['rute']) }}"
                       class="block rounded-xl px-3 py-2.5 {{ request()->routeIs($menu['aktif']) ? 'bg-indigo-600 font-semibold text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                        {{ $menu['label'] }}
                    </a>
                @endforeach
            @endif

            @if ($menuKeuangan !== [])
                <p class="px-3 pb-1 pt-4 text-[0.68rem] font-semibold uppercase tracking-[0.14em] text-slate-500">KEUANGAN</p>

                @foreach ($menuKeuangan as $menu)
                    <a href="{{ route($menu['rute']) }}"
                       class="block rounded-xl px-3 py-2.5 {{ request()->routeIs($menu['aktif']) ? 'bg-indigo-600 font-semibold text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                        {{ $menu['label'] }}
                    </a>
                @endforeach
            @endif

            @if ($menuPmb !== [])
                <p class="px-3 pb-1 pt-4 text-[0.68rem] font-semibold uppercase tracking-[0.14em] text-slate-500">PMB &amp; AKREDITASI</p>

                @foreach ($menuPmb as $menu)
                    <a href="{{ route($menu['rute']) }}"
                       class="block rounded-xl px-3 py-2.5 {{ request()->routeIs($menu['aktif']) ? 'bg-indigo-600 font-semibold text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                        {{ $menu['label'] }}
                    </a>
                @endforeach
            @endif

            <p class="px-3 pb-1 pt-4 text-[0.68rem] font-semibold uppercase tracking-[0.14em] text-slate-500">Akun</p>
            <a href="{{ route('password.edit') }}"
               class="block rounded-xl px-3 py-2.5 {{ request()->routeIs('password.*') ? 'bg-indigo-600 font-semibold text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                Ubah Kata Sandi
            </a>
            @if ($pengguna->hasRole('super_admin'))
                <a href="{{ route('pengaturan-sistem.edit') }}"
                   class="block rounded-xl px-3 py-2.5 {{ request()->routeIs('pengaturan-sistem.*') ? 'bg-indigo-600 font-semibold text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                    Pengaturan Sistem
                </a>
                <a href="{{ route('konten-website.edit') }}"
                   class="block rounded-xl px-3 py-2.5 {{ request()->routeIs('konten-website.*') ? 'bg-indigo-600 font-semibold text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                    Konten Website
                </a>
                <a href="{{ route('backup.index') }}"
                   class="block rounded-xl px-3 py-2.5 {{ request()->routeIs('backup.*') ? 'bg-indigo-600 font-semibold text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                    Backup Database
                </a>
                <a href="{{ route('feeder.index') }}"
                   class="block rounded-xl px-3 py-2.5 {{ request()->routeIs('feeder.*') ? 'bg-indigo-600 font-semibold text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                    Sinkron PDDIKTI
                </a>
            @endif
        </nav>

        <div class="border-t border-slate-200 px-5 py-4 text-xs">
            <p class="truncate font-semibold text-slate-800">{{ $pengguna->name }}</p>
            <p class="truncate text-slate-500">{{ $pengguna->label_peran }}</p>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="app-topbar sticky top-0 z-20 border-b border-slate-200 bg-white/95 backdrop-blur">
            <div class="flex items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
                <div class="flex min-w-0 items-center gap-3">
                    <button type="button" id="tombol-menu" data-menu-toggle aria-controls="menu-samping" aria-expanded="false" aria-label="Buka menu"
                            class="inline-flex h-10 shrink-0 items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-200 lg:hidden">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h16M4 17h16"/>
                        </svg>
                        <span>Menu</span>
                    </button>
                    <div class="min-w-0">
                        <p class="text-[0.68rem] font-medium uppercase tracking-[0.14em] text-slate-500">{{ $sistem->label_jenis }}</p>
                        <h1 class="truncate text-base font-semibold text-slate-900 sm:text-lg">@yield('judul', 'Dasbor')</h1>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-2 text-sm sm:gap-3">
                    <div class="hidden text-right sm:block">
                        <p class="max-w-[12rem] truncate font-semibold text-slate-800">{{ $pengguna->name }}</p>
                        <p class="text-xs text-slate-500">{{ $pengguna->label_peran }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="rounded-xl border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-200">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <main id="konten-utama" class="flex-1 px-4 py-5 sm:px-6 sm:py-6 lg:px-8 lg:py-8">
            @if (session('sukses'))
                <div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('sukses') }}
                </div>
            @endif

            @if (session('gagal'))
                <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    {{ session('gagal') }}
                </div>
            @endif

            @yield('konten')
        </main>

        <footer class="border-t border-slate-200 bg-white/60 px-4 py-4 text-xs text-slate-500 sm:px-6 lg:px-8">
            {{ $sistem->nama_institusi }} &middot; Zona waktu Asia/Jakarta
        </footer>
    </div>
</div>
</body>
</html>
