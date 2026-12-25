<!DOCTYPE html>
@php
    $sistem = $sistem ?? \App\Models\PengaturanSistem::aktif();
    $dok = $dokumen ?? $sistem->dokumenConfig();
    $perpus = $perpustakaan ?? $sistem->perpustakaanConfig();
    $primer = $dok['primer'] ?? '#234B39';
    $gelap = $dok['gelap'] ?? '#153024';
    $lembut = $dok['lembut'] ?? '#F0F5F0';
    $garis = $dok['garis'] ?? '#C5D9CA';
    $kolom = 3;
    $barisList = $items->chunk($kolom);
@endphp
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Label QR Eksemplar &middot; {{ $perpus['nama_perpustakaan'] }}</title>
    <style>
        @page { size: A4 portrait; margin: 9mm 8mm 13mm; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 0;
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 8pt;
            color: #1f2a22;
            background: #ffffff;
        }
        .kepala-lembar {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4mm;
            border-bottom: 1.2pt solid {{ $primer }};
            padding-bottom: 2mm;
        }
        .kepala-lembar td {
            border: 0;
            padding: 0 0 2mm;
            vertical-align: bottom;
        }
        .kepala-judul {
            font-size: 10.5pt;
            font-weight: bold;
            color: {{ $gelap }};
            margin: 0;
        }
        .kepala-sub {
            font-size: 7.4pt;
            color: #6b6559;
            margin: 1px 0 0;
        }
        .kepala-meta {
            text-align: right;
            font-size: 7.2pt;
            color: #6b6559;
        }
        .grid-label {
            width: 100%;
            border-collapse: separate;
            border-spacing: 3mm 3mm;
            margin: -3mm;
            table-layout: fixed;
        }
        .grid-label tr {
            page-break-inside: avoid;
        }
        .sel-label {
            width: 33.333%;
            vertical-align: top;
            padding: 0;
            border: 0;
        }
        .kartu-label {
            border: 0.75pt dashed #8fa396;
            background: #faf6ee;
            padding: 0;
            height: 38mm;
            overflow: hidden;
        }
        .kartu-kepala {
            background: {{ $primer }};
            color: #ffffff;
            font-size: 6pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 1.2mm 2mm;
            white-space: nowrap;
            overflow: hidden;
        }
        .kartu-isi {
            width: 100%;
            border-collapse: collapse;
        }
        .kartu-isi td {
            border: 0;
            vertical-align: middle;
            padding: 2mm;
        }
        .kolom-qr {
            width: 32mm;
            text-align: center;
            padding-right: 1mm !important;
        }
        .bingkai-qr {
            background: #ffffff;
            border: 0.5pt solid {{ $garis }};
            padding: 1mm;
            display: inline-block;
        }
        .bingkai-qr img {
            width: 30mm;
            height: 30mm;
            display: block;
        }
        .kolom-teks {
            vertical-align: top !important;
            padding-left: 1mm !important;
        }
        .label-kode {
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 7.4pt;
            font-weight: bold;
            color: {{ $gelap }};
            margin: 0 0 1mm;
            word-break: break-all;
        }
        .label-judul {
            font-size: 6.7pt;
            font-weight: bold;
            line-height: 1.25;
            color: #2b2a23;
            margin: 0 0 1.4mm;
        }
        .label-rak {
            display: inline-block;
            background: {{ $lembut }};
            border: 0.5pt solid {{ $garis }};
            color: {{ $gelap }};
            font-size: 6.2pt;
            font-weight: bold;
            padding: 0.5mm 1.5mm;
        }
        .kosong {
            border: 1pt dashed {{ $garis }};
            background: #faf6ee;
            padding: 12mm 6mm;
            text-align: center;
            color: #6b6559;
            font-size: 9pt;
        }
        .catatan-potong {
            margin-top: 3mm;
            font-size: 6.8pt;
            color: #6b6559;
            text-align: right;
        }
    </style>
</head>
<body>
    <table class="kepala-lembar">
        <tr>
            <td>
                <p class="kepala-judul">Label QR Eksemplar Buku</p>
                <p class="kepala-sub">{{ $perpus['nama_perpustakaan'] }}{{ ! empty($labelFilter) ? ' · Filter: '.$labelFilter : '' }}</p>
            </td>
            <td class="kepala-meta">
                Total: <strong>{{ $items->count() }}</strong> label
                @if (! empty($terpotong))
                    <br>Dibatasi {{ $batasLabel }} label pertama
                @endif
            </td>
        </tr>
    </table>

    @include('partials.label-qr', ['items' => $items, 'perpus' => $perpus, 'primer' => $primer, 'gelap' => $gelap, 'garis' => $garis])

</body>
</html>
