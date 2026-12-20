@php
    $sistem = \App\Models\PengaturanSistem::aktif();
    $temaAktif = \App\Models\PengaturanSistem::temaAktif($sistem);
@endphp
<!DOCTYPE html>
<html lang="id" data-tema="{{ $temaAktif['kunci'] }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Yudisium &middot; {{ $sistem->nama_institusi }}</title>
    @vite(['resources/css/app.css'])
    @include('partials.tema')
</head>
<body class="min-h-screen bg-slate-100 px-4 py-10 text-slate-800 antialiased">
    <main class="mx-auto max-w-xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="text-center">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $sistem->label_jenis }}</p>
            <h1 class="text-lg font-bold text-slate-900">{{ $sistem->nama_institusi }}</h1>
            <p class="mt-1 text-sm text-slate-500">Verifikasi Dokumen Yudisium</p>
        </div>

        <div class="mt-6 rounded-xl border px-4 py-3 text-center text-sm font-semibold {{ $valid ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-rose-200 bg-rose-50 text-rose-800' }}">
            {{ $valid ? 'DOKUMEN VALID' : 'DOKUMEN TIDAK BERLAKU' }}
        </div>

        <dl class="mt-6 space-y-3 text-sm">
            <div class="flex flex-col gap-1 border-b border-slate-100 pb-2 sm:flex-row sm:justify-between sm:gap-4">
                <dt class="text-slate-500">Mahasiswa</dt>
                <dd class="font-medium text-slate-900">{{ $yudisium->mahasiswa?->nama ?? '-' }}</dd>
            </div>
            <div class="flex flex-col gap-1 border-b border-slate-100 pb-2 sm:flex-row sm:justify-between sm:gap-4">
                <dt class="text-slate-500">NIM</dt>
                <dd class="font-mono font-semibold text-slate-900">{{ $yudisium->mahasiswa?->nim ?? '-' }}</dd>
            </div>
            <div class="flex flex-col gap-1 border-b border-slate-100 pb-2 sm:flex-row sm:justify-between sm:gap-4">
                <dt class="text-slate-500">Program Studi</dt>
                <dd class="font-medium text-slate-900">{{ $yudisium->mahasiswa?->prodi?->nama ?? '-' }}</dd>
            </div>
            <div class="flex flex-col gap-1 border-b border-slate-100 pb-2 sm:flex-row sm:justify-between sm:gap-4">
                <dt class="text-slate-500">Periode</dt>
                <dd class="font-medium text-slate-900">{{ $yudisium->periode }}</dd>
            </div>
            <div class="flex flex-col gap-1 border-b border-slate-100 pb-2 sm:flex-row sm:justify-between sm:gap-4">
                <dt class="text-slate-500">Nomor Ijazah</dt>
                <dd class="font-mono font-semibold text-slate-900">{{ $yudisium->nomor_ijazah ?? '-' }}</dd>
            </div>
            <div class="flex flex-col gap-1 sm:flex-row sm:justify-between sm:gap-4">
                <dt class="text-slate-500">Status</dt>
                <dd class="font-semibold {{ $valid ? 'text-emerald-700' : 'text-rose-700' }}">{{ $valid ? 'Lulus Yudisium' : 'Tidak Berlaku' }}</dd>
            </div>
        </dl>
    </main>
</body>
</html>
