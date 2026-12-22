<!DOCTYPE html>
@php
    $sistem = \App\Models\PengaturanSistem::aktif();
    $temaAktif = \App\Models\PengaturanSistem::temaAktif($sistem);
@endphp
<html lang="id" data-tema="{{ $temaAktif['kunci'] }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'PMB') &middot; {{ $sistem->nama_institusi }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.tema')
    @stack('gaya')
</head>
<body class="public-site-shell min-h-screen bg-slate-100 text-slate-800 antialiased">
    <header class="public-site-header sticky top-0 z-20 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:py-4">
            <a href="{{ request()->routeIs('opac.*') ? route('opac.index') : route('pmb.publik.create') }}" class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-600 font-bold text-white">EK</span>
                <div>
                    <p class="text-sm font-semibold leading-tight text-slate-900">{{ $sistem->nama_institusi }}</p>
                    <p class="text-xs text-slate-500">{{ $sistem->label_jenis }} &middot; {{ request()->routeIs('opac.*') ? 'Katalog Perpustakaan (OPAC)' : 'Penerimaan Mahasiswa Baru' }}</p>
                </div>
            </a>
            <nav class="flex flex-wrap items-center gap-2 text-sm">
                <a href="{{ route('beranda') }}" class="rounded-lg px-3 py-1.5 text-slate-600 hover:bg-slate-100">Beranda</a>
                <a href="{{ route('opac.index') }}"
                   class="rounded-lg px-3 py-1.5 {{ request()->routeIs('opac.*') ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                    OPAC
                </a>
                <a href="{{ route('pmb.publik.create') }}"
                   class="rounded-lg px-3 py-1.5 {{ request()->routeIs('pmb.publik.create') ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                    Pendaftaran
                </a>
                <a href="{{ route('pmb.publik.status') }}"
                   class="rounded-lg px-3 py-1.5 {{ request()->routeIs('pmb.publik.status') ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                    Cek Status
                </a>
                @auth
                    <a href="{{ route('dashboard') }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-slate-700 hover:bg-slate-100">
                        Dasbor
                    </a>
                @else
                    <a href="{{ route('login') }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-slate-700 hover:bg-slate-100">
                        Masuk
                    </a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="public-site-content mx-auto max-w-4xl px-4 py-6 sm:py-8">
        @yield('konten')
    </main>

    <footer class="mx-auto max-w-5xl px-4 pb-8 text-xs text-slate-500">
        &copy; {{ date('Y') }} {{ $sistem->nama_institusi }} &middot; Zona waktu Asia/Jakarta
    </footer>
</body>
</html>
