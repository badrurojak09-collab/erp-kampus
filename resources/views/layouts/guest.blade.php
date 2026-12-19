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
<body class="flex min-h-screen items-center justify-center bg-slate-100 px-4 py-10 text-slate-800 antialiased">
    <div class="w-full max-w-md">
        <div class="mb-6 text-center">
            <span class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-600 text-lg font-bold text-white">EK</span>
            <h1 class="text-xl font-semibold text-slate-900">{{ $sistem->nama_institusi }}</h1>
            <p class="text-sm text-slate-500">{{ $sistem->label_jenis }} &middot; Sistem Informasi Akademik</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            @yield('konten')
        </div>

        <p class="mt-6 text-center text-xs text-slate-500">&copy; {{ date('Y') }} {{ $sistem->nama_institusi }}. Semua hak dilindungi.</p>
    </div>
</body>
</html>
