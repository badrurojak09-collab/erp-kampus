@php
    $tabCms = [
        ['label' => 'Identitas & Kontak', 'rute' => 'konten-website.edit', 'aktif' => ['konten-website.*']],
        ['label' => 'Hero & Tampilan', 'rute' => 'cms.pengaturan.edit', 'aktif' => ['cms.pengaturan.*']],
        ['label' => 'Statistik', 'rute' => 'cms.statistik.index', 'aktif' => ['cms.statistik.*']],
        ['label' => 'Program Studi', 'rute' => 'cms.prodi.index', 'aktif' => ['cms.prodi.*']],
        ['label' => 'Fasilitas', 'rute' => 'cms.fasilitas.index', 'aktif' => ['cms.fasilitas.*']],
        ['label' => 'Berita & Agenda', 'rute' => 'cms.artikel.index', 'aktif' => ['cms.artikel.*']],
    ];
@endphp

<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <nav class="flex flex-wrap gap-1.5" aria-label="Menu CMS Landing Page">
        @foreach ($tabCms as $tab)
            <a href="{{ route($tab['rute']) }}"
               class="rounded-xl px-3.5 py-2 text-xs font-semibold transition-colors sm:text-sm {{ request()->routeIs($tab['aktif']) ? 'bg-indigo-600 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                {{ $tab['label'] }}
            </a>
        @endforeach
    </nav>

    <a href="{{ route('cms.pratinjau') }}" target="_blank" rel="noopener"
       class="rounded-xl border border-indigo-200 bg-indigo-50 px-3.5 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 sm:text-sm">
        Pratinjau Landing Page &nearr;
    </a>
</div>
