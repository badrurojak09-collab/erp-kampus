@extends('layouts.cetak')

@section('judul', 'Surat Keterangan MBKM '.($mahasiswa?->nim ?? ''))

@section('konten')
    @include('partials.kop')
    <h1 class="mt-6 text-center text-lg font-bold uppercase">Surat Keterangan Mengikuti Program MBKM</h1>
    <p class="mt-1 text-center text-sm text-slate-600">Nomor: SK-MBKM/{{ str_pad((string) $pendaftar->id, 3, '0', STR_PAD_LEFT) }}/{{ $pendaftar->program?->tahunAkademik?->tahun ?? now()->year }}</p>

    <div class="mt-6 space-y-4 text-sm leading-relaxed">
        <p>Yang bertanda tangan di bawah ini menerangkan bahwa:</p>
        <table class="ml-4 text-sm">
            <tr><td class="w-44 py-0.5">Nama Mahasiswa</td><td class="py-0.5">: <strong>{{ $mahasiswa?->nama ?? '-' }}</strong></td></tr>
            <tr><td class="py-0.5">NIM</td><td class="py-0.5">: {{ $mahasiswa?->nim ?? '-' }}</td></tr>
            <tr><td class="py-0.5">Program Studi</td><td class="py-0.5">: {{ $mahasiswa?->prodi?->nama ?? '-' }}</td></tr>
            <tr><td class="py-0.5">Fakultas</td><td class="py-0.5">: {{ $mahasiswa?->prodi?->fakultas?->nama ?? '-' }}</td></tr>
        </table>

        <p>Adalah benar peserta Program Merdeka Belajar Kampus Merdeka (MBKM) berikut:</p>
        <table class="ml-4 text-sm">
            <tr><td class="w-44 py-0.5">Program</td><td class="py-0.5">: <strong>{{ $pendaftar->program?->nama ?? '-' }}</strong></td></tr>
            <tr><td class="py-0.5">Jenis</td><td class="py-0.5">: {{ $pendaftar->program?->label_jenis ?? '-' }}</td></tr>
            <tr><td class="py-0.5">Mitra</td><td class="py-0.5">: {{ $pendaftar->program?->mitra ?? '-' }}</td></tr>
            <tr><td class="py-0.5">Periode</td><td class="py-0.5">: {{ $pendaftar->program?->tanggal_mulai?->format('d/m/Y') ?? '-' }} s.d. {{ $pendaftar->program?->tanggal_selesai?->format('d/m/Y') ?? '-' }}</td></tr>
            <tr><td class="py-0.5">Dosen Pembimbing</td><td class="py-0.5">: {{ $pendaftar->dosenPembimbing?->nama ?? '-' }}</td></tr>
            <tr><td class="py-0.5">Status</td><td class="py-0.5">: {{ $pendaftar->label_status }}</td></tr>
        </table>

        @if ($pendaftar->konversi->where('status', 'disetujui')->isNotEmpty())
            <p class="pt-2">Mata kuliah yang diakui melalui konversi MBKM:</p>
            <table class="w-full border-collapse text-sm">
                <thead>
                    <tr class="border-b border-slate-300 text-left">
                        <th class="py-1.5">Kode</th>
                        <th class="py-1.5">Mata Kuliah</th>
                        <th class="py-1.5">SKS</th>
                        <th class="py-1.5">Nilai</th>
                        <th class="py-1.5">Huruf</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pendaftar->konversi->where('status', 'disetujui') as $item)
                        <tr class="border-b border-slate-100">
                            <td class="py-1.5">{{ $item->mataKuliah?->kode ?? '-' }}</td>
                            <td class="py-1.5">{{ $item->mataKuliah?->nama ?? '-' }}</td>
                            <td class="py-1.5">{{ $item->sks }}</td>
                            <td class="py-1.5">{{ $item->nilai_angka !== null ? number_format($item->nilai_angka, 2, ',', '.') : '-' }}</td>
                            <td class="py-1.5">{{ $item->nilai_huruf ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <p>Surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.</p>
    </div>

    <div class="mt-10 flex flex-wrap items-end justify-between gap-6 text-sm">
        <div class="text-xs text-slate-600">
            @if ($qrDataUri)
                <p class="mb-1 font-medium text-slate-800">Verifikasi keaslian surat</p>
                <img src="{{ $qrDataUri }}" alt="QR verifikasi" width="110" height="110" class="h-24 w-24">
                <p class="mt-1 max-w-xs break-all text-[9px]">{{ $verifikasiUrl }}</p>
            @endif
        </div>
        <div class="text-center">
            <p>{{ now()->locale('id')->translatedFormat('d F Y') }}</p>
            <p>Biro Akademik</p>
            <div class="h-16"></div>
            <p class="font-semibold underline">Admin Akademik</p>
        </div>
    </div>
@endsection
