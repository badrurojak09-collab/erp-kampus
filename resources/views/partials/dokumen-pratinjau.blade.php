@php
    $dokPratinjau = \App\Models\PengaturanSistem::aktif()->dokumenConfig();
@endphp
<div class="rounded-xl border border-indigo-100 bg-indigo-50/70 px-4 py-3 text-xs text-indigo-900">
    <span class="font-semibold">Templat dokumen aktif:</span>
    {{ $dokPratinjau['label_templat_surat'] }} untuk surat dan laporan,
    {{ $dokPratinjau['label_templat_keuangan'] }} untuk kuitansi dan invoice &middot;
    Aksen {{ $dokPratinjau['aksen_label'] }} &middot;
    Logo {{ $dokPratinjau['tampilkan_logo'] ? 'tampil' : 'disembunyikan' }}.
    @if (auth()->user()?->hasRole('super_admin'))
        <a href="{{ route('pengaturan-sistem.edit') }}#templat-dokumen" class="font-semibold text-indigo-700 underline">Ubah di Pengaturan Sistem</a>.
    @endif
</div>
