@extends('layouts.cetak')

@section('judul', 'Notulen RTM')

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $sistem->dokumenConfig();
        $kota = $sistem->alamat ? trim(explode(',', $sistem->alamat)[count(explode(',', $sistem->alamat)) - 1]) : 'Bandung';
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>Notulen Rapat Tinjauan Manajemen</h1>
        <p class="judul-keterangan">{{ $rtm->tanggal?->locale('id')->translatedFormat('d F Y') }} &middot; {{ $rtm->tahunAkademik?->label ?? '-' }}</p>
    </div>

    <div class="isi">
        <h2 class="bagian-judul">Agenda</h2>
        <p style="white-space:pre-line">{{ $rtm->agenda }}</p>

        <h2 class="bagian-judul">Peserta</h2>
        <p style="white-space:pre-line">{{ $rtm->peserta ?: '-' }}</p>

        <h2 class="bagian-judul">Notulen</h2>
        <p style="white-space:pre-line">{{ $rtm->notulen ?: '-' }}</p>

        <h2 class="bagian-judul">Keputusan &amp; Tindak Lanjut</h2>
        <table class="tabel-data" style="font-size:8.4pt;word-break:keep-all;overflow-wrap:normal;hyphens:none">
            <thead>
                <tr>
                    <th class="tengah" style="width:5%">No</th>
                    <th style="width:40%">Uraian</th>
                    <th style="width:23%">Penanggung Jawab</th>
                    <th style="width:12%">Tenggat</th>
                    <th style="width:20%">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rtm->tindakLanjut as $item)
                    <tr>
                        <td class="tengah">{{ $loop->iteration }}</td>
                        <td>{{ $item->uraian }}</td>
                        <td>{{ $item->penanggung_jawab ?? '-' }}</td>
                        <td>{{ $item->tenggat?->format('d/m/Y') ?? '-' }}</td>
                        <td>{{ $item->label_status }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="teks-redup" style="text-align:center">Belum ada tindak lanjut.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @php
        $penandatangan = [[
            'tempat_tanggal' => $kota.', '.($rtm->tanggal?->locale('id')->translatedFormat('d F Y') ?? now()->locale('id')->translatedFormat('d F Y')),
            'jabatan' => 'Pimpinan Rapat',
            'nama' => 'Biro Penjaminan Mutu',
        ]];
    @endphp
    @include('partials.ttd', ['penandatangan' => $penandatangan])
@endsection
