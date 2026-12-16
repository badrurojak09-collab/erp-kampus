@php
    $kode = (string) $pendaftaran->kode_daftar_ulang;
    $lebarBar = 0;
    foreach (str_split($kode) as $huruf) {
        $lebarBar += (ord($huruf) % 3) + 3;
    }
@endphp
<div class="cetak-kartu mt-5 rounded-xl border border-slate-300 bg-white p-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-xs uppercase tracking-wide text-slate-500">Kode Daftar Ulang</p>
            <p class="mt-1 font-mono text-2xl font-bold tracking-widest text-slate-900">{{ $kode }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $pendaftaran->nama }} &middot; {{ $pendaftaran->nomor_pendaftaran }}</p>
        </div>
        <button type="button" onclick="window.print()"
                class="cetak-sembunyi rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
            Cetak Kartu Daftar Ulang
        </button>
    </div>

    <div class="mt-4 overflow-hidden rounded-lg bg-white">
        <svg viewBox="0 0 {{ $lebarBar + 8 }} 60" class="h-20 w-full max-w-sm" role="img" aria-label="Barcode kode daftar ulang {{ $kode }}">
            @php $x = 4; @endphp
            @foreach (str_split($kode) as $huruf)
                @php
                    $lebar = (ord($huruf) % 3) + 1;
                @endphp
                <rect x="{{ $x }}" y="4" width="{{ $lebar }}" height="44" fill="#0f172a"/>
                @php $x += $lebar + 2; @endphp
            @endforeach
        </svg>
    </div>
    <p class="mt-2 text-xs text-slate-500">Tunjukkan atau cetak kartu ini, lalu masukkan kode di formulir daftar ulang untuk verifikasi otomatis.</p>
</div>
