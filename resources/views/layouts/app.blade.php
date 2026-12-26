@php
    $pengguna = auth()->user();
    $sistem = \App\Models\PengaturanSistem::aktif();
    $menuModul = \App\Support\MenuNavigasi::untuk($pengguna);
    $modulAktif = \App\Support\MenuNavigasi::aktif($menuModul);
    $temaAktif = \App\Models\PengaturanSistem::temaAktif($sistem);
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

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4 text-sm" aria-label="Navigasi modul">
            @foreach ($menuModul as $modul)
                @if ($modul['langsung'])
                    @php
                        $itemTunggal = $modul['items'][0];
                    @endphp
                    <a href="{{ route($itemTunggal['rute']) }}"
                       class="app-menu-link flex items-center gap-2.5 rounded-xl px-3 py-2.5 {{ request()->routeIs($itemTunggal['aktif']) ? 'bg-indigo-600 font-semibold text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                        @include('partials.menu-ikon', ['ikon' => $modul['ikon']])
                        <span>{{ $itemTunggal['label'] }}</span>
                    </a>
                @else
                    @php
                        $grupAktif = false;
                        foreach ($modul['items'] as $item) {
                            if (request()->routeIs($item['aktif'])) {
                                $grupAktif = true;
                                break;
                            }
                        }
                    @endphp
                    <div class="app-menu-group" data-menu-modul="{{ $modul['kunci'] }}">
                        <button type="button" data-menu-group-toggle aria-controls="menu-grup-{{ $modul['kunci'] }}" aria-expanded="{{ $grupAktif ? 'true' : 'false' }}"
                                class="app-menu-toggle flex w-full items-center gap-2.5 rounded-xl px-3 py-2.5 text-left {{ $grupAktif ? 'bg-indigo-50 font-semibold text-indigo-700' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }}">
                            @include('partials.menu-ikon', ['ikon' => $modul['ikon']])
                            <span class="min-w-0 flex-1 truncate">{{ $modul['label'] }}</span>
                            @if ($modul['segera'])
                                <span class="app-menu-badge">Segera</span>
                            @endif
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="app-menu-chevron h-4 w-4 shrink-0" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                            </svg>
                        </button>
                        <div id="menu-grup-{{ $modul['kunci'] }}" class="app-menu-panel mt-1 space-y-0.5{{ $grupAktif ? '' : ' hidden' }}">
                            @foreach ($modul['items'] as $item)
                                <a href="{{ route($item['rute']) }}"@if (! empty($item['baru_tab'])) target="_blank" rel="noopener"@endif
                                   class="app-menu-link block rounded-xl py-2 pl-10 pr-3 {{ request()->routeIs($item['aktif']) ? 'bg-indigo-600 font-semibold text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                    {{ $item['label'] }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </nav>

        <div class="border-t border-slate-200 px-5 py-4 text-xs">
            <p class="truncate font-semibold text-slate-800">{{ $pengguna?->name }}</p>
            <p class="truncate text-slate-500">{{ $pengguna?->label_peran }}</p>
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
                        <span class="hidden sm:inline">Menu</span>
                    </button>
                    <div class="min-w-0">
                        <p class="truncate text-[0.68rem] font-semibold uppercase tracking-[0.14em] text-slate-500">
                            {{ $modulAktif['label'] ?? $sistem->label_jenis }}
                            <span class="text-slate-400">&middot;</span>
                            <span class="normal-case tracking-normal">{{ $sistem->label_jenis }}</span>
                        </p>
                        <h1 class="line-clamp-2 text-base font-semibold leading-snug tracking-tight text-slate-900 sm:line-clamp-1 sm:text-lg">@yield('judul', 'Dasbor')</h1>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-2 text-sm sm:gap-3">
                    <div class="hidden text-right sm:block">
                        <p class="max-w-[12rem] truncate font-semibold text-slate-800">{{ $pengguna?->name }}</p>
                        <p class="text-xs text-slate-500">{{ $pengguna?->label_peran }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="whitespace-nowrap rounded-xl border border-slate-300 px-2.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-200 sm:px-3">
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

        <footer class="app-footer border-t border-slate-200 bg-white/60 px-4 py-4 text-xs text-slate-500 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span>{{ $sistem->nama_institusi }} &middot; Zona waktu Asia/Jakarta</span>
                <span class="font-medium tracking-wide">PORTAL AKADEMIK</span>
            </div>
        </footer>
    </div>
</div>
</body>
</html>
