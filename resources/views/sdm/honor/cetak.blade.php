@extends('layouts.cetak')

@section('judul', 'Laporan Honor Mengajar')

@section('konten')
    @include('partials.kop')

    <h1 class="mt-6 text-center text-lg font-bold uppercase">Laporan Honor Mengajar</h1>
    <p class="text-center text-sm text-slate-600">
        {{ $tahunAkademik ? 'Tahun Akademik '.$tahunAkademik->label : 'Tahun akademik belum dipilih' }}
        @if ($prodiId)
            &middot; {{ $prodi->firstWhere('id', $prodiId)?->nama }}
        @endif
    </p>

    <div class="mt-6 grid grid-cols-3 gap-4 text-center text-sm">
        <div class="rounded-lg border border-slate-300 px-3 py-2">
            <p class="text-xs text-slate-500">Total SKS</p>
            <p class="text-lg font-bold">{{ $totalSks }}</p>
        </div>
        <div class="rounded-lg border border-slate-300 px-3 py-2">
            <p class="text-xs text-slate-500">Total Jam/Semester</p>
            <p class="text-lg font-bold">{{ number_format($totalJam, 2, ',', '.') }}</p>
        </div>
        <div class="rounded-lg border border-slate-300 px-3 py-2">
            <p class="text-xs text-slate-500">Total Honor/Semester</p>
            <p class="text-lg font-bold">Rp {{ number_format($totalHonor, 0, ',', '.') }}</p>
        </div>
    </div>

    <table class="mt-6 w-full border-collapse text-xs">
        <thead>
            <tr class="border-b border-slate-300 text-left">
                <th class="py-1.5">No</th>
                <th class="py-1.5">NIDN</th>
                <th class="py-1.5">Nama</th>
                <th class="py-1.5">Prodi</th>
                <th class="py-1.5 text-right">Kelas</th>
                <th class="py-1.5 text-right">SKS</th>
                <th class="py-1.5 text-right">Jam/Minggu</th>
                <th class="py-1.5 text-right">Honor/Semester</th>
                <th class="py-1.5 text-right">Honor/Bulan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rekap as $i => $baris)
                <tr class="border-b border-slate-100">
                    <td class="py-1.5">{{ $i + 1 }}</td>
                    <td class="py-1.5">{{ $baris['dosen']->nidn }}</td>
                    <td class="py-1.5">{{ $baris['dosen']->nama }}</td>
                    <td class="py-1.5">{{ $baris['dosen']->prodi?->nama ?? '-' }}</td>
                    <td class="py-1.5 text-right">{{ $baris['jumlah_kelas'] }}</td>
                    <td class="py-1.5 text-right">{{ $baris['total_sks'] }}</td>
                    <td class="py-1.5 text-right">{{ number_format((float) $baris['jam_minggu'], 2, ',', '.') }}</td>
                    <td class="py-1.5 text-right">Rp {{ number_format((float) $baris['honor_semester'], 0, ',', '.') }}</td>
                    <td class="py-1.5 text-right">Rp {{ number_format((float) $baris['honor_bulanan'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="py-2 text-slate-500">Belum ada data honor.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="mt-8 text-xs text-slate-500">Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB.</p>
@endsection
