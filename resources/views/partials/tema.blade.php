@php
    $temaAktif = $temaAktif ?? \App\Models\PengaturanSistem::temaAktif();
    $primer = [];
    foreach (['50', '100', '200', '300', '400', '500', '600', '700', '800', '900', '950'] as $tingkat) {
        $primer[] = '--color-indigo-'.$tingkat.': '.($temaAktif['primer_'.$tingkat] ?? '#234b39').';';
    }
@endphp
<meta name="theme-color" content="{{ $temaAktif['latar'] ?? '#f5efe3' }}">
<style id="tema-aktif">
:root {
    --tema-latar: {{ $temaAktif['latar'] ?? '#f5efe3' }};
    --tema-latar-lembut: {{ $temaAktif['latar_lembut'] ?? '#faf6ee' }};
    --tema-permukaan: {{ $temaAktif['permukaan'] ?? '#fffdf8' }};
    --tema-garis: {{ $temaAktif['garis'] ?? '#e5dccb' }};
    --tema-garis-kuat: {{ $temaAktif['garis_kuat'] ?? '#d3c7b2' }};
    --tema-teks: {{ $temaAktif['teks'] ?? '#2b2a23' }};
    --tema-judul: {{ $temaAktif['judul'] ?? '#1f2a22' }};
    --tema-teks-lembut: {{ $temaAktif['teks_lembut'] ?? '#6b6559' }};
    --tema-teks-redup: {{ $temaAktif['teks_redup'] ?? '#8c8473' }};
    --tema-emas: {{ $temaAktif['emas'] ?? '#b8874b' }};
    --tema-utama: {{ $temaAktif['primer_600'] ?? '#234b39' }};
    --tema-utama-hover: {{ $temaAktif['primer_700'] ?? '#1a3a2c' }};
    --tema-utama-gelap: {{ $temaAktif['primer_800'] ?? '#153024' }};
    --tema-utama-lembut: {{ $temaAktif['primer_100'] ?? '#e2ece3' }};
    --tema-utama-paling-lembut: {{ $temaAktif['primer_50'] ?? '#f0f5f0' }};
    --tema-utama-garis: {{ $temaAktif['primer_200'] ?? '#c5d9ca' }};
    {!! implode("\n    ", $primer) !!}
}
</style>
