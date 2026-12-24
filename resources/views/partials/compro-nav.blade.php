@php
    $diBeranda = request()->routeIs('beranda', 'cms.pratinjau');
    $prefixAnchor = $diBeranda ? '' : route('beranda');
    $navItems = [
        ['label' => 'Program Studi', 'href' => $prefixAnchor.'#prodi'],
        ['label' => 'Profil', 'href' => $prefixAnchor.'#profil'],
        ['label' => 'Fasilitas', 'href' => $prefixAnchor.'#fasilitas'],
        ['label' => 'Berita', 'href' => route('berita.index')],
        ['label' => 'Kontak', 'href' => $prefixAnchor.'#kontak'],
    ];
@endphp

@if (! empty($modePratinjau))
    <div class="border-b px-4 py-2 text-xs" style="background-color: var(--tema-utama-gelap); border-color: color-mix(in srgb, var(--tema-emas) 45%, transparent); color: #fffdf8;">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2">
            <p class="font-medium">
                Mode Pratinjau Landing Page &mdash; hanya terlihat oleh Super Admin.
            </p>
            <div class="flex items-center gap-3">
                <a href="{{ route('cms.pengaturan.edit') }}" class="underline decoration-white/50 underline-offset-4 hover:decoration-white">Atur Hero &amp; Tampilan</a>
                <a href="{{ route('dashboard') }}" class="rounded-full border border-white/25 px-3 py-0.5 hover:bg-white/10">Kembali ke Dasbor</a>
            </div>
        </div>
    </div>
@endif

<header data-compro-nav class="compro-nav sticky top-0 z-30">
    <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
        <a href="{{ route('beranda') }}" class="flex min-w-0 items-center gap-3">
            @if ($sistem->logo_url)
                <img src="{{ $sistem->logo_url }}" alt="Logo {{ $sistem->nama_institusi }}"
                     class="h-10 w-10 shrink-0 rounded-xl border bg-white object-contain p-1 sm:h-11 sm:w-11"
                     style="border-color: var(--tema-garis);">
            @else
                <span class="font-editorial flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-sm font-bold tracking-wider text-white shadow-sm sm:h-11 sm:w-11"
                      style="background: linear-gradient(145deg, var(--tema-utama), var(--tema-utama-gelap));">
                    {{ $sistem->inisial }}
                </span>
            @endif
            <span class="min-w-0">
                <span class="font-editorial block truncate text-sm font-bold leading-tight sm:text-base" style="color: var(--tema-judul);">
                    {{ $sistem->nama_institusi }}
                </span>
                <span class="block truncate text-[0.7rem] font-medium uppercase tracking-[0.14em]" style="color: var(--tema-teks-lembut);">
                    {{ $sistem->label_jenis }}
                </span>
            </span>
        </a>

        <nav class="hidden items-center gap-1 lg:flex" aria-label="Navigasi utama">
            @foreach ($navItems as $item)
                <a href="{{ $item['href'] }}"
                   class="rounded-full px-4 py-2 text-sm font-medium transition-colors hover:bg-indigo-50"
                   style="color: var(--tema-teks);">
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="hidden shrink-0 items-center gap-2.5 lg:flex">
            <a href="{{ route('login') }}"
               class="compro-btn-outline inline-flex items-center rounded-full px-4 py-2 text-sm font-medium">
                Masuk
            </a>
            <a href="{{ route('pmb.publik.create') }}"
               class="compro-btn-primary inline-flex items-center gap-1.5 rounded-full px-4 py-2 text-sm font-medium">
                <span>Daftar PMB</span>
                <svg viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4" aria-hidden="true">
                    <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/>
                </svg>
            </a>
        </div>

        <button type="button" data-compro-drawer-toggle aria-controls="compro-drawer" aria-expanded="false" aria-label="Buka navigasi"
                class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border transition-colors hover:bg-indigo-50 lg:hidden"
                style="border-color: var(--tema-garis-kuat); background-color: var(--tema-permukaan); color: var(--tema-judul);">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h16M4 17h16"/>
            </svg>
        </button>
    </div>
</header>

<div id="compro-drawer-latar" data-compro-drawer-close
     class="fixed inset-0 z-40 hidden bg-slate-950/45 backdrop-blur-[2px] lg:hidden"></div>

<aside id="compro-drawer" aria-label="Menu navigasi mobile" aria-hidden="true" inert
       class="compro-drawer fixed inset-y-0 right-0 z-50 flex w-80 max-w-[88vw] translate-x-full flex-col border-l shadow-2xl lg:hidden"
       style="border-color: var(--tema-garis); background-color: var(--tema-permukaan);">
    <div class="flex items-center justify-between gap-3 border-b px-5 py-4" style="border-color: var(--tema-garis);">
        <div class="min-w-0">
            <p class="font-editorial truncate text-sm font-bold" style="color: var(--tema-judul);">{{ $sistem->nama_institusi }}</p>
            <p class="text-[0.68rem] uppercase tracking-[0.14em]" style="color: var(--tema-teks-lembut);">{{ $sistem->label_jenis }}</p>
        </div>
        <button type="button" data-compro-drawer-close aria-label="Tutup navigasi"
                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border hover:bg-indigo-50"
                style="border-color: var(--tema-garis); color: var(--tema-teks);">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/>
            </svg>
        </button>
    </div>

    <nav class="flex-1 space-y-1 overflow-y-auto px-4 py-5" aria-label="Tautan mobile">
        @foreach ($navItems as $item)
            <a href="{{ $item['href'] }}"
               class="flex items-center justify-between rounded-xl px-4 py-3 text-sm font-medium transition-colors hover:bg-indigo-50"
               style="color: var(--tema-judul);">
                <span>{{ $item['label'] }}</span>
                <svg viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4 opacity-40" aria-hidden="true">
                    <path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 0 1 .02-1.06L11.168 10 7.23 6.29a.75.75 0 1 1 1.04-1.08l4.5 4.25a.75.75 0 0 1 0 1.08l-4.5 4.25a.75.75 0 0 1-1.06-.02Z" clip-rule="evenodd"/>
                </svg>
            </a>
        @endforeach
        <a href="{{ route('opac.index') }}"
           class="flex items-center justify-between rounded-xl px-4 py-3 text-sm font-medium transition-colors hover:bg-indigo-50"
           style="color: var(--tema-judul);">
            <span>Katalog Perpustakaan (OPAC)</span>
            <svg viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4 opacity-40" aria-hidden="true">
                <path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 0 1 .02-1.06L11.168 10 7.23 6.29a.75.75 0 1 1 1.04-1.08l4.5 4.25a.75.75 0 0 1 0 1.08l-4.5 4.25a.75.75 0 0 1-1.06-.02Z" clip-rule="evenodd"/>
            </svg>
        </a>
    </nav>

    <div class="space-y-2.5 border-t p-4" style="border-color: var(--tema-garis); background-color: var(--tema-latar-lembut);">
        <a href="{{ route('pmb.publik.create') }}"
           class="compro-btn-primary flex w-full items-center justify-center rounded-full px-4 py-3 text-sm font-medium">
            Daftar PMB
        </a>
        <a href="{{ route('login') }}"
           class="compro-btn-outline flex w-full items-center justify-center rounded-full px-4 py-2.5 text-sm font-medium">
            Masuk Portal Akademik
        </a>
    </div>
</aside>
