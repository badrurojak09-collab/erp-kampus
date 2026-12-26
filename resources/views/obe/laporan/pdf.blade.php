@extends('layouts.cetak')

@section('judul', 'Laporan OBE '.$prodi->nama)

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $sistem->dokumenConfig();
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>Laporan Evaluasi OBE</h1>
        <p class="judul-keterangan">
            {{ $prodi->nama }} &middot; {{ $tahun?->tahun }} {{ $tahun?->semester }}
            &middot; Dicetak {{ now()->locale('id')->translatedFormat('d F Y') }}
        </p>
    </div>

    <div class="isi">
        <table class="tabel-data" style="font-size:9pt;">
            <thead>
                <tr>
                    <th style="width:20%">CPL</th>
                    <th style="width:35%">Kategori</th>
                    <th class="tengah" style="width:25%">Nilai Rata-rata</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($cplList as $cpl)
                    <tr>
                        <td>{{ $cpl->kode }}</td>
                        <td>{{ str_replace('_', ' ', $cpl->kategori) }}</td>
                        <td class="tengah">{{ $cplNilai[$cpl->id] ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="teks-redup" style="text-align:center">Belum ada data CPL.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
