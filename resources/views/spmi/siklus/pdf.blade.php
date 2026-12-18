@extends('layouts.cetak')

@section('judul', 'Laporan Siklus PPEPP')

@section('konten')
    @include('partials.kop')

    <h1 class="mt-6 text-center text-lg font-bold uppercase">Laporan Siklus PPEPP (SPMI)</h1>
    <p class="text-center text-sm text-slate-600">{{ $siklus->nama }} &middot; {{ $siklus->periode }}</p>
    <p class="text-center text-xs text-slate-500">
        Tahun akademik: {{ $siklus->tahunAkademik?->label ?? '-' }} &middot; Status: {{ $siklus->label_status }} &middot; Progres: {{ $siklus->persentase_progres }}%
    </p>

    @forelse ($items as $item)
        <div class="mt-5 rounded-lg border border-slate-300 p-4">
            <p class="text-sm font-semibold">{{ $loop->iteration }}. {{ $item->standar?->kode }} - {{ $item->standar?->nama }}</p>
            @if ($item->indikator)
                <p class="text-xs text-slate-600">Indikator: {{ $item->indikator->pernyataan }}</p>
            @endif
            <table class="mt-2 w-full border-collapse text-xs">
                <tbody>
                    <tr class="border-b border-slate-100"><td class="w-44 py-1 font-semibold">Penetapan</td><td class="py-1">Target {{ number_format((float) $item->target, 2, ',', '.') }} {{ $item->satuan }}; PJ {{ $item->pegawai?->nama ?? '-' }}; jadwal {{ $item->jadwal_mulai?->format('d/m/Y') ?? '-' }} s.d. {{ $item->jadwal_selesai?->format('d/m/Y') ?? '-' }}</td></tr>
                    <tr class="border-b border-slate-100"><td class="py-1 font-semibold">Pelaksanaan</td><td class="py-1">Realisasi {{ $item->realisasi !== null ? number_format((float) $item->realisasi, 2, ',', '.').' '.$item->satuan : '-' }}; capaian {{ $item->persentase_capaian !== null ? number_format($item->persentase_capaian, 1, ',', '.').'%' : '-' }}; {{ $item->catatan_pelaksanaan ?: '-' }}</td></tr>
                    <tr class="border-b border-slate-100"><td class="py-1 font-semibold">Evaluasi</td><td class="py-1">{{ $item->tercapai === null ? 'Belum dievaluasi' : ($item->tercapai ? 'Tercapai' : 'Tidak tercapai') }}; analisis: {{ $item->analisis_evaluasi ?: '-' }}; rekomendasi: {{ $item->rekomendasi_evaluasi ?: '-' }}</td></tr>
                    <tr class="border-b border-slate-100"><td class="py-1 font-semibold">Pengendalian</td><td class="py-1">{{ $item->tindakan_koreksi ?: '-' }}; PJ {{ $item->pengendalianPegawai?->nama ?? '-' }}; tenggat {{ $item->tenggat?->format('d/m/Y') ?? '-' }}; status {{ $item->label_status_pengendalian }}; tindak lanjut: {{ $item->tindak_lanjut ?: '-' }}; verifikasi: {{ $item->verifikasi_catatan ?: '-' }}</td></tr>
                    <tr><td class="py-1 font-semibold">Peningkatan</td><td class="py-1">{{ $item->rencana_peningkatan ?: '-' }}</td></tr>
                </tbody>
            </table>
        </div>
    @empty
        <p class="mt-6 text-center text-sm text-slate-500">Belum ada sasaran PPEPP.</p>
    @endforelse

    <p class="mt-8 text-xs text-slate-500">Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB.</p>
@endsection
