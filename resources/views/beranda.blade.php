@php
    $temaAktif = \App\Models\PengaturanSistem::temaAktif($sistem);
    $daftarJenjang = $prodi->pluck('jenjang')->filter()->unique()->values();
    $beritaUtama = $berita->first();
    $beritaLainnya = $berita->slice(1);
    $wartaAktif = $cms->tampil_berita || $cms->tampil_pengumuman;
@endphp
<!DOCTYPE html>
<html lang="id" data-tema="{{ $temaAktif['kunci'] }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $sistem->nama_institusi }} &middot; {{ $sistem->label_jenis }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit($heroSubjudul.' - '.$sistem->nama_institusi, 160) }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.tema')
</head>
<body class="compro-shell min-h-screen antialiased">
    @include('partials.compro-nav')

    <main>
        {{-- HERO SECTION --}}
        <section class="compro-hero border-b" style="border-color: var(--tema-garis);">
            <div class="compro-hero-pattern" aria-hidden="true"></div>

            <div class="relative mx-auto grid max-w-7xl items-center gap-12 px-4 py-14 sm:px-6 sm:py-20 lg:grid-cols-12 lg:gap-12 lg:px-8 lg:py-24">
                <div class="lg:col-span-7">
                    <div class="inline-flex items-center gap-2 rounded-2xl border px-3.5 py-1.5 text-xs font-semibold leading-snug tracking-wide sm:rounded-full"
                         style="border-color: var(--tema-utama-garis); background-color: var(--tema-utama-paling-lembut); color: var(--tema-utama-gelap);">
                        <span class="h-2 w-2 shrink-0 rounded-full" style="background-color: {{ $gelombangAktif ? 'var(--tema-emas)' : 'var(--tema-utama)' }};"></span>
                        <span>{{ $heroKicker }}</span>
                    </div>

                    <h1 class="font-editorial mt-6 text-[2.25rem] font-bold leading-[1.08] tracking-tight sm:text-5xl lg:text-[3.75rem]"
                        style="color: var(--tema-judul);">
                        {{ $heroJudul }}
                    </h1>

                    <p class="mt-4 text-sm font-semibold uppercase tracking-[0.14em]" style="color: var(--tema-utama);">
                        {{ $sistem->nama_institusi }} &middot; {{ $sistem->label_jenis }}
                    </p>

                    <p class="mt-5 max-w-2xl text-base leading-relaxed sm:text-lg" style="color: var(--tema-teks-lembut);">
                        {{ $heroSubjudul }}
                    </p>

                    <div class="mt-8 flex flex-wrap items-center gap-3.5">
                        <a href="{{ $ctaPrimerUrl }}"
                           class="compro-btn-primary inline-flex items-center gap-2 rounded-xl px-6 py-3.5 text-sm font-semibold">
                            <span>{{ $ctaPrimerLabel }}</span>
                            <svg viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4" aria-hidden="true">
                                <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/>
                            </svg>
                        </a>
                        <a href="{{ $ctaSekunderUrl }}"
                           class="compro-btn-outline inline-flex items-center gap-2 rounded-xl px-6 py-3.5 text-sm font-semibold">
                            {{ $ctaSekunderLabel }}
                        </a>
                    </div>

                    <div class="mt-10 flex flex-wrap items-center gap-x-8 gap-y-3 border-t pt-6 text-xs sm:text-sm" style="border-color: var(--tema-garis);">
                        @if ($akreditasiInstitusi?->peringkat)
                            <div>
                                <span class="block text-[0.68rem] font-semibold uppercase tracking-[0.14em]" style="color: var(--tema-teks-redup);">Akreditasi Institusi</span>
                                <span class="font-semibold" style="color: var(--tema-judul);">
                                    {{ $akreditasiInstitusi->peringkat }}
                                    @if ($akreditasiInstitusi->lembaga)
                                        <span class="font-normal" style="color: var(--tema-teks-lembut);">({{ $akreditasiInstitusi->lembaga }})</span>
                                    @endif
                                </span>
                            </div>
                        @endif

                        @if ($gelombangAktif)
                            <div>
                                <span class="block text-[0.68rem] font-semibold uppercase tracking-[0.14em]" style="color: var(--tema-teks-redup);">Jadwal PMB</span>
                                <span class="font-semibold" style="color: var(--tema-judul);">
                                    Ditutup {{ $gelombangAktif->tanggal_tutup?->translatedFormat('d F Y') ?? $gelombangAktif->tanggal_tutup?->format('d/m/Y') }}
                                </span>
                            </div>
                        @endif

                        <div>
                            <span class="block text-[0.68rem] font-semibold uppercase tracking-[0.14em]" style="color: var(--tema-teks-redup);">Layanan Publik</span>
                            <a href="{{ route('opac.index') }}" class="font-semibold underline underline-offset-4 transition-colors" style="color: var(--tema-utama); text-decoration-color: var(--tema-utama-garis);">
                                Katalog Perpustakaan
                            </a>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-5">
                    <div class="relative mx-auto max-w-lg lg:max-w-none">
                        <div class="pointer-events-none absolute -bottom-3 -right-3 hidden h-full w-full rounded-[2rem] border sm:block"
                             style="border-color: color-mix(in srgb, var(--tema-emas) 55%, transparent);" aria-hidden="true"></div>

                        <div class="relative overflow-hidden rounded-[1.75rem] border shadow-2xl"
                             style="border-color: var(--tema-garis); box-shadow: 0 32px 64px -36px var(--tema-utama-gelap);">
                            @if ($heroGambarUrl)
                                <div class="aspect-[4/3] w-full bg-slate-200 lg:aspect-[5/6]">
                                    <img src="{{ $heroGambarUrl }}" alt="Suasana {{ $sistem->nama_institusi }}"
                                         class="h-full w-full object-cover" fetchpriority="high">
                                </div>
                            @else
                                <div class="compro-media-poster relative flex aspect-[4/3] flex-col justify-between p-7 text-white sm:p-9 lg:aspect-[5/6]">
                                    <svg viewBox="0 0 400 400" fill="none" class="pointer-events-none absolute -right-14 -top-12 h-72 w-72 opacity-15" aria-hidden="true">
                                        <circle cx="200" cy="200" r="180" stroke="currentColor" stroke-width="1"/>
                                        <circle cx="200" cy="200" r="130" stroke="currentColor" stroke-width="1"/>
                                        <path d="M200 20V380M20 200H380" stroke="currentColor" stroke-width="0.75"/>
                                        <rect x="115" y="115" width="170" height="170" stroke="currentColor" stroke-width="1" transform="rotate(45 200 200)"/>
                                    </svg>

                                    <div class="relative flex items-center justify-between">
                                        <span class="rounded-full border border-white/25 bg-white/10 px-3 py-1 text-[0.68rem] font-semibold uppercase tracking-[0.16em] text-white/90">
                                            Est. Kampus Digital
                                        </span>
                                        <span class="h-2.5 w-2.5 rounded-full" style="background-color: var(--tema-emas);"></span>
                                    </div>

                                    <div class="relative my-auto py-6 text-center">
                                        @if ($sistem->logo_url)
                                            <img src="{{ $sistem->logo_url }}" alt="Logo {{ $sistem->nama_institusi }}"
                                                 class="mx-auto h-20 w-20 rounded-2xl bg-white object-contain p-2.5 shadow-lg sm:h-24 sm:w-24">
                                        @else
                                            <div class="font-editorial mx-auto flex h-20 w-20 items-center justify-center rounded-2xl border border-white/25 bg-white/10 text-3xl font-bold tracking-wider backdrop-blur-sm sm:h-24 sm:w-24 sm:text-4xl">
                                                {{ $sistem->inisial }}
                                            </div>
                                        @endif

                                        <p class="font-editorial mt-5 text-2xl font-bold leading-snug text-white sm:text-3xl">
                                            {{ $sistem->nama_institusi }}
                                        </p>
                                        <p class="mt-2 text-xs uppercase tracking-[0.2em] text-white/75">
                                            {{ $sistem->label_jenis }}
                                        </p>
                                    </div>

                                    <div class="relative border-t border-white/20 pt-4 text-xs text-white/80">
                                        <p class="line-clamp-2 italic leading-relaxed">&ldquo;{{ $sistem->tagline_tampil }}&rdquo;</p>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- STATISTIK / CAPAIAN KAMPUS --}}
        @if ($statistik !== [])
            @php
                $gridStatistik = match (min(4, max(1, count($statistik)))) {
                    1 => 'sm:grid-cols-1',
                    2 => 'sm:grid-cols-2',
                    3 => 'sm:grid-cols-3',
                    default => 'sm:grid-cols-2 lg:grid-cols-4',
                };
            @endphp
            <section class="compro-band-dark" aria-label="Statistik dan capaian kampus">
                <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-12">
                    <div class="grid gap-8 {{ $gridStatistik }} lg:gap-0 lg:divide-x lg:divide-white/15">
                        @foreach ($statistik as $item)
                            <div class="compro-reveal text-center lg:px-6">
                                <p class="font-editorial text-3xl font-bold tabular-nums tracking-tight text-white sm:text-4xl">
                                    {{ $item['nilai'] }}<span style="color: var(--tema-emas);">{{ $item['suffix'] }}</span>
                                </p>
                                <p class="mt-2 text-xs font-semibold uppercase tracking-[0.16em] text-white/90">
                                    {{ $item['label'] }}
                                </p>
                                @if (! empty($item['keterangan']))
                                    <p class="mt-1 text-xs text-white/65">{{ $item['keterangan'] }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- PROGRAM STUDI (& FAKULTAS BILA ADA) --}}
        @if ($cms->tampil_prodi)
            <section id="prodi" class="scroll-mt-20 py-16 sm:py-20 lg:py-24" style="background-color: var(--tema-latar);">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
                        <div class="max-w-2xl">
                            <p class="text-xs font-semibold uppercase tracking-[0.18em]" style="color: var(--tema-utama);">
                                Akademik
                            </p>
                            <h2 class="font-editorial mt-2 text-3xl font-bold tracking-tight sm:text-4xl" style="color: var(--tema-judul);">
                                @if ($adaFakultas)
                                    Fakultas &amp; Program Studi
                                @else
                                    Program Studi
                                @endif
                            </h2>
                            <div class="compro-accent-rule mt-4"></div>
                            <p class="mt-4 text-sm leading-relaxed sm:text-base" style="color: var(--tema-teks-lembut);">
                                Pilihan pendidikan tinggi terakreditasi yang dirancang untuk mengasah kompetensi keilmuan, kepemimpinan, dan kesiapan karier lulusan {{ $sistem->nama_institusi }}.
                            </p>
                        </div>

                        @if ($daftarJenjang->count() > 1)
                            <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter jenjang program studi">
                                <button type="button" data-prodi-filter="semua" aria-pressed="true"
                                        class="compro-filter-pill is-active rounded-full px-4 py-1.5 text-xs font-semibold">
                                    Semua Jenjang
                                </button>
                                @foreach ($daftarJenjang as $jenjang)
                                    <button type="button" data-prodi-filter="{{ $jenjang }}" aria-pressed="false"
                                            class="compro-filter-pill rounded-full px-4 py-1.5 text-xs font-semibold">
                                        {{ $jenjang }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    @if ($prodi->isNotEmpty())
                        <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($prodi as $item)
                                <article data-prodi-card data-jenjang="{{ $item['jenjang'] }}"
                                         class="compro-card compro-reveal group flex flex-col overflow-hidden rounded-2xl">
                                    @if ($item['gambar_url'])
                                        <div class="aspect-[16/9] overflow-hidden border-b" style="border-color: var(--tema-garis);">
                                            <img src="{{ $item['gambar_url'] }}" alt="{{ $item['nama'] }}" loading="lazy"
                                                 class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                                        </div>
                                    @else
                                        <div class="h-1.5 w-full" style="background: linear-gradient(90deg, var(--tema-utama), {{ $item['is_unggulan'] ? 'var(--tema-emas)' : 'var(--tema-utama-garis)' }});"></div>
                                    @endif

                                    <div class="flex flex-1 flex-col p-6">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                                  style="background-color: var(--tema-utama-lembut); color: var(--tema-utama-gelap);">
                                                {{ $item['jenjang'] }}
                                            </span>
                                            @if ($item['is_unggulan'])
                                                <span class="rounded-full border px-2.5 py-0.5 text-[0.7rem] font-semibold"
                                                      style="border-color: color-mix(in srgb, var(--tema-emas) 55%, transparent); color: var(--tema-judul); background-color: var(--tema-latar-lembut);">
                                                    Unggulan
                                                </span>
                                            @endif
                                            @if ($item['akreditasi'])
                                                <span class="ml-auto text-[0.72rem] font-semibold" style="color: var(--tema-utama);">
                                                    Akreditasi {{ $item['akreditasi'] }}
                                                </span>
                                            @endif
                                        </div>

                                        <h3 class="font-editorial mt-4 text-xl font-bold leading-snug" style="color: var(--tema-judul);">
                                            {{ $item['nama'] }}
                                        </h3>

                                        @if ($adaFakultas && $item['fakultas_nama'])
                                            <p class="mt-1 text-xs font-medium uppercase tracking-[0.1em]" style="color: var(--tema-teks-redup);">
                                                {{ $item['fakultas_nama'] }}
                                            </p>
                                        @endif

                                        @if ($item['deskripsi'])
                                            <p class="mt-3 flex-1 text-sm leading-relaxed" style="color: var(--tema-teks-lembut);">
                                                {{ $item['deskripsi'] }}
                                            </p>
                                        @else
                                            <div class="flex-1"></div>
                                        @endif

                                        <div class="mt-5 flex items-end justify-between gap-3 border-t pt-4 text-xs" style="border-color: var(--tema-garis);">
                                            <div class="min-w-0 leading-relaxed" style="color: var(--tema-teks-lembut);">
                                                @if ($item['ketua_prodi'])
                                                    <span class="block text-[0.65rem] font-semibold uppercase tracking-[0.12em]" style="color: var(--tema-teks-redup);">Kaprodi</span>
                                                    <strong class="font-semibold" style="color: var(--tema-judul);">{{ $item['ketua_prodi'] }}</strong>
                                                @else
                                                    <span>Kode: {{ $item['kode'] }}</span>
                                                @endif
                                            </div>
                                            <a href="{{ route('pmb.publik.create') }}"
                                               class="shrink-0 font-semibold transition-colors hover:underline hover:underline-offset-4"
                                               style="color: var(--tema-utama);">
                                                Daftar &rarr;
                                            </a>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <div class="mt-10 rounded-2xl border p-10 text-center text-sm"
                             style="border-color: var(--tema-garis); background-color: var(--tema-permukaan); color: var(--tema-teks-lembut);">
                            Daftar program studi sedang disiapkan.
                        </div>
                    @endif
                </div>
            </section>
        @endif

        {{-- SAMBUTAN PIMPINAN & PROFIL INSTITUSI --}}
        <section id="profil" class="scroll-mt-20 border-y py-16 sm:py-20 lg:py-24"
                 style="border-color: var(--tema-garis); background-color: var(--tema-permukaan);">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                @if ($cms->tampil_sambutan)
                    <div class="compro-reveal grid items-center gap-10 lg:grid-cols-12 lg:gap-14">
                        <div class="lg:col-span-5">
                            <div class="relative mx-auto max-w-sm lg:max-w-none">
                                <div class="overflow-hidden rounded-2xl border shadow-lg" style="border-color: var(--tema-garis);">
                                    @if ($cms->sambutan_foto_url)
                                        <div class="aspect-[4/5] w-full">
                                            <img src="{{ $cms->sambutan_foto_url }}" alt="{{ $cms->sambutan_nama ?: 'Pimpinan Institusi' }}" loading="lazy"
                                                 class="h-full w-full object-cover object-top">
                                        </div>
                                    @else
                                        <div class="compro-media-poster flex aspect-[4/4] flex-col items-center justify-center p-10 text-center text-white sm:aspect-[5/4]">
                                            <span class="font-editorial text-7xl leading-none opacity-35" style="color: var(--tema-emas);">&ldquo;</span>
                                            <p class="font-editorial -mt-4 text-xl italic leading-relaxed text-white/95 sm:text-2xl">
                                                {{ $cms->sambutan_kutipan ?: $sistem->tagline_tampil }}
                                            </p>
                                            <div class="mt-6 h-0.5 w-12" style="background-color: var(--tema-emas);"></div>
                                            @if ($cms->sambutan_nama)
                                                <p class="mt-4 text-sm font-semibold text-white">{{ $cms->sambutan_nama }}</p>
                                                <p class="text-xs uppercase tracking-[0.14em] text-white/70">{{ $cms->sambutan_jabatan ?: 'Pimpinan Institusi' }}</p>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="lg:col-span-7">
                            <p class="text-xs font-semibold uppercase tracking-[0.18em]" style="color: var(--tema-utama);">
                                Sambutan Pimpinan
                            </p>
                            <h2 class="font-editorial mt-2 text-3xl font-bold tracking-tight sm:text-4xl" style="color: var(--tema-judul);">
                                Membangun Tradisi Akademik yang Bermakna
                            </h2>
                            <div class="compro-accent-rule mt-4"></div>

                            @if ($cms->sambutan_foto_url && $cms->sambutan_kutipan)
                                <blockquote class="font-editorial mt-6 border-l-2 pl-5 text-lg italic leading-relaxed sm:text-xl"
                                            style="border-color: var(--tema-emas); color: var(--tema-judul);">
                                    &ldquo;{{ $cms->sambutan_kutipan }}&rdquo;
                                </blockquote>
                            @endif

                            <div class="mt-6 space-y-4 whitespace-pre-line text-sm leading-[1.85] sm:text-base" style="color: var(--tema-teks-lembut);">
                                {{ $sambutanIsi }}
                            </div>

                            @if ($cms->sambutan_nama)
                                <div class="mt-7 flex items-center gap-4 border-t pt-5" style="border-color: var(--tema-garis);">
                                    <span class="h-10 w-1 rounded-full" style="background-color: var(--tema-utama);"></span>
                                    <div>
                                        <p class="font-editorial text-base font-bold" style="color: var(--tema-judul);">{{ $cms->sambutan_nama }}</p>
                                        <p class="text-xs font-medium uppercase tracking-[0.14em]" style="color: var(--tema-teks-lembut);">
                                            {{ $cms->sambutan_jabatan ?: 'Pimpinan' }} {{ $sistem->nama_institusi }}
                                        </p>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- VISI, MISI, SEJARAH --}}
                <div class="{{ $cms->tampil_sambutan ? 'mt-16 border-t pt-16' : '' }} compro-reveal" style="border-color: var(--tema-garis);">
                    <div class="grid gap-6 lg:grid-cols-12">
                        <div class="rounded-2xl border p-7 lg:col-span-5"
                             style="border-color: var(--tema-garis); background-color: var(--tema-latar-lembut);">
                            <p class="text-xs font-semibold uppercase tracking-[0.18em]" style="color: var(--tema-utama);">Visi</p>
                            <p class="font-editorial mt-3 text-xl leading-relaxed" style="color: var(--tema-judul);">
                                {{ $sistem->visi_tampil ?: 'Menjadi perguruan tinggi unggul yang melahirkan insan berilmu dan berkarakter.' }}
                            </p>
                        </div>

                        <div class="rounded-2xl border p-7 lg:col-span-7"
                             style="border-color: var(--tema-garis); background-color: var(--tema-latar-lembut);">
                            <p class="text-xs font-semibold uppercase tracking-[0.18em]" style="color: var(--tema-utama);">Misi</p>
                            @if ($misiList !== [])
                                <ol class="mt-4 space-y-3">
                                    @foreach ($misiList as $misiItem)
                                        <li class="flex items-start gap-3.5 text-sm leading-relaxed sm:text-[0.95rem]" style="color: var(--tema-teks);">
                                            <span class="font-editorial flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold text-white"
                                                  style="background-color: var(--tema-utama);">
                                                {{ $loop->iteration }}
                                            </span>
                                            <span class="pt-0.5">{{ $misiItem }}</span>
                                        </li>
                                    @endforeach
                                </ol>
                            @else
                                <p class="mt-3 whitespace-pre-line text-sm leading-relaxed" style="color: var(--tema-teks-lembut);">{{ $sistem->misi_tampil }}</p>
                            @endif
                        </div>

                        <div class="rounded-2xl border p-7 lg:col-span-12"
                             style="border-color: var(--tema-garis); background-color: var(--tema-permukaan);">
                            <div class="grid gap-6 lg:grid-cols-12 lg:items-start">
                                <div class="lg:col-span-4">
                                    <p class="text-xs font-semibold uppercase tracking-[0.18em]" style="color: var(--tema-utama);">Sejarah Singkat</p>
                                    <h3 class="font-editorial mt-2 text-2xl font-bold leading-snug" style="color: var(--tema-judul);">
                                        Dedikasi Berkelanjutan untuk Pendidikan Tinggi
                                    </h3>
                                </div>
                                <div class="lg:col-span-8">
                                    <p class="whitespace-pre-line text-sm leading-[1.85] sm:text-base" style="color: var(--tema-teks-lembut);">
                                        {{ $sistem->sejarah_tampil }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    @if ($sistem->keunggulan_tampil !== [])
                        <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($sistem->keunggulan_tampil as $keunggulan)
                                <div class="flex items-start gap-4 rounded-2xl border p-5"
                                     style="border-color: var(--tema-garis); background-color: var(--tema-latar-lembut);">
                                    <span class="font-editorial flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-sm font-bold"
                                          style="background-color: var(--tema-utama-lembut); color: var(--tema-utama-gelap);">
                                        {{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}
                                    </span>
                                    <p class="pt-1 text-sm font-medium leading-relaxed" style="color: var(--tema-judul);">{{ $keunggulan }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </section>

        {{-- FASILITAS KAMPUS --}}
        @if ($cms->tampil_fasilitas && $fasilitas->isNotEmpty())
            <section id="fasilitas" class="scroll-mt-20 py-16 sm:py-20 lg:py-24" style="background-color: var(--tema-latar);">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="max-w-2xl">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em]" style="color: var(--tema-utama);">
                            Ekosistem Kampus
                        </p>
                        <h2 class="font-editorial mt-2 text-3xl font-bold tracking-tight sm:text-4xl" style="color: var(--tema-judul);">
                            Fasilitas Pendukung Pembelajaran
                        </h2>
                        <div class="compro-accent-rule mt-4"></div>
                        <p class="mt-4 text-sm leading-relaxed sm:text-base" style="color: var(--tema-teks-lembut);">
                            Sarana akademik, riset, dan kemahasiswaan yang dirancang untuk menumbuhkan kolaborasi serta kreativitas.
                        </p>
                    </div>

                    <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($fasilitas as $item)
                            <article class="compro-card compro-reveal group flex flex-col overflow-hidden rounded-2xl">
                                <div class="relative aspect-[16/10] overflow-hidden border-b" style="border-color: var(--tema-garis);">
                                    @if ($item->gambar_url)
                                        <img src="{{ $item->gambar_url }}" alt="{{ $item->nama }}" loading="lazy"
                                             class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                                    @else
                                        <div class="compro-media-poster relative flex h-full w-full flex-col justify-between overflow-hidden p-5 text-white">
                                            <svg viewBox="0 0 240 160" fill="none" class="pointer-events-none absolute -bottom-8 -right-6 h-40 w-56 opacity-15" aria-hidden="true">
                                                <rect x="70" y="20" width="120" height="120" stroke="currentColor" stroke-width="1" transform="rotate(45 130 80)"/>
                                                <circle cx="130" cy="80" r="56" stroke="currentColor" stroke-width="1"/>
                                            </svg>
                                            <span class="relative self-end text-[0.65rem] font-semibold uppercase tracking-[0.22em] text-white/70">
                                                Fasilitas
                                            </span>
                                            <div class="relative flex items-end justify-between">
                                                <span class="font-editorial text-4xl font-bold leading-none text-white/90">
                                                    {{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}
                                                </span>
                                                <span class="h-2 w-2 rounded-full" style="background-color: var(--tema-emas);"></span>
                                            </div>
                                        </div>
                                    @endif

                                    @if ($item->kategori)
                                        <span class="absolute left-3.5 top-3.5 rounded-full px-3 py-1 text-[0.68rem] font-semibold shadow-sm backdrop-blur-sm"
                                              style="background-color: color-mix(in srgb, var(--tema-permukaan) 92%, transparent); color: var(--tema-utama-gelap);">
                                            {{ $item->kategori }}
                                        </span>
                                    @endif
                                </div>

                                <div class="flex flex-1 flex-col p-5">
                                    <h3 class="font-editorial text-lg font-bold leading-snug" style="color: var(--tema-judul);">
                                        {{ $item->nama }}
                                    </h3>
                                    @if ($item->deskripsi)
                                        <p class="mt-2.5 text-sm leading-relaxed" style="color: var(--tema-teks-lembut);">
                                            {{ $item->deskripsi }}
                                        </p>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- BERITA, AGENDA & PENGUMUMAN --}}
        @if ($wartaAktif)
            <section id="pengumuman" class="scroll-mt-20 border-t py-16 sm:py-20 lg:py-24"
                     style="border-color: var(--tema-garis); background-color: var(--tema-permukaan);">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.18em]" style="color: var(--tema-utama);">
                                Warta Kampus
                            </p>
                            <h2 class="font-editorial mt-2 text-3xl font-bold tracking-tight sm:text-4xl" style="color: var(--tema-judul);">
                                Berita, Agenda &amp; Pengumuman
                            </h2>
                            <div class="compro-accent-rule mt-4"></div>
                        </div>

                        @if ($cms->tampil_berita)
                            <a href="{{ route('berita.index') }}"
                               class="compro-btn-outline inline-flex shrink-0 items-center gap-2 self-start rounded-xl px-4 py-2.5 text-sm font-semibold sm:self-auto">
                                <span>Arsip Berita &amp; Agenda</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        @endif
                    </div>

                    <div class="mt-10 grid gap-10 lg:grid-cols-12">
                        {{-- Kolom Berita --}}
                        @if ($cms->tampil_berita)
                            <div class="{{ $cms->tampil_pengumuman || $agenda->isNotEmpty() ? 'lg:col-span-7' : 'lg:col-span-12' }} space-y-6">
                                @if ($beritaUtama)
                                    <article class="compro-card compro-reveal group overflow-hidden rounded-2xl">
                                        @if ($beritaUtama->gambar_url)
                                            <a href="{{ route('berita.show', $beritaUtama->slug) }}" class="block aspect-[16/9] overflow-hidden border-b" style="border-color: var(--tema-garis);">
                                                <img src="{{ $beritaUtama->gambar_url }}" alt="{{ $beritaUtama->judul }}" loading="lazy"
                                                     class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                                            </a>
                                        @endif
                                        <div class="p-6 sm:p-7">
                                            <div class="flex flex-wrap items-center gap-3 text-xs">
                                                <span class="rounded-full px-2.5 py-0.5 font-semibold"
                                                      style="background-color: var(--tema-utama-lembut); color: var(--tema-utama-gelap);">
                                                    {{ $beritaUtama->is_unggulan ? 'Sorotan Utama' : 'Berita' }}
                                                </span>
                                                <time datetime="{{ $beritaUtama->tanggal_publikasi?->toDateString() }}" style="color: var(--tema-teks-redup);">
                                                    {{ $beritaUtama->tanggal_publikasi?->translatedFormat('d F Y') ?? $beritaUtama->tanggal_publikasi?->format('d/m/Y') }}
                                                </time>
                                            </div>
                                            <h3 class="font-editorial mt-3 text-2xl font-bold leading-snug" style="color: var(--tema-judul);">
                                                <a href="{{ route('berita.show', $beritaUtama->slug) }}" class="hover:underline hover:underline-offset-4">
                                                    {{ $beritaUtama->judul }}
                                                </a>
                                            </h3>
                                            <p class="mt-3 text-sm leading-relaxed sm:text-[0.95rem]" style="color: var(--tema-teks-lembut);">
                                                {{ $beritaUtama->ringkasan_tampil }}
                                            </p>
                                            <a href="{{ route('berita.show', $beritaUtama->slug) }}"
                                               class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold hover:underline hover:underline-offset-4"
                                               style="color: var(--tema-utama);">
                                                <span>Baca Selengkapnya</span>
                                                <span aria-hidden="true">&rarr;</span>
                                            </a>
                                        </div>
                                    </article>
                                @endif

                                @if ($beritaLainnya->isNotEmpty())
                                    <div class="divide-y rounded-2xl border" style="border-color: var(--tema-garis); background-color: var(--tema-latar-lembut);">
                                        @foreach ($beritaLainnya as $item)
                                            <article class="flex flex-col gap-3 p-5 sm:flex-row sm:items-start sm:gap-5">
                                                @if ($item->gambar_url)
                                                    <a href="{{ route('berita.show', $item->slug) }}" class="block h-24 w-full shrink-0 overflow-hidden rounded-xl sm:w-32">
                                                        <img src="{{ $item->gambar_url }}" alt="{{ $item->judul }}" loading="lazy" class="h-full w-full object-cover">
                                                    </a>
                                                @endif
                                                <div class="min-w-0 flex-1">
                                                    <time datetime="{{ $item->tanggal_publikasi?->toDateString() }}" class="text-xs font-medium" style="color: var(--tema-teks-redup);">
                                                        {{ $item->tanggal_publikasi?->translatedFormat('d F Y') ?? $item->tanggal_publikasi?->format('d/m/Y') }}
                                                    </time>
                                                    <h3 class="font-editorial mt-1 text-lg font-bold leading-snug" style="color: var(--tema-judul);">
                                                        <a href="{{ route('berita.show', $item->slug) }}" class="hover:underline hover:underline-offset-4">
                                                            {{ $item->judul }}
                                                        </a>
                                                    </h3>
                                                    <p class="mt-1.5 line-clamp-2 text-sm leading-relaxed" style="color: var(--tema-teks-lembut);">
                                                        {{ $item->ringkasan_tampil }}
                                                    </p>
                                                </div>
                                            </article>
                                        @endforeach
                                    </div>
                                @endif

                                @if (! $beritaUtama && $beritaLainnya->isEmpty())
                                    <div class="rounded-2xl border p-8 text-center text-sm"
                                         style="border-color: var(--tema-garis); background-color: var(--tema-latar-lembut); color: var(--tema-teks-lembut);">
                                        Belum ada berita kampus yang dipublikasikan.
                                    </div>
                                @endif
                            </div>
                        @endif

                        {{-- Kolom Agenda & Pengumuman --}}
                        <div class="{{ $cms->tampil_berita ? 'lg:col-span-5' : 'lg:col-span-12' }} space-y-8">
                            @if ($cms->tampil_berita && $agenda->isNotEmpty())
                                <div>
                                    <div class="mb-4 flex items-center justify-between">
                                        <h3 class="text-xs font-semibold uppercase tracking-[0.18em]" style="color: var(--tema-utama);">
                                            Agenda Kampus
                                        </h3>
                                        <a href="{{ route('berita.index', ['tipe' => 'agenda']) }}" class="text-xs font-semibold hover:underline" style="color: var(--tema-utama);">
                                            Semua &rarr;
                                        </a>
                                    </div>
                                    <div class="space-y-3">
                                        @foreach ($agenda as $item)
                                            <a href="{{ route('berita.show', $item->slug) }}"
                                               class="compro-card flex items-start gap-4 rounded-2xl p-4">
                                                <div class="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-xl text-center"
                                                     style="background-color: var(--tema-utama-lembut); color: var(--tema-utama-gelap);">
                                                    <span class="font-editorial text-xl font-bold leading-none">
                                                        {{ ($item->tanggal_acara ?? $item->tanggal_publikasi)?->format('d') }}
                                                    </span>
                                                    <span class="mt-0.5 text-[0.65rem] font-semibold uppercase tracking-wider">
                                                        {{ ($item->tanggal_acara ?? $item->tanggal_publikasi)?->translatedFormat('M') }}
                                                    </span>
                                                </div>
                                                <div class="min-w-0 flex-1">
                                                    <h4 class="font-editorial text-base font-bold leading-snug" style="color: var(--tema-judul);">
                                                        {{ $item->judul }}
                                                    </h4>
                                                    <p class="mt-1 text-xs" style="color: var(--tema-teks-lembut);">
                                                        {{ collect([$item->waktu_acara, $item->lokasi])->filter()->implode(' · ') ?: 'Informasi lengkap di detail agenda' }}
                                                    </p>
                                                </div>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if ($cms->tampil_pengumuman)
                                <div>
                                    <h3 class="mb-4 text-xs font-semibold uppercase tracking-[0.18em]" style="color: var(--tema-utama);">
                                        Pengumuman Resmi
                                    </h3>
                                    @if ($pengumuman->isNotEmpty())
                                        <div class="space-y-3">
                                            @foreach ($pengumuman as $item)
                                                <article class="rounded-2xl border p-4"
                                                         style="border-color: var(--tema-garis); background-color: var(--tema-latar-lembut);">
                                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                                        <h4 class="font-semibold leading-snug" style="color: var(--tema-judul);">{{ $item->judul }}</h4>
                                                        <span class="shrink-0 text-[0.7rem]" style="color: var(--tema-teks-redup);">
                                                            {{ $item->tanggal_mulai?->format('d/m/Y') }}
                                                        </span>
                                                    </div>
                                                    <p class="mt-2 whitespace-pre-line text-xs leading-relaxed sm:text-sm" style="color: var(--tema-teks-lembut);">
                                                        {{ \Illuminate\Support\Str::limit($item->isi, 240) }}
                                                    </p>
                                                    @if ($item->tanggal_berakhir)
                                                        <p class="mt-2 text-[0.7rem]" style="color: var(--tema-teks-redup);">
                                                            Berlaku sampai {{ $item->tanggal_berakhir->format('d/m/Y') }}
                                                        </p>
                                                    @endif
                                                </article>
                                            @endforeach
                                        </div>
                                    @else
                                        <div class="rounded-2xl border p-6 text-center text-sm"
                                             style="border-color: var(--tema-garis); background-color: var(--tema-latar-lembut); color: var(--tema-teks-lembut);">
                                            Belum ada pengumuman kampus saat ini.
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- CALL TO ACTION PMB --}}
        @if ($cms->tampil_cta_pmb)
            <section class="py-16 sm:py-20" style="background-color: var(--tema-latar);">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="compro-band-dark compro-reveal relative overflow-hidden rounded-[2rem] px-6 py-12 shadow-2xl sm:px-12 sm:py-16">
                        <svg viewBox="0 0 320 320" fill="none" class="pointer-events-none absolute -bottom-16 -right-10 h-64 w-64 opacity-10" aria-hidden="true">
                            <circle cx="160" cy="160" r="145" stroke="currentColor" stroke-width="1"/>
                            <circle cx="160" cy="160" r="105" stroke="currentColor" stroke-width="1"/>
                            <circle cx="160" cy="160" r="65" stroke="currentColor" stroke-width="1"/>
                        </svg>

                        <div class="relative flex flex-col items-start justify-between gap-8 lg:flex-row lg:items-center">
                            <div class="max-w-2xl">
                                <p class="text-xs font-semibold uppercase tracking-[0.2em]" style="color: var(--tema-emas);">
                                    {{ $gelombangAktif ? $gelombangAktif->nama.' · Sedang Dibuka' : 'Penerimaan Mahasiswa Baru' }}
                                </p>
                                <h2 class="font-editorial mt-3 text-3xl font-bold leading-tight text-white sm:text-4xl">
                                    Siap Memulai Perjalanan Akademik Bersama {{ $sistem->nama_institusi }}?
                                </h2>
                                <p class="mt-4 text-sm leading-relaxed text-white/80 sm:text-base">
                                    Daftarkan diri secara daring dengan proses transparan, pantau status seleksi kapan saja, dan bergabunglah dengan komunitas pembelajar kami.
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-3">
                                <a href="{{ route('pmb.publik.create') }}"
                                   class="inline-flex items-center gap-2 rounded-xl px-6 py-3.5 text-sm font-semibold shadow-lg transition-transform hover:-translate-y-0.5"
                                   style="background-color: var(--tema-permukaan); color: var(--tema-utama-gelap);">
                                    <span>Daftar PMB</span>
                                    <span aria-hidden="true">&rarr;</span>
                                </a>
                                <a href="{{ route('pmb.publik.status') }}"
                                   class="inline-flex items-center rounded-xl border border-white/30 bg-white/10 px-5 py-3.5 text-sm font-semibold text-white transition-colors hover:bg-white/20">
                                    Cek Status PMB
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @endif
    </main>

    @include('partials.compro-footer')
</body>
</html>
