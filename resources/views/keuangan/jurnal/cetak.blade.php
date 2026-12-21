@extends('layouts.cetak')

@section('judul', 'Jurnal Umum')

@section('jenis', 'keuangan')

@section('konten')
    @php
        $sistem = \App\Models\PengaturanSistem::aktif();
        $dok = $sistem->dokumenConfig();
    @endphp

    @include('partials.kop', ['kopSistem' => $sistem, 'dok' => $dok])

    <div class="judul-blok">
        <h1>Jurnal Umum</h1>
        <p class="judul-keterangan">
            Periode {{ \Illuminate\Support\Carbon::parse($filter['dari'])->format('d/m/Y') }} – {{ \Illuminate\Support\Carbon::parse($filter['sampai'])->format('d/m/Y') }}
            @if ($akunTerpilih) &middot; Akun {{ $akunTerpilih->kode }} {{ $akunTerpilih->nama }} @endif
        </p>
    </div>

    @forelse ($daftar as $item)
        <h2 class="bagian-judul">{{ $item->nomor }} &middot; {{ $item->tanggal?->format('d/m/Y') }} &middot; {{ $item->label_sumber }}</h2>
        <p class="teks-kecil" style="margin-bottom:4px">{{ $item->keterangan }}</p>
        <table class="tabel-data" style="font-size:8.6pt">
            <thead>
                <tr>
                    <th style="width:12%">Kode</th>
                    <th>Akun</th>
                    <th class="kanan" style="width:18%">Debit</th>
                    <th class="kanan" style="width:18%">Kredit</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($item->detail as $baris)
                    <tr>
                        <td class="kode">{{ $baris->akun?->kode }}</td>
                        <td>{{ $baris->akun?->nama }}</td>
                        <td class="kanan">{{ $baris->debit > 0 ? 'Rp '.number_format((float) $baris->debit, 0, ',', '.') : '-' }}</td>
                        <td class="kanan">{{ $baris->kredit > 0 ? 'Rp '.number_format((float) $baris->kredit, 0, ',', '.') : '-' }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td colspan="2" class="kanan"><strong>Total</strong></td>
                    <td class="kanan"><strong>Rp {{ number_format($item->total_debit, 0, ',', '.') }}</strong></td>
                    <td class="kanan"><strong>Rp {{ number_format($item->total_kredit, 0, ',', '.') }}</strong></td>
                </tr>
            </tbody>
        </table>
    @empty
        <p class="teks-redup">Tidak ada jurnal pada periode ini.</p>
    @endforelse

    <p class="teks-kecil" style="margin-top:10px">Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB.</p>
@endsection
