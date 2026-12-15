<!DOCTYPE html>
@php $sistem = \App\Models\PengaturanSistem::aktif(); @endphp
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Cetak') &middot; {{ $sistem->nama_institusi }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            @page { margin: 1.5cm; }
            .tanpa-cetak { display: none !important; }
            body { background: #fff !important; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 antialiased">
    <div class="tanpa-cetak mx-auto flex max-w-4xl items-center justify-between px-4 py-4">
        <a href="{{ url()->previous() }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
        <button type="button" onclick="window.print()"
                class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
            Cetak Halaman
        </button>
    </div>

    <main class="mx-auto my-4 max-w-4xl bg-white p-8 shadow-sm print:my-0 print:max-w-none print:p-0 print:shadow-none">
        @yield('konten')
    </main>
</body>
</html>
