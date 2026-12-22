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
            <span class="guest-logo mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-600 text-lg font-bold text-white shadow-sm">{{ $sistem->inisial }}</span>
            <h1 class="text-xl font-semibold text-slate-900">{{ $sistem->nama_institusi }}</h1>
            <p class="text-sm text-slate-500">{{ $sistem->label_jenis }} &middot; Sistem Informasi Akademik</p>
        </div>

        <div class="guest-card rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            @yield('konten')
        </div>

        <p class="mt-5 text-center text-sm"><a href="{{ route('beranda') }}" class="font-semibold text-indigo-700 underline-offset-4 hover:underline">Kembali ke halaman utama</a></p>
        <p class="mt-6 text-center text-xs text-slate-500">&copy; {{ date('Y') }} {{ $sistem->nama_institusi }}. Semua hak dilindungi.</p>
    </div>
</body>
</html>
