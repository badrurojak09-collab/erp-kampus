@php
    $qr = $qrDataUri ?? null;
    $url = $verifikasiUrl ?? null;
    $tempatTanggal = $tempatTanggal ?? null;
    $penandatangan = $penandatangan ?? [];
    $labelQr = $labelQr ?? 'Verifikasi keaslian dokumen';
@endphp

<table class="ttd-baris">
    <tr>
        <td class="ttd-kiri">
            @if ($qr)
                <div class="ttd-kotak" style="width:128px">
                    <strong>{{ $labelQr }}</strong>
                    <img src="{{ $qr }}" alt="QR verifikasi" style="width:96px;height:96px">
                    <div class="teks-kecil">Pindai QR untuk memeriksa keaslian dokumen.</div>
                </div>
            @endif
        </td>
        <td class="ttd-kanan">
            @foreach ($penandatangan as $orang)
                @if (! $loop->first)
                    <div style="height:10px"></div>
                @endif
                @if (! empty($orang['tempat_tanggal']))
                    <p class="ttd-tempat">{{ $orang['tempat_tanggal'] }}</p>
                @endif
                @if (! empty($orang['jabatan']))
                    <p class="ttd-jabatan">{{ $orang['jabatan'] }}</p>
                @endif
                <div class="ttd-ruang"></div>
                <p class="ttd-nama">{{ $orang['nama'] ?? '........................' }}</p>
                @if (! empty($orang['keterangan']))
                    <p class="ttd-ket">{{ $orang['keterangan'] }}</p>
                @endif
            @endforeach
        </td>
    </tr>
</table>
@if ($url)
    <p class="ttd-url" style="margin:4px 0 0;word-break:break-all;overflow-wrap:anywhere;font-size:7.2pt">{{ $url }}</p>
@endif
