<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $judulSurat }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            @page { margin: 1.5cm; }
            .tanpa-cetak { display: none !important; }
            body { background: #fff !important; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 antialiased">
    @php $sistem = \App\Models\PengaturanSistem::aktif(); @endphp
    <div class="mx-auto max-w-3xl p-4 print:p-0">
        <div class="mb-4 flex justify-end gap-2 print:hidden">
            <button type="button" onclick="window.print()" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Cetak</button>
            <a href="{{ route('surat.template.form') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Kembali</a>
        </div>

        <div class="bg-white p-10 shadow-sm print:shadow-none">
            @include('partials.kop', ['kopSistem' => $sistem])

            <div class="mt-8 text-center">
                <h1 class="text-lg font-bold uppercase underline">{{ $judulSurat }}</h1>
                @if ($nomorSurat)
                    <p class="mt-1 text-sm">Nomor: {{ $nomorSurat }}</p>
                @endif
            </div>

            <div class="mt-8 space-y-4 text-sm leading-relaxed">
                <p>Yang bertanda tangan di bawah ini menerangkan bahwa:</p>
                <table class="ml-6 text-sm">
                    <tr><td class="w-40 py-0.5">Nama</td><td class="py-0.5">: <strong>{{ $mahasiswa->nama }}</strong></td></tr>
                    <tr><td class="py-0.5">NIM</td><td class="py-0.5">: {{ $mahasiswa->nim }}</td></tr>
                    <tr><td class="py-0.5">Program Studi</td><td class="py-0.5">: {{ $mahasiswa->prodi?->nama }}</td></tr>
                    @if ($mahasiswa->prodi?->fakultas)
                        <tr><td class="py-0.5">Fakultas</td><td class="py-0.5">: {{ $mahasiswa->prodi->fakultas->nama }}</td></tr>
                    @endif
                    <tr><td class="py-0.5">Angkatan</td><td class="py-0.5">: {{ $mahasiswa->angkatan }}</td></tr>
                </table>

                @if ($jenis === 'aktif_kuliah')
                    <p>adalah mahasiswa aktif pada semester ini{{ $tahunAkademik ? ' tahun akademik '.$tahunAkademik->label : '' }}.</p>
                @else
                    <p>adalah mahasiswa yang telah menyelesaikan seluruh kewajiban akademik dan dinyatakan <strong>LULUS</strong>.</p>
                    <table class="ml-6 text-sm">
                        <tr><td class="w-40 py-0.5">IPK</td><td class="py-0.5">: {{ number_format($ipk, 2, ',', '.') }}</td></tr>
                        <tr><td class="py-0.5">Total SKS Lulus</td><td class="py-0.5">: {{ $sksLulus }}</td></tr>
                    </table>
                @endif

                <p>Demikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.</p>
            </div>

            <div class="mt-12 flex justify-end text-sm">
                <div class="text-center">
                    <p>{{ $sistem->alamat ? trim(explode(',', $sistem->alamat)[count(explode(',', $sistem->alamat)) - 1]) : 'Bandung' }}, {{ $tanggalCetak->locale('id')->translatedFormat('d F Y') }}</p>
                    <p>Pimpinan {{ $sistem->nama_institusi }}</p>
                    <div class="h-20"></div>
                    <p class="font-semibold underline">Biro Akademik dan Kemahasiswaan</p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
