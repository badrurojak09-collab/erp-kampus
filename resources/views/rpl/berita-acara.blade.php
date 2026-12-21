@extends('layouts.cetak')

@section('judul', 'Berita Acara RPL '.($mahasiswa?->nim ?? ''))

@section('konten')
    @include('partials.kop')
    <h1 class="mt-6 text-center text-lg font-bold uppercase">Berita Acara Penilaian RPL</h1>
    <p class="mt-1 text-center text-sm text-slate-600">Nomor: BA-RPL/{{ str_pad((string) $pengajuan->id, 3, '0', STR_PAD_LEFT) }}/{{ $pengajuan->tanggal_pengajuan?->format('Y') ?? now()->year }}</p>

    <div class="mt-6 space-y-4 text-sm leading-relaxed">
        <p>Pada hari ini, {{ now()->locale('id')->translatedFormat('l, d F Y') }}, telah dilakukan penilaian Rekognisi Pembelajaran Lampau (RPL) untuk:</p>
        <table class="ml-4 text-sm">
            <tr><td class="w-44 py-0.5">Nama Mahasiswa</td><td class="py-0.5">: <strong>{{ $mahasiswa?->nama ?? '-' }}</strong></td></tr>
            <tr><td class="py-0.5">NIM</td><td class="py-0.5">: {{ $mahasiswa?->nim ?? '-' }}</td></tr>
            <tr><td class="py-0.5">Program Studi</td><td class="py-0.5">: {{ $mahasiswa?->prodi?->nama ?? '-' }}</td></tr>
            <tr><td class="py-0.5">Tanggal Pengajuan</td><td class="py-0.5">: {{ $pengajuan->tanggal_pengajuan?->format('d/m/Y') ?? '-' }}</td></tr>
            <tr><td class="py-0.5">Status</td><td class="py-0.5">: {{ $pengajuan->label_status }}</td></tr>
        </table>

        <table class="mt-4 w-full border-collapse text-sm">
            <thead>
                <tr class="border-b border-slate-300 text-left">
                    <th class="py-1.5">No</th>
                    <th class="py-1.5">Mata Kuliah</th>
                    <th class="py-1.5">SKS</th>
                    <th class="py-1.5">Nilai</th>
                    <th class="py-1.5">Rekomendasi</th>
                    <th class="py-1.5">Asesor</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pengajuan->mataKuliah as $indeks => $item)
                    <tr class="border-b border-slate-100">
                        <td class="py-1.5">{{ $indeks + 1 }}</td>
                        <td class="py-1.5">{{ $item->mataKuliah?->kode }} - {{ $item->mataKuliah?->nama }}</td>
                        <td class="py-1.5">{{ $item->sks }}</td>
                        <td class="py-1.5">{{ $item->nilai_angka !== null ? number_format($item->nilai_angka, 2, ',', '.') : '-' }} ({{ $item->nilai_huruf ?? '-' }})</td>
                        <td class="py-1.5">{{ $item->label_rekomendasi }}</td>
                        <td class="py-1.5">{{ $item->asesor?->nama ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if ($pengajuan->catatan)
            <p>Catatan: {{ $pengajuan->catatan }}</p>
        @endif
        <p>Demikian berita acara ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana mestinya.</p>
    </div>

    <div class="mt-10 flex flex-wrap items-end justify-between gap-6 text-sm">
        <div class="text-xs text-slate-600">
            @if ($qrDataUri)
                <p class="mb-1 font-medium text-slate-800">Verifikasi keaslian berita acara</p>
                <img src="{{ $qrDataUri }}" alt="QR verifikasi" width="110" height="110" class="h-24 w-24">
                <p class="mt-1 max-w-xs break-all text-[9px]">{{ $verifikasiUrl }}</p>
            @endif
        </div>
        <div class="flex flex-wrap gap-10 text-center">
            <div>
                <p>{{ $pengajuan->tanggal_pengajuan?->format('d/m/Y') ?? now()->format('d/m/Y') }}</p>
                <p>Asesor</p>
                <div class="h-16"></div>
                <p class="font-semibold underline">{{ $pengajuan->mataKuliah->first()?->asesor?->nama ?? 'Asesor RPL' }}</p>
            </div>
            <div>
                <p>{{ now()->locale('id')->translatedFormat('d F Y') }}</p>
                <p>Admin Akademik</p>
                <div class="h-16"></div>
                <p class="font-semibold underline">{{ $pengajuan->diprosesOleh?->name ?? 'Biro Akademik' }}</p>
            </div>
        </div>
    </div>
@endsection
