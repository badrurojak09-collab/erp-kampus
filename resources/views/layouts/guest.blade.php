<!DOCTYPE html>
@php
    $sistem = \App\Models\PengaturanSistem::aktif();
    $temaAktif = \App\Models\PengaturanSistem::temaAktif($sistem);
@endphp
<html lang="id" data-tema="{{ $temaAktif['kunci'] }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Masuk') &middot; {{ $sistem->nama_institusi }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.tema')
</head>
<body class="guest-shell flex min-h-screen items-center justify-center bg-slate-100 px-4 py-10 text-slate-800 antialiased">
    <div class="guest-panel w-full max-w-md">
        <div class="mb-6 text-center">
            <span class="guest-logo mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-indigo-600 text-lg font-semibold text-white shadow-sm">{{ $sistem->inisial }}</span>
            <h1 class="poles-display-md">{{ $sistem->nama_institusi }}</h1>
            <p class="poles-caption mt-1">{{ $sistem->label_jenis }} &middot; Sistem Informasi Akademik</p>
        </div>

        <div class="guest-card poles-card p-6 shadow-sm sm:p-8">
            @yield('konten')
        </div>

        <p class="mt-5 text-center text-sm"><a href="{{ route('beranda') }}" class="font-medium text-indigo-700 underline-offset-4 hover:underline">Kembali ke halaman utama</a></p>
        <p class="poles-caption mt-6 text-center">&copy; {{ date('Y') }} {{ $sistem->nama_institusi }}. Semua hak dilindungi.</p>
    </div>
</body>
</html>
