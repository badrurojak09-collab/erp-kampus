@php
    $temaAktif = \App\Models\PengaturanSistem::temaAktif($sistem);
@endphp
<!DOCTYPE html>
<html lang="id" data-tema="{{ $temaAktif['kunci'] }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $artikel->judul }} &middot; {{ $sistem->nama_institusi }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit($artikel->ringkasan_tampil, 160) }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.tema')
</head>
<body class="compro-shell flex min-h-screen flex-col antialiased">
    @include('partials.compro-nav')

    <main class="flex-1">
        <article class="py-12 sm:py-16">
            <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
                <a href="{{ route('berita.index', ['tipe' => $artikel->tipe]) }}"
                   class="inline-flex items-center gap-1.5 text-sm font-semibold hover:underline hover:underline-offset-4"
                   style="color: var(--tema-utama);">
                    <span aria-hidden="true">&larr;</span>
                    <span>Kembali ke Daftar {{ $artikel->label_tipe }}</span>
                </a>

                <header class="mt-6">
                    <div class="flex flex-wrap items-center gap-3 text-xs">
                        <span class="rounded-full px-3 py-1 font-semibold"
                              style="background-color: var(--tema-utama-lembut); color: var(--tema-utama-gelap);">
                            {{ $artikel->label_tipe }}
                        </span>
                        <time datetime="{{ $artikel->tanggal_publikasi?->toDateString() }}" style="color: var(--tema-teks-redup);">
                            Diterbitkan {{ $artikel->tanggal_publikasi?->translatedFormat('d F Y') ?? $artikel->tanggal_publikasi?->format('d/m/Y') }}
                        </time>
                        @if ($artikel->penulis)
                            <span style="color: var(--tema-teks-redup);">&middot; {{ $artikel->penulis->name }}</span>
                        @endif
                    </div>

                    <h1 class="font-editorial mt-4 text-3xl font-bold leading-tight tracking-tight sm:text-4xl lg:text-5xl"
                        style="color: var(--tema-judul);">
                        {{ $artikel->judul }}
                    </h1>

                    @if ($artikel->ringkasan)
                        <p class="mt-5 text-base leading-relaxed sm:text-lg" style="color: var(--tema-teks-lembut);">
                            {{ $artikel->ringkasan }}
                        </p>
                    @endif
                </header>

                @if ($artikel->tipe === 'agenda' && ($artikel->tanggal_acara || $artikel->waktu_acara || $artikel->lokasi))
                    <div class="mt-8 grid gap-4 rounded-2xl border p-5 sm:grid-cols-3"
                         style="border-color: var(--tema-utama-garis); background-color: var(--tema-utama-paling-lembut);">
                        <div>
                            <p class="text-[0.68rem] font-semibold uppercase tracking-[0.14em]" style="color: var(--tema-utama);">Tanggal Acara</p>
                            <p class="mt-1 text-sm font-semibold" style="color: var(--tema-judul);">
                                {{ $artikel->tanggal_acara?->translatedFormat('d F Y') ?? '-' }}
                            </p>
                        </div>
                        <div>
                            <p class="text-[0.68rem] font-semibold uppercase tracking-[0.14em]" style="color: var(--tema-utama);">Waktu</p>
                            <p class="mt-1 text-sm font-semibold" style="color: var(--tema-judul);">{{ $artikel->waktu_acara ?: '-' }}</p>
                        </div>
                        <div>
                            <p class="text-[0.68rem] font-semibold uppercase tracking-[0.14em]" style="color: var(--tema-utama);">Lokasi</p>
                            <p class="mt-1 text-sm font-semibold" style="color: var(--tema-judul);">{{ $artikel->lokasi ?: '-' }}</p>
                        </div>
                    </div>
                @endif

                @if ($artikel->gambar_url)
                    <figure class="mt-8 overflow-hidden rounded-2xl border shadow-sm" style="border-color: var(--tema-garis);">
                        <img src="{{ $artikel->gambar_url }}" alt="{{ $artikel->judul }}" class="aspect-[16/9] w-full object-cover">
                    </figure>
                @endif

                <div class="mt-10 rounded-2xl border p-6 sm:p-10"
                     style="border-color: var(--tema-garis); background-color: var(--tema-permukaan);">
                    <div class="space-y-5 whitespace-pre-line text-base leading-[1.9]" style="color: var(--tema-teks);">
                        {{ $artikel->isi }}
                    </div>
                </div>
            </div>
        </article>

        @if ($terkait->isNotEmpty())
            <section class="border-t py-14" style="border-color: var(--tema-garis); background-color: var(--tema-latar-lembut);">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <h2 class="font-editorial text-2xl font-bold" style="color: var(--tema-judul);">
                        {{ $artikel->label_tipe }} Lainnya
                    </h2>
                    <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($terkait as $item)
                            <a href="{{ route('berita.show', $item->slug) }}" class="compro-card flex flex-col rounded-2xl p-5">
                                <time datetime="{{ $item->tanggal_publikasi?->toDateString() }}" class="text-xs" style="color: var(--tema-teks-redup);">
                                    {{ $item->tanggal_publikasi?->translatedFormat('d F Y') ?? $item->tanggal_publikasi?->format('d/m/Y') }}
                                </time>
                                <h3 class="font-editorial mt-2 text-lg font-bold leading-snug" style="color: var(--tema-judul);">
                                    {{ $item->judul }}
                                </h3>
                                <p class="mt-2 line-clamp-2 text-sm" style="color: var(--tema-teks-lembut);">
                                    {{ $item->ringkasan_tampil }}
                                </p>
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif
    </main>

    @include('partials.compro-footer')
</body>
</html>
