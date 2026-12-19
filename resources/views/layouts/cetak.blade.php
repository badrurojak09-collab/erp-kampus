<!DOCTYPE html>
@php
    $sistem = \App\Models\PengaturanSistem::aktif();
    $pdf = $pdf ?? false;
@endphp
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Cetak') &middot; {{ $sistem->nama_institusi }}</title>
    @if (! $pdf)
        @vite(['resources/css/app.css'])
    @endif
    <style>
        @media print {
            @page { margin: 1.5cm; }
            .tanpa-cetak { display: none !important; }
            body { background: #fff !important; }
        }
        @page {
            @bottom-center {
                content: "Halaman " counter(page) " dari " counter(pages);
                font-size: 9pt;
                color: #64748b;
            }
        }
        body { font-family: "DejaVu Sans", Arial, sans-serif; color: #1e293b; }
        table { border-collapse: collapse; }
        .page-break { page-break-before: always; }
        @media screen and (max-width: 767px) {
            main { overflow-x: auto; -webkit-overflow-scrolling: touch; }
            main table { min-width: 32rem; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 antialiased">
    @if (! $pdf)
        <div class="tanpa-cetak mx-auto flex max-w-4xl items-center justify-between px-4 py-4">
            <a href="{{ url()->previous() }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
            <button type="button" onclick="window.print()"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                Cetak Halaman
            </button>
        </div>
    @endif

    <main class="mx-auto my-4 max-w-4xl bg-white p-4 shadow-sm sm:p-8 print:my-0 print:max-w-none print:p-0 print:shadow-none">
        @yield('konten')
    </main>

    <footer class="mx-auto mb-4 max-w-4xl px-4 text-center text-xs text-slate-500 print:mb-0 print:px-0">
        {{ $sistem->nama_institusi }} &middot; Dokumen resmi
    </footer>
</body>
</html>
