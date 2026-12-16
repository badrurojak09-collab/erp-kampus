@php
    $kopSistem = $kopSistem ?? \App\Models\PengaturanSistem::aktif();
@endphp

<div class="flex items-center gap-4 border-b-4 border-double border-slate-800 pb-4">
    @if ($kopSistem->logo_data_uri)
        <img src="{{ $kopSistem->logo_data_uri }}" alt="Logo {{ $kopSistem->nama_institusi }}" class="h-20 w-20 shrink-0 object-contain">
    @elseif ($kopSistem->logo_url)
        <img src="{{ $kopSistem->logo_url }}" alt="Logo {{ $kopSistem->nama_institusi }}" class="h-20 w-20 shrink-0 object-contain">
    @endif
    <div class="min-w-0 flex-1 text-center">
        <p class="text-xs font-semibold uppercase tracking-wide">{{ $kopSistem->label_jenis }}</p>
        <p class="text-xl font-bold uppercase">{{ $kopSistem->nama_institusi }}</p>
        @if ($kopSistem->kontak !== '')
            <p class="text-xs text-slate-600">{{ $kopSistem->kontak }}</p>
        @endif
    </div>
</div>
