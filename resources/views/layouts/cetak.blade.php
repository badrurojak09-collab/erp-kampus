<!DOCTYPE html>
@php
    $sistem = $sistem ?? \App\Models\PengaturanSistem::aktif();
    $pdf = $pdf ?? false;
    $dokumen = $dokumen ?? $sistem->dokumenConfig();
    $jenisDokumen = trim($__env->yieldContent('jenis', 'surat')) ?: 'surat';
    $templatAktif = $jenisDokumen === 'keuangan' ? $dokumen['templat_keuangan'] : $dokumen['templat_surat'];
    $labelTemplat = $jenisDokumen === 'keuangan' ? $dokumen['label_templat_keuangan'] : $dokumen['label_templat_surat'];
    $kelasTemplat = $templatAktif;
    $bingkai = $templatAktif === 'elegan_bingkai';
@endphp
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Cetak') &middot; {{ $sistem->nama_institusi }}</title>
    <style>
        @page { size: A4 portrait; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 10pt;
            line-height: 1.45;
            color: #2b2a23;
            background: #ffffff;
            --aksen: {{ $dokumen['primer'] }};
            --aksen-gelap: {{ $dokumen['gelap'] }};
            --aksen-lembut: {{ $dokumen['lembut'] }};
            --aksen-garis: {{ $dokumen['garis'] }};
            --emas: {{ $dokumen['emas'] }};
            --tinta: #1f2a22;
            --krem: #faf6ee;
            --krem-garis: #e5dccb;
            --redup: #6b6559;
        }
        .pratinjau-latar { background: #e7e2d8; padding: 18px 10px 30px; }
        .alat-cetak {
            max-width: 210mm; margin: 0 auto 12px; padding: 10px 14px;
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
            background: #fffdf8; border: 1px solid var(--krem-garis); border-radius: 10px;
            font-size: 12px; color: #4b463d;
        }
        .alat-cetak a { color: var(--aksen-gelap); text-decoration: none; font-weight: 600; }
        .alat-cetak button {
            border: 0; border-radius: 8px; background: var(--aksen); color: #fff;
            padding: 7px 14px; font-weight: 700; font-size: 12px; cursor: pointer;
        }
        .kertas { width: 210mm; margin: 0 auto; background: #ffffff; }
        @media screen { .kertas { min-height: 297mm; } }
        .dokumen { padding: 10mm 12mm 8mm; position: relative; }
        .dokumen-kaki {
            margin-top: 6px; padding-top: 4px; border-top: 1px solid var(--krem-garis);
            page-break-inside: avoid;
            font-size: 7.8pt; color: var(--redup); line-height: 1.4;
        }
        .dokumen-kaki strong { color: var(--tinta); }

        /* Kop surat */
        .kop { margin-bottom: 8px; }
        .kop-tabel { width: 100%; border-collapse: collapse; }
        .kop-tabel td { vertical-align: middle; border: 0; padding: 0; }
        .kop-logo { width: 74px; }
        .kop-logo img { display: block; width: 66px; max-height: 74px; object-fit: contain; }
        .kop-teks { text-align: center; }
        .kop-jenis { font-size: 8.6pt; letter-spacing: 1.4px; text-transform: uppercase; margin: 0; color: var(--redup); }
        .kop-nama { font-size: 15.5pt; font-weight: bold; text-transform: uppercase; margin: 1px 0 2px; color: var(--aksen-gelap); letter-spacing: 0.6px; }
        .kop-nama-serif { font-family: "DejaVu Serif", Georgia, serif; }
        .kop-alamat { font-size: 8.2pt; margin: 0; color: #4b463d; }
        .kop-kontak { font-size: 8.2pt; margin: 1px 0 0; color: var(--redup); }
        .kop-garis { border: 0; border-top: 2.5pt double var(--aksen-gelap); margin: 5px 0 0; }
        .kop-garis-emas { border: 0; border-top: 1.2pt solid var(--emas); margin: 3px 0 0; }

        /* Kop modern minimalis */
        .tpl-modern_minimalis .kop { border-bottom: 2px solid var(--aksen); padding-bottom: 8px; }
        .tpl-modern_minimalis .kop-teks { text-align: left; }
        .tpl-modern_minimalis .kop-nama { font-size: 14pt; letter-spacing: 0; color: var(--tinta); }
        .tpl-modern_minimalis .kop-logo { width: 58px; }
        .tpl-modern_minimalis .kop-logo img { width: 50px; max-height: 56px; }
        .tpl-modern_minimalis .kop-jenis { color: var(--aksen); font-weight: bold; letter-spacing: 1.8px; }
        .tpl-modern_minimalis .kop-garis { border-top: 0; margin: 0; }
        .tpl-modern_minimalis .judul-blok { text-align: left; border-left: 4px solid var(--aksen); padding-left: 10px; margin: 10px 0 9px; }
        .tpl-modern_minimalis .judul-blok h1 { text-align: left; letter-spacing: 0.4px; }
        .tpl-modern_minimalis .judul-blok .judul-nomor { text-align: left; }
        .tpl-modern_minimalis .judul-blok .judul-keterangan { text-align: left; }

        /* Kop elegan berbingkai */
        .tpl-elegan_bingkai .kop { text-align: center; border-top: 2pt solid var(--aksen-gelap); border-bottom: 2pt solid var(--aksen-gelap); padding: 8px 6px 6px; position: relative; }
        .tpl-elegan_bingkai .kop::after { content: ""; display: block; border-bottom: 0.7pt solid var(--emas); margin-top: 5px; }
        .tpl-elegan_bingkai .kop-nama { font-family: "DejaVu Serif", Georgia, serif; font-size: 16pt; letter-spacing: 1.2px; }
        .tpl-elegan_bingkai .kop-jenis { color: var(--emas); letter-spacing: 2px; }
        .tpl-elegan_bingkai .kop-garis { display: none; }
        .tpl-elegan_bingkai .judul-blok { margin-top: 12px; }
        .tpl-elegan_bingkai .judul-blok h1 { font-family: "DejaVu Serif", Georgia, serif; letter-spacing: 1.2px; font-size: 13.5pt; }
        .tpl-elegan_bingkai .judul-blok::after { content: ""; display: block; width: 58px; border-top: 1.5pt solid var(--emas); margin: 6px auto 0; }

        /* Judul dokumen */
        .judul-blok { text-align: center; margin: 9px 0 9px; }
        .judul-blok h1 { margin: 0; font-size: 12.4pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.8px; color: var(--aksen-gelap); }
        .judul-nomor { margin: 3px 0 0; font-size: 9.2pt; color: #4b463d; }
        .judul-keterangan { margin: 2px 0 0; font-size: 8.8pt; color: var(--redup); }

        /* Isi dan tabel */
        .isi { font-size: 10.2pt; }
        .isi p { margin: 0 0 6px; }
        .isi .paragraf { text-align: justify; }
        .tabel-data { width: 100%; border-collapse: collapse; margin: 2px 0 4px; font-size: 9.2pt; }
        .tabel-data th {
            background: var(--aksen-lembut); color: var(--aksen-gelap); text-align: left;
            font-size: 7.9pt; text-transform: uppercase; letter-spacing: 0.5px;
            padding: 5px 6px; border-top: 1px solid var(--aksen-garis); border-bottom: 1.2px solid var(--aksen);
        }
        .tabel-data td { padding: 4px 6px; border-bottom: 0.6px solid #e8e0d2; vertical-align: top; overflow-wrap: anywhere; }
        .tabel-data tbody tr:nth-child(even) td { background: #fcfaf6; }
        .tabel-data thead { display: table-header-group; }
        .tabel-data tr { page-break-inside: avoid; }
        .tabel-data .kanan { text-align: right; }
        .tabel-data .tengah { text-align: center; }
        .tabel-data .tebal { font-weight: bold; }
        .tabel-data tfoot td { font-weight: bold; background: var(--aksen-lembut); border-top: 1.2px solid var(--aksen); }
        .tabel-identitas { width: 100%; border-collapse: collapse; margin: 2px 0 4px; font-size: 9.8pt; }
        .tabel-identitas td { padding: 2px 3px; vertical-align: top; border-bottom: 0.5px solid #efe8db; overflow-wrap: anywhere; }
        .tabel-identitas td.label { width: 32%; color: var(--redup); }
        .tabel-identitas td.titik { width: 10px; color: var(--redup); }
        .kotak { border: 0.9px solid var(--aksen-garis); background: var(--krem); padding: 5px 8px; margin: 4px 0; font-size: 9.3pt; }
        .kotak-tegas { border-left: 3px solid var(--aksen); }
        .ringkasan { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 6px -6px 8px; }
        .ringkasan td { width: 33.33%; border: 0.9px solid var(--aksen-garis); background: var(--krem); padding: 8px 10px; vertical-align: top; }
        .ringkasan .label { font-size: 8.2pt; letter-spacing: 0.2px; color: var(--redup); margin: 0; }
        .ringkasan .nilai { font-size: 13pt; font-weight: bold; color: var(--aksen-gelap); margin: 2px 0 0; }
        .bagian-judul { margin: 6px 0 2px; font-size: 10pt; font-weight: bold; color: var(--aksen-gelap); text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid var(--aksen-garis); padding-bottom: 2px; }
        .daftar-tegas { margin: 4px 0 8px; padding-left: 16px; }
        .daftar-tegas li { margin-bottom: 5px; }
        .teks-kecil { font-size: 8.2pt; color: var(--redup); }
        .teks-redup { color: var(--redup); }
        .teks-tebal { font-weight: bold; }
        .teks-miring { font-style: italic; }
        .kode { font-family: "DejaVu Sans Mono", monospace; font-size: 8.6pt; }
        .page-break { page-break-before: always; }

        /* Blok tanda tangan */
        .ttd-baris { width: 100%; border-collapse: collapse; margin-top: 12px; page-break-inside: avoid; }
        .ttd-baris td { vertical-align: top; border: 0; padding: 0; }
        .ttd-kiri { width: 46%; padding-right: 12px !important; }
        .ttd-kanan { width: 54%; text-align: center; }
        .ttd-kotak { border: 0.8px solid var(--aksen-garis); background: var(--krem); padding: 8px 9px; text-align: left; font-size: 8.4pt; }
        .ttd-kotak img { display: block; width: 90px; height: 90px; margin: 4px 0; }
        .ttd-url { word-break: break-all; font-size: 7.4pt; color: var(--redup); }
        .ttd-tempat { margin: 0; font-size: 9.4pt; }
        .ttd-jabatan { margin: 1px 0 0; font-size: 9.4pt; }
        .ttd-ruang { height: 46px; }
        .ttd-nama { margin: 0; font-size: 9.8pt; font-weight: bold; text-decoration: underline; }
        .ttd-ket { margin: 1px 0 0; font-size: 8.2pt; color: var(--redup); }
        .ttd-ganda { width: 100%; border-collapse: collapse; margin-top: 14px; page-break-inside: avoid; }
        .ttd-ganda td { width: 50%; text-align: center; vertical-align: top; padding: 0 8px; border: 0; }
        .tembusan { margin-top: 8px; font-size: 8.6pt; color: #4b463d; }
        .tembusan p { margin: 0 0 2px; font-weight: bold; }
        .tembusan ol { margin: 0; padding-left: 16px; }

        /* Kwitansi dan invoice */
        .keuangan-kepala { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        .keuangan-kepala td { border: 0; padding: 0; vertical-align: top; }
        .keuangan-judul { font-family: "DejaVu Serif", Georgia, serif; font-size: 16pt; font-weight: bold; color: var(--aksen-gelap); margin: 0; letter-spacing: 0.4px; }
        .keuangan-subjudul { margin: 2px 0 0; font-size: 8.6pt; color: var(--redup); text-transform: uppercase; letter-spacing: 1px; }
        .keuangan-nomor { text-align: right; }
        .keuangan-nomor .label { font-size: 7.8pt; text-transform: uppercase; letter-spacing: 0.6px; color: var(--redup); margin: 0; }
        .keuangan-nomor .nomor { font-family: "DejaVu Sans Mono", monospace; font-size: 11pt; font-weight: bold; color: var(--aksen-gelap); margin: 2px 0 0; }
        .keuangan-nomor .tanggal { font-size: 8.8pt; color: #4b463d; margin: 2px 0 0; }
        .kwitansi-kotak { border: 1.6pt solid var(--aksen); padding: 12px 14px 10px; }
        .kwitansi-kotak-dalam { border: 0.7pt solid var(--aksen-garis); padding: 10px 12px; }
        .kwitansi-baris { width: 100%; border-collapse: collapse; margin-top: 4px; font-size: 9.8pt; }
        .kwitansi-baris td { padding: 4px 3px; vertical-align: top; border-bottom: 0.7px solid #ded4c2; }
        .kwitansi-baris td.label { width: 31%; color: var(--redup); }
        .kwitansi-baris td.titik { width: 10px; color: var(--redup); }
        .kwitansi-baris td.nilai { font-weight: bold; color: var(--tinta); }
        .kwitansi-jumlah { margin-top: 8px; border: 1pt solid var(--aksen); background: var(--aksen-lembut); padding: 7px 10px; }
        .kwitansi-jumlah .label { font-size: 8pt; text-transform: uppercase; letter-spacing: 0.8px; color: var(--redup); margin: 0; }
        .kwitansi-jumlah .angka { font-size: 15pt; font-weight: bold; color: var(--aksen-gelap); margin: 2px 0 0; }
        .terbilang { margin-top: 4px; border: 0.8px dashed var(--aksen-garis); background: var(--krem); padding: 4px 6px; font-size: 9.2pt; font-style: italic; color: #3d3a32; }
        .kwitansi-kaki { width: 100%; border-collapse: collapse; margin-top: 6px; page-break-inside: avoid; }
        .kwitansi-kaki td { vertical-align: bottom; border: 0; padding: 0; }
        .kwitansi-kaki .catatan { width: 55%; padding-right: 12px; font-size: 8.2pt; color: var(--redup); }
        .kwitansi-kaki .ttd { width: 45%; text-align: center; font-size: 9.2pt; }
        .kwitansi-kaki .ttd .ruang { height: 32px; }
        .kwitansi-kaki .ttd .nama { font-weight: bold; text-decoration: underline; }
        .kwitansi-kaki .ttd .jabatan { color: var(--redup); font-size: 8.6pt; }

        /* Kwitansi modern tabel */
        .tpl-modern_tabel .kwitansi-kotak,
        .tpl-modern_tabel .kwitansi-kotak-dalam { border: 0; padding: 0; }
        .tpl-modern_tabel .keuangan-judul { font-family: "DejaVu Sans", Arial, sans-serif; font-size: 15pt; }
        .tpl-modern_tabel .keuangan-kepala { border-top: 4px solid var(--aksen); padding-top: 9px; border-bottom: 1px solid var(--krem-garis); padding-bottom: 8px; }
        .tpl-modern_tabel .keuangan-nomor .nomor { background: var(--aksen-lembut); display: inline-block; padding: 2px 7px; border-radius: 4px; }
        .tpl-modern_tabel .kwitansi-baris td { border-bottom: 0.6px solid #ece5d8; padding: 6px 2px; }
        .tpl-modern_tabel .kwitansi-baris td.label { color: var(--redup); }
        .tpl-modern_tabel .kwitansi-jumlah { border: 0; border-top: 1.6pt solid var(--aksen); border-bottom: 1.6pt solid var(--aksen); background: #fbf8f2; text-align: right; }
        .tpl-modern_tabel .kwitansi-jumlah .angka { font-size: 16pt; }
        .tpl-modern_tabel .terbilang { border: 0; border-left: 3px solid var(--aksen); border-radius: 0; background: var(--aksen-lembut); }

        /* Kwitansi elegan berbingkai */
        .tpl-elegan_bingkai.jenis-keuangan .kertas { padding: 3mm; }
        .tpl-elegan_bingkai.jenis-keuangan .dokumen { border: 1.6pt solid var(--aksen-gelap); padding: 5mm 7mm; position: relative; }
        .tpl-elegan_bingkai.jenis-keuangan .dokumen::before { content: ""; position: absolute; top: 4px; left: 4px; right: 4px; bottom: 4px; border: 0.7pt solid var(--emas); pointer-events: none; }
        .tpl-elegan_bingkai.jenis-keuangan .keuangan-judul { font-family: "DejaVu Serif", Georgia, serif; text-align: center; font-size: 17pt; }
        .tpl-elegan_bingkai.jenis-keuangan .keuangan-kepala { text-align: center; }
        .tpl-elegan_bingkai.jenis-keuangan .keuangan-kepala td { display: block; width: 100%; text-align: center; }
        .tpl-elegan_bingkai.jenis-keuangan .keuangan-nomor { text-align: center; margin-top: 4px; padding-bottom: 6px; border-bottom: 1pt solid var(--emas); }
        .tpl-elegan_bingkai.jenis-keuangan .kwitansi-kotak,
        .tpl-elegan_bingkai.jenis-keuangan .kwitansi-kotak-dalam { border: 0; padding: 0; }
        .tpl-elegan_bingkai.jenis-keuangan .kwitansi-jumlah { border: 1.2pt solid var(--aksen-gelap); background: var(--krem); text-align: center; }
        .tpl-elegan_bingkai.jenis-keuangan .kwitansi-jumlah .angka { font-family: "DejaVu Serif", Georgia, serif; font-size: 17pt; }
        .tpl-elegan_bingkai.jenis-keuangan .terbilang { border: 0; background: transparent; text-align: center; border-top: 0.6pt solid var(--krem-garis); border-bottom: 0.6pt solid var(--krem-garis); }
        .tpl-elegan_bingkai.isian-bingkai .dokumen { border: 1.4pt solid var(--aksen-gelap); padding: 8mm 9mm; }
        .tpl-elegan_bingkai.isian-bingkai .dokumen::before { content: ""; position: absolute; top: 4px; left: 4px; right: 4px; bottom: 4px; border: 0.6pt solid var(--emas); pointer-events: none; }

        /* Blok pembayaran invoice */
        .blok-bayar { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin: 6px -8px 2px; }
        .blok-bayar td { width: 50%; border: 0.9px solid var(--aksen-garis); background: var(--krem); padding: 5px 6px; vertical-align: top; font-size: 8.8pt; }
        .blok-bayar .judul { font-weight: bold; color: var(--aksen-gelap); text-transform: uppercase; font-size: 8pt; letter-spacing: 0.6px; margin: 0 0 3px; }
        .qris-tempat { border: 0.9px dashed var(--aksen); background: #fff; height: 60px; text-align: center; font-size: 7.6pt; color: var(--redup); padding-top: 16px; margin-top: 4px; }
        .qris-tempat img { max-width: 70px; max-height: 70px; margin-top: 5px; }

        /* Pratinjau di layar */
        @media screen {
            body.layar { background: #e7e2d8; }
            body.layar .kertas { box-shadow: 0 4px 18px rgba(31, 42, 34, 0.14); }
        }
        @media print {
            .tanpa-cetak { display: none !important; }
            body, body.layar { background: #fff !important; }
            .kertas { width: auto; min-height: 0; margin: 0; box-shadow: none !important; }
            .dokumen { padding: 9mm 11mm 8mm; }
            .tpl-elegan_bingkai.isian-bingkai .kertas { padding: 5mm; }
        }
        @media screen and (max-width: 767px) {
            .kertas { width: 100%; min-height: 0; }
            .dokumen { padding: 16px 14px 20px; }
            .kop-teks, .judul-blok h1 { font-size: 12pt; }
            .kop-nama { font-size: 12.5pt; }
            .tabel-data { font-size: 8.4pt; }
            .tabel-data th, .tabel-data td { padding: 4px 4px; }
            .kwitansi-baris td.label { width: 36%; }
        }
    </style>
</head>
<body class="{{ $pdf ? '' : 'layar' }} jenis-{{ $jenisDokumen }} tpl-{{ $kelasTemplat }} {{ $bingkai && $jenisDokumen !== 'keuangan' ? 'isian-bingkai' : '' }}">
    @if (! $pdf)
        <div class="tanpa-cetak" style="padding:14px 10px 0">
            <div class="alat-cetak">
                <div>
                    <a href="{{ url()->previous() }}">&larr; Kembali</a>
                    <span style="margin:0 6px;color:#b9ad97">|</span>
                    {{ $labelTemplat }} &middot; Aksen {{ $dokumen['aksen_label'] }}
                    @if ($dokumen['tampilkan_logo'])
                        &middot; Logo tampil
                    @else
                        &middot; Tanpa logo
                    @endif
                </div>
                <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
            </div>
        </div>
    @endif

    <div class="pratinjau-latar" style="{{ $pdf ? 'padding:0;background:#fff' : '' }}">
        <div class="kertas">
            <div class="dokumen">
                @yield('konten')

                <div class="dokumen-kaki">
                    <strong>{{ $sistem->nama_institusi }}</strong>
                    @if ($sistem->alamat)
                        &middot; {{ $sistem->alamat }}
                    @endif
                    @if ($sistem->telepon)
                        &middot; Telp. {{ $sistem->telepon }}
                    @endif
                    @if ($sistem->email)
                        &middot; {{ $sistem->email }}
                    @endif
                    @if (! empty($dokumen['footer']))
                        <br>{{ $dokumen['footer'] }}
                    @endif
                </div>
            </div>
        </div>
    </div>
</body>
</html>
