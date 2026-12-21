@extends('layouts.cetak')

@section('judul', 'Laporan Siklus PPEPP')

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $sistem->dokumenConfig();
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>Laporan Siklus PPEPP (SPMI)</h1>
        <p class="judul-nomor">{{ $siklus->nama }} &middot; {{ $siklus->periode }}</p>
        <p class="judul-keterangan">
            Tahun akademik: {{ $siklus->tahunAkademik?->label ?? '-' }} &middot; Status: {{ $siklus->label_status }} &middot; Progres: {{ $siklus->persentase_progres }}%
        </p>
    </div>

    @forelse ($items as $item)
        <div class="kotak" style="page-break-inside:avoid">
            <p style="margin:0 0 4px;font-weight:bold;color:var(--aksen-gelap)">{{ $loop->iteration }}. {{ $item->standar?->kode }} - {{ $item->standar?->nama }}</p>
            @if ($item->indikator)
                <p class="teks-kecil" style="margin:0 0 4px">Indikator: {{ $item->indikator->pernyataan }}</p>
            @endif
            <table class="tabel-data" style="margin:0;font-size:8.4pt">
                <tbody>
                    <tr><td class="tebal" style="width:18%;background:#fff">Penetapan</td><td style="background:#fff">Target {{ number_format((float) $item->target, 2, ',', '.') }} {{ $item->satuan }}; PJ {{ $item->pegawai?->nama ?? '-' }}; jadwal {{ $item->jadwal_mulai?->format('d/m/Y') ?? '-' }} s.d. {{ $item->jadwal_selesai?->format('d/m/Y') ?? '-' }}</td></tr>
                    <tr><td class="tebal" style="background:#fff">Pelaksanaan</td><td style="background:#fff">Realisasi {{ $item->realisasi !== null ? number_format((float) $item->realisasi, 2, ',', '.').' '.$item->satuan : '-' }}; capaian {{ $item->persentase_capaian !== null ? number_format($item->persentase_capaian, 1, ',', '.').'%' : '-' }}; {{ $item->catatan_pelaksanaan ?: '-' }}</td></tr>
                    <tr><td class="tebal" style="background:#fff">Evaluasi</td><td style="background:#fff">{{ $item->tercapai === null ? 'Belum dievaluasi' : ($item->tercapai ? 'Tercapai' : 'Tidak tercapai') }}; analisis: {{ $item->analisis_evaluasi ?: '-' }}; rekomendasi: {{ $item->rekomendasi_evaluasi ?: '-' }}</td></tr>
                    <tr><td class="tebal" style="background:#fff">Pengendalian</td><td style="background:#fff">{{ $item->tindakan_koreksi ?: '-' }}; PJ {{ $item->pengendalianPegawai?->nama ?? '-' }}; tenggat {{ $item->tenggat?->format('d/m/Y') ?? '-' }}; status {{ $item->label_status_pengendalian }}; tindak lanjut: {{ $item->tindak_lanjut ?: '-' }}; verifikasi: {{ $item->verifikasi_catatan ?: '-' }}</td></tr>
                    <tr><td class="tebal" style="background:#fff">Peningkatan</td><td style="background:#fff">{{ $item->rencana_peningkatan ?: '-' }}</td></tr>
                </tbody>
            </table>
        </div>
    @empty
        <div class="kotak" style="text-align:center">Belum ada sasaran PPEPP.</div>
    @endforelse

    <p class="teks-kecil" style="margin-top:10px">Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB.</p>
@endsection
