@php
    $temaAktif = \App\Models\PengaturanSistem::temaAktif($sistem);
@endphp
<!DOCTYPE html>
<html lang="id" data-tema="{{ $temaAktif['kunci'] }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $sistem->nama_institusi }} &middot; {{ $sistem->label_jenis }}</title>
    <meta name="description" content="{{ $sistem->tagline_tampil }} - {{ $sistem->nama_institusi }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.tema')
</head>
<body class="site-shell min-h-screen bg-slate-50 text-slate-800 antialiased">
    <header class="site-header sticky top-0 z-20 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-3">
            <a href="{{ route('beranda') }}" class="flex items-center gap-3">
                @if ($sistem->logo_url)
                    <img src="{{ $sistem->logo_url }}" alt="Logo {{ $sistem->nama_institusi }}" class="h-10 w-10 rounded-lg border border-slate-200 bg-white object-contain p-1">
                @else
                    <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-600 text-sm font-bold text-white">{{ $sistem->inisial }}</span>
                @endif
                <span class="min-w-0">
                    <span class="block truncate text-sm font-semibold leading-tight text-slate-900 sm:text-base">{{ $sistem->nama_institusi }}</span>
                    <span class="block text-xs text-slate-500">{{ $sistem->label_jenis }}</span>
                </span>
            </a>

            <nav class="flex flex-wrap items-center gap-1 text-sm">
                <a href="#profil" class="hidden rounded-lg px-3 py-1.5 text-slate-600 hover:bg-slate-100 sm:inline-block">Profil</a>
                <a href="#prodi" class="hidden rounded-lg px-3 py-1.5 text-slate-600 hover:bg-slate-100 sm:inline-block">Program Studi</a>
                <a href="#pengumuman" class="hidden rounded-lg px-3 py-1.5 text-slate-600 hover:bg-slate-100 md:inline-block">Pengumuman</a>
                <a href="#kontak" class="hidden rounded-lg px-3 py-1.5 text-slate-600 hover:bg-slate-100 md:inline-block">Kontak</a>
                <a href="{{ route('login') }}" class="rounded-lg border border-slate-300 px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-100">Masuk</a>
                <a href="{{ route('pmb.publik.create') }}" class="rounded-lg bg-indigo-600 px-3 py-1.5 font-semibold text-white hover:bg-indigo-700">Daftar PMB</a>
            </nav>
        </div>
    </header>

    <main>
        <section class="site-hero bg-gradient-to-b from-indigo-50 via-slate-50 to-slate-100">
            <div class="mx-auto grid max-w-6xl items-center gap-8 px-4 py-12 sm:py-16 lg:grid-cols-2 lg:py-20">
                <div class="site-hero-copy">
                    <span class="site-kicker inline-block rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-indigo-700">
                        {{ $sistem->label_jenis }}
                    </span>
                    <h1 class="mt-4 text-3xl font-bold leading-tight text-slate-900 sm:text-4xl lg:text-5xl">
                        {{ $sistem->nama_institusi }}
                    </h1>
                    <p class="mt-3 text-lg font-medium text-indigo-700">{{ $sistem->tagline_tampil }}</p>
                    <p class="mt-4 whitespace-pre-line text-sm leading-relaxed text-slate-600 sm:text-base">{{ $sistem->sambutan_tampil }}</p>

                    <div class="mt-7 flex flex-wrap gap-3">
                        <a href="{{ route('pmb.publik.create') }}" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">
                            Daftar PMB
                        </a>
                        <a href="{{ route('login') }}" class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-100">
                            Masuk
                        </a>
                    </div>
                </div>

                <div class="site-hero-media flex justify-center lg:justify-end">
                    @if ($sistem->foto_url)
                        <img src="{{ $sistem->foto_url }}" alt="Foto {{ $sistem->nama_institusi }}" class="h-56 w-full max-w-lg rounded-2xl border border-slate-200 object-cover shadow-sm sm:h-72">
                    @else
                        <div class="flex h-56 w-full max-w-lg items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-600 to-indigo-800 p-8 text-white shadow-sm sm:h-72">
                            <div class="text-center">
                                @if ($sistem->logo_url)
                                    <img src="{{ $sistem->logo_url }}" alt="Logo {{ $sistem->nama_institusi }}" class="mx-auto h-20 w-20 rounded-xl bg-white object-contain p-2">
                                @else
                                    <span class="mx-auto flex h-20 w-20 items-center justify-center rounded-xl bg-white/15 text-3xl font-bold">{{ $sistem->inisial }}</span>
                                @endif
                                <p class="mt-4 text-lg font-semibold">{{ $sistem->nama_institusi }}</p>
                                <p class="text-sm text-indigo-100">{{ $sistem->label_jenis }}</p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        @if ($sistem->keunggulan_tampil !== [])
        <section class="site-section mx-auto max-w-6xl px-4 py-10 sm:py-12">
                <h2 class="text-center text-2xl font-bold text-slate-900">Keunggulan Kami</h2>
                <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($sistem->keunggulan_tampil as $keunggulan)
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-50 text-sm font-bold text-indigo-700">{{ $loop->iteration }}</span>
                            <p class="mt-3 text-sm font-medium text-slate-800">{{ $keunggulan }}</p>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <section id="profil" class="site-section scroll-mt-20 border-y border-slate-200 bg-white">
            <div class="mx-auto max-w-6xl px-4 py-10 sm:py-12">
                <h2 class="text-2xl font-bold text-slate-900">Profil Institusi</h2>
                <div class="mt-6 grid gap-5 lg:grid-cols-2">
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                        <h3 class="text-sm font-semibold uppercase tracking-wide text-indigo-700">Visi</h3>
                        <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $sistem->visi_tampil }}</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                        <h3 class="text-sm font-semibold uppercase tracking-wide text-indigo-700">Misi</h3>
                        <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $sistem->misi_tampil }}</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5 lg:col-span-2">
                        <h3 class="text-sm font-semibold uppercase tracking-wide text-indigo-700">Sejarah Singkat</h3>
                        <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $sistem->sejarah_tampil }}</p>
                    </div>
                </div>
            </div>
        </section>

        <section id="prodi" class="site-section mx-auto max-w-6xl scroll-mt-20 px-4 py-10 sm:py-12">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900">Program Studi</h2>
                    <p class="mt-1 text-sm text-slate-500">Program studi aktif yang tersedia di {{ $sistem->nama_institusi }}.</p>
                </div>
                <a href="{{ route('pmb.publik.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Daftar Sekarang</a>
            </div>

            @if ($prodi->isNotEmpty())
                <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($prodi as $item)
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <span class="inline-block rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700">{{ $item->jenjang }}</span>
                            <h3 class="mt-3 text-base font-semibold text-slate-900">{{ $item->nama }}</h3>
                            @if ($adaFakultas && $item->fakultas)
                                <p class="mt-1 text-sm text-slate-500">{{ $item->fakultas->nama }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
                    Belum ada program studi yang ditambahkan.
                </div>
            @endif
        </section>

        <section id="pengumuman" class="site-section scroll-mt-20 border-y border-slate-200 bg-white">
            <div class="mx-auto max-w-6xl px-4 py-10 sm:py-12">
                <h2 class="text-2xl font-bold text-slate-900">Pengumuman Kampus</h2>
                <p class="mt-1 text-sm text-slate-500">Informasi terbaru untuk publik dan seluruh civitas akademika.</p>

                @if ($pengumuman->isNotEmpty())
                    <div class="mt-6 space-y-4">
                        @foreach ($pengumuman as $item)
                            <article class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <h3 class="text-base font-semibold text-slate-900">{{ $item->judul }}</h3>
                                    <span class="text-xs text-slate-500">{{ $item->tanggal_mulai?->format('d/m/Y') }}</span>
                                </div>
                                <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ \Illuminate\Support\Str::limit($item->isi, 400) }}</p>
                                <p class="mt-2 text-xs text-slate-500">Berlaku sampai {{ $item->tanggal_berakhir?->format('d/m/Y') }}</p>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="mt-6 rounded-2xl border border-slate-200 bg-slate-50 p-8 text-center text-sm text-slate-500">
                        Belum ada pengumuman kampus saat ini.
                    </div>
                @endif
            </div>
        </section>

        <section id="kontak" class="site-section mx-auto max-w-6xl scroll-mt-20 px-4 py-10 sm:py-12">
            <h2 class="text-2xl font-bold text-slate-900">Kontak</h2>
            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Alamat</p>
                    <p class="mt-2 text-sm text-slate-700">{{ $sistem->alamat ?: '-' }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Telepon</p>
                    <p class="mt-2 text-sm text-slate-700">{{ $sistem->telepon ?: '-' }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Email</p>
                    <p class="mt-2 break-all text-sm text-slate-700">{{ $sistem->email ?: '-' }}</p>
                </div>
            </div>

            @if ($sistem->sosial_media_tampil !== [])
                <div class="mt-4 flex flex-wrap gap-2">
                    @foreach ($sistem->sosial_media_tampil as $label => $url)
                        <a href="{{ $url }}" target="_blank" rel="noopener noreferrer"
                           class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-100">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            @endif
        </section>
    </main>

    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-5 text-xs text-slate-500">
            <p>&copy; {{ date('Y') }} {{ $sistem->nama_institusi }}. Semua hak dilindungi.</p>
            <div class="flex gap-3">
                <a href="{{ route('login') }}" class="hover:text-slate-800">Masuk</a>
                <a href="{{ route('pmb.publik.create') }}" class="hover:text-slate-800">Pendaftaran PMB</a>
            </div>
        </div>
    </footer>
</body>
</html>
