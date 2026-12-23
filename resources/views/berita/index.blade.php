@php
    $temaAktif = \App\Models\PengaturanSistem::temaAktif($sistem);
@endphp
<!DOCTYPE html>
<html lang="id" data-tema="{{ $temaAktif['kunci'] }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Berita &amp; Agenda &middot; {{ $sistem->nama_institusi }}</title>
    <meta name="description" content="Arsip berita dan agenda kegiatan {{ $sistem->nama_institusi }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.tema')
</head>
<body class="compro-shell flex min-h-screen flex-col antialiased">
    @include('partials.compro-nav')

    <main class="flex-1">
        <section class="compro-hero border-b py-12 sm:py-16" style="border-color: var(--tema-garis);">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <p class="text-xs font-semibold uppercase tracking-[0.18em]" style="color: var(--tema-utama);">
                    Warta Kampus
                </p>
                <h1 class="font-editorial mt-2 text-3xl font-bold tracking-tight sm:text-5xl" style="color: var(--tema-judul);">
                    Berita &amp; Agenda
                </h1>
                <p class="mt-3 max-w-2xl text-sm leading-relaxed sm:text-base" style="color: var(--tema-teks-lembut);">
                    Kabar terbaru, kegiatan akademik, dan agenda mendatang di lingkungan {{ $sistem->nama_institusi }}.
                </p>

                <div class="mt-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('berita.index', array_filter(['q' => $cari])) }}"
                           class="compro-filter-pill rounded-full px-4 py-1.5 text-xs font-semibold {{ $tipeAktif === '' ? 'is-active' : '' }}">
                            Semua
                        </a>
                        <a href="{{ route('berita.index', array_filter(['tipe' => 'berita', 'q' => $cari])) }}"
                           class="compro-filter-pill rounded-full px-4 py-1.5 text-xs font-semibold {{ $tipeAktif === 'berita' ? 'is-active' : '' }}">
                            Berita
                        </a>
                        <a href="{{ route('berita.index', array_filter(['tipe' => 'agenda', 'q' => $cari])) }}"
                           class="compro-filter-pill rounded-full px-4 py-1.5 text-xs font-semibold {{ $tipeAktif === 'agenda' ? 'is-active' : '' }}">
                            Agenda
                        </a>
                    </div>

                    <form method="GET" action="{{ route('berita.index') }}" class="flex w-full gap-2 sm:w-auto">
                        @if ($tipeAktif !== '')
                            <input type="hidden" name="tipe" value="{{ $tipeAktif }}">
                        @endif
                        <input type="search" name="q" value="{{ $cari }}" placeholder="Cari judul berita atau agenda..."
                               class="w-full rounded-xl border px-3.5 py-2 text-sm sm:w-72"
                               style="border-color: var(--tema-garis-kuat); background-color: var(--tema-permukaan);">
                        <button type="submit" class="compro-btn-primary shrink-0 rounded-xl px-4 py-2 text-sm font-semibold">
                            Cari
                        </button>
                    </form>
                </div>
            </div>
        </section>

        <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 lg:py-16">
            @if ($artikel instanceof \Illuminate\Contracts\Pagination\Paginator && $artikel->isNotEmpty())
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($artikel as $item)
                        <article class="compro-card group flex flex-col overflow-hidden rounded-2xl">
                            <a href="{{ route('berita.show', $item->slug) }}" class="block aspect-[16/10] overflow-hidden border-b" style="border-color: var(--tema-garis);">
                                @if ($item->gambar_url)
                                    <img src="{{ $item->gambar_url }}" alt="{{ $item->judul }}" loading="lazy"
                                         class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                                @else
                                    <div class="compro-media-poster relative flex h-full w-full flex-col justify-between overflow-hidden p-5 text-white">
                                        <svg viewBox="0 0 240 160" fill="none" class="pointer-events-none absolute -bottom-6 -right-4 h-36 w-52 opacity-15" aria-hidden="true">
                                            <circle cx="170" cy="110" r="90" stroke="currentColor" stroke-width="1"/>
                                            <circle cx="170" cy="110" r="55" stroke="currentColor" stroke-width="1"/>
                                            <path d="M20 110H220M170 10V150" stroke="currentColor" stroke-width="0.75"/>
                                        </svg>
                                        <span class="relative self-start rounded-full border border-white/25 bg-white/10 px-2.5 py-0.5 text-[0.65rem] font-semibold uppercase tracking-wider">
                                            {{ $item->label_tipe }}
                                        </span>
                                        <div class="relative flex items-end justify-between">
                                            <span class="font-editorial text-2xl font-bold tracking-tight text-white/90">
                                                {{ ($item->tanggal_acara ?? $item->tanggal_publikasi)?->format('d') }}
                                                <span class="text-sm font-normal uppercase tracking-widest text-white/70">
                                                    {{ ($item->tanggal_acara ?? $item->tanggal_publikasi)?->translatedFormat('M Y') }}
                                                </span>
                                            </span>
                                            <span class="h-2 w-2 rounded-full" style="background-color: var(--tema-emas);"></span>
                                        </div>
                                    </div>
                                @endif
                            </a>

                            <div class="flex flex-1 flex-col p-5">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="rounded-full px-2.5 py-0.5 font-semibold"
                                          style="background-color: var(--tema-utama-lembut); color: var(--tema-utama-gelap);">
                                        {{ $item->label_tipe }}
                                    </span>
                                    <time datetime="{{ $item->tanggal_publikasi?->toDateString() }}" style="color: var(--tema-teks-redup);">
                                        {{ $item->tanggal_publikasi?->translatedFormat('d M Y') ?? $item->tanggal_publikasi?->format('d/m/Y') }}
                                    </time>
                                </div>

                                <h2 class="font-editorial mt-3 text-xl font-bold leading-snug" style="color: var(--tema-judul);">
                                    <a href="{{ route('berita.show', $item->slug) }}" class="hover:underline hover:underline-offset-4">
                                        {{ $item->judul }}
                                    </a>
                                </h2>

                                <p class="mt-2.5 flex-1 text-sm leading-relaxed" style="color: var(--tema-teks-lembut);">
                                    {{ $item->ringkasan_tampil }}
                                </p>

                                @if ($item->tipe === 'agenda' && ($item->tanggal_acara || $item->lokasi))
                                    <p class="mt-4 border-t pt-3 text-xs" style="border-color: var(--tema-garis); color: var(--tema-teks-lembut);">
                                        {{ collect([$item->tanggal_acara?->translatedFormat('d F Y'), $item->waktu_acara, $item->lokasi])->filter()->implode(' · ') }}
                                    </p>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="mt-10">
                    {{ $artikel->links() }}
                </div>
            @else
                <div class="rounded-2xl border p-12 text-center"
                     style="border-color: var(--tema-garis); background-color: var(--tema-permukaan);">
                    <p class="font-editorial text-xl font-bold" style="color: var(--tema-judul);">Belum ada publikasi yang ditemukan</p>
                    <p class="mt-2 text-sm" style="color: var(--tema-teks-lembut);">Coba ubah filter atau kata kunci pencarian Anda.</p>
                    <a href="{{ route('beranda') }}" class="compro-btn-outline mt-6 inline-flex rounded-xl px-4 py-2 text-sm font-semibold">
                        Kembali ke Beranda
                    </a>
                </div>
            @endif
        </section>
    </main>

    @include('partials.compro-footer')
</body>
</html>
