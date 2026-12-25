@php
    $kopSistem = $kopSistem ?? \App\Models\PengaturanSistem::aktif();
    $dok = $dok ?? $kopSistem->dokumenConfig();
    $tampilLogo = ! empty($dok['tampilkan_logo']);
    $logoKop = $tampilLogo ? ($kopSistem->logo_data_uri ?? $kopSistem->logo_url) : null;
    $templatKop = $dok['templat_surat'];
@endphp

<div class="kop">
    @if ($templatKop === 'elegan_bingkai')
        <p class="kop-jenis">{{ $kopSistem->label_jenis }}</p>
        <p class="kop-nama">{{ $kopSistem->nama_institusi }}</p>
        @if ($kopSistem->alamat)
            <p class="kop-alamat">{{ $kopSistem->alamat }}</p>
        @endif
        @if ($kopSistem->telepon || $kopSistem->email)
            <p class="kop-kontak">
                @if ($kopSistem->telepon) Telp. {{ $kopSistem->telepon }} @endif
                @if ($kopSistem->telepon && $kopSistem->email) &middot; @endif
                @if ($kopSistem->email) {{ $kopSistem->email }} @endif
            </p>
        @endif
    @else
        <table class="kop-tabel">
            <tr>
                @if ($logoKop)
                    <td class="kop-logo"><img src="{{ $logoKop }}" alt="Logo {{ $kopSistem->nama_institusi }}"></td>
                @else
                    <td class="kop-logo" style="background: var(--krem); display: flex; align-items: center; justify-content: center; color: var(--redup); font-size: 10px;">
                        <span>Logo</span>
                    </td>
                @endif
                <td class="kop-teks">
                    <p class="kop-jenis">{{ $kopSistem->label_jenis }}</p>
                    <p class="kop-nama {{ $templatKop === 'klasik_resmi' ? 'kop-nama-serif' : '' }}">{{ $kopSistem->nama_institusi }}</p>
                    @if ($kopSistem->alamat)
                        <p class="kop-alamat">{{ $kopSistem->alamat }}</p>
                    @endif
                    @if ($kopSistem->telepon || $kopSistem->email)
                        <p class="kop-kontak">
                            @if ($kopSistem->telepon) Telp. {{ $kopSistem->telepon }} @endif
                            @if ($kopSistem->telepon && $kopSistem->email) &middot; @endif
                            @if ($kopSistem->email) {{ $kopSistem->email }} @endif
                        </p>
                    @endif
                </td>
                @if ($logoKop && $templatKop === 'klasik_resmi')
                    <td class="kop-logo" style="width:74px"></td>
                @endif
            </tr>
        </table>
        @if ($templatKop === 'klasik_resmi')
            <hr class="kop-garis">
        @else
            <hr class="kop-garis">
        @endif
    @endif
</div>
