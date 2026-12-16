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
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Dasbor') &middot; {{ $sistem->nama_institusi }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 antialiased">
<div class="flex min-h-screen">
    <aside class="hidden w-64 shrink-0 flex-col bg-slate-900 text-slate-100 lg:flex">
        <div class="flex items-center gap-3 border-b border-slate-800 px-5 py-5">
            <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-500 font-bold text-white">EK</span>
            <div>
                <p class="text-sm font-semibold leading-tight">{{ $sistem->nama_institusi }}</p>
                <p class="text-xs text-slate-400">Sistem Informasi Akademik</p>
            </div>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4 text-sm">
            <a href="{{ route('dashboard') }}"
               class="block rounded-lg px-3 py-2 {{ request()->routeIs('dashboard') ? 'bg-indigo-600 font-semibold text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                Dasbor
            </a>

            @if ($pengguna->bisaMelihatMasterData())
                <p class="px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Master Data</p>

                @foreach ($menuMaster as $menu)
                    <a href="{{ route($menu['rute']) }}"
                       class="block rounded-lg px-3 py-2 {{ request()->routeIs($menu['aktif']) ? 'bg-indigo-600 font-semibold text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        {{ $menu['label'] }}
                    </a>
                @endforeach
            @endif

            @if ($menuSiakad !== [])
                <p class="px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-wider text-slate-500">SIAKAD</p>

                @foreach ($menuSiakad as $menu)
                    <a href="{{ route($menu['rute']) }}"
                       class="block rounded-lg px-3 py-2 {{ request()->routeIs($menu['aktif']) ? 'bg-indigo-600 font-semibold text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        {{ $menu['label'] }}
                    </a>
                @endforeach
            @endif

            @if ($menuSdm !== [])
                <p class="px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-wider text-slate-500">SDM</p>

                @foreach ($menuSdm as $menu)
                    <a href="{{ route($menu['rute']) }}"
                       class="block rounded-lg px-3 py-2 {{ request()->routeIs($menu['aktif']) ? 'bg-indigo-600 font-semibold text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        {{ $menu['label'] }}
                    </a>
                @endforeach
            @endif

            @if ($menuPenunjang !== [])
                <p class="px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-wider text-slate-500">PENUNJANG</p>

                @foreach ($menuPenunjang as $menu)
                    <a href="{{ route($menu['rute']) }}"
                       class="block rounded-lg px-3 py-2 {{ request()->routeIs($menu['aktif']) ? 'bg-indigo-600 font-semibold text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        {{ $menu['label'] }}
                    </a>
                @endforeach
            @endif

            @if ($menuKeuangan !== [])
                <p class="px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-wider text-slate-500">KEUANGAN</p>

                @foreach ($menuKeuangan as $menu)
                    <a href="{{ route($menu['rute']) }}"
                       class="block rounded-lg px-3 py-2 {{ request()->routeIs($menu['aktif']) ? 'bg-indigo-600 font-semibold text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        {{ $menu['label'] }}
                    </a>
                @endforeach
            @endif

            @if ($menuPmb !== [])
                <p class="px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-wider text-slate-500">PMB &amp; AKREDITASI</p>

                @foreach ($menuPmb as $menu)
                    <a href="{{ route($menu['rute']) }}"
                       class="block rounded-lg px-3 py-2 {{ request()->routeIs($menu['aktif']) ? 'bg-indigo-600 font-semibold text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        {{ $menu['label'] }}
                    </a>
                @endforeach
            @endif

            <p class="px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Akun</p>
            <a href="{{ route('password.edit') }}"
               class="block rounded-lg px-3 py-2 {{ request()->routeIs('password.*') ? 'bg-indigo-600 font-semibold text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                Ubah Kata Sandi
            </a>
            @if ($pengguna->hasRole('super_admin'))
                <a href="{{ route('pengaturan-sistem.edit') }}"
                   class="block rounded-lg px-3 py-2 {{ request()->routeIs('pengaturan-sistem.*') ? 'bg-indigo-600 font-semibold text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    Pengaturan Sistem
                </a>
                <a href="{{ route('konten-website.edit') }}"
                   class="block rounded-lg px-3 py-2 {{ request()->routeIs('konten-website.*') ? 'bg-indigo-600 font-semibold text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    Konten Website
                </a>
                <a href="{{ route('backup.index') }}"
                   class="block rounded-lg px-3 py-2 {{ request()->routeIs('backup.*') ? 'bg-indigo-600 font-semibold text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    Backup Database
                </a>
            @endif
        </nav>

        <div class="border-t border-slate-800 px-5 py-4 text-xs text-slate-400">
            <p class="font-semibold text-slate-200">{{ $pengguna->name }}</p>
            <p>{{ $pengguna->label_peran }}</p>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="border-b border-slate-200 bg-white">
            <div class="flex items-center justify-between gap-4 px-4 py-4 lg:px-8">
                <div class="min-w-0">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $sistem->label_jenis }}</p>
                    <h1 class="truncate text-lg font-semibold text-slate-900">@yield('judul', 'Dasbor')</h1>
                </div>

                <div class="flex items-center gap-3 text-sm">
                    <div class="hidden text-right sm:block">
                        <p class="font-semibold text-slate-800">{{ $pengguna->name }}</p>
                        <p class="text-xs text-slate-500">{{ $pengguna->label_peran }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>

            @if ($pengguna->bisaMelihatMasterData() || $menuSiakad !== [] || $menuKeuangan !== [] || $menuSdm !== [] || $menuPenunjang !== [] || $menuPmb !== [])
                <nav class="flex gap-1 overflow-x-auto border-t border-slate-100 px-4 py-2 text-sm lg:hidden">
                    <a href="{{ route('dashboard') }}" class="whitespace-nowrap rounded-lg px-3 py-1.5 {{ request()->routeIs('dashboard') ? 'bg-indigo-600 text-white' : 'text-slate-600' }}">Dasbor</a>
                    @foreach (array_merge($menuSiakad, $menuKeuangan, $menuSdm, $menuPenunjang, $menuPmb, $pengguna->bisaMelihatMasterData() ? $menuMaster : []) as $menu)
                        <a href="{{ route($menu['rute']) }}" class="whitespace-nowrap rounded-lg px-3 py-1.5 {{ request()->routeIs($menu['aktif']) ? 'bg-indigo-600 text-white' : 'text-slate-600' }}">
                            {{ $menu['label'] }}
                        </a>
                    @endforeach
                </nav>
            @endif
        </header>

        <main class="flex-1 px-4 py-6 lg:px-8">
            @if (session('sukses'))
                <div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('sukses') }}
                </div>
            @endif

            @if (session('gagal'))
                <div class="mb-5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    {{ session('gagal') }}
                </div>
            @endif

            @yield('konten')
        </main>

        <footer class="border-t border-slate-200 px-4 py-4 text-xs text-slate-500 lg:px-8">
            {{ $sistem->nama_institusi }} &middot; Zona waktu Asia/Jakarta
        </footer>
    </div>
</div>
</body>
</html>
