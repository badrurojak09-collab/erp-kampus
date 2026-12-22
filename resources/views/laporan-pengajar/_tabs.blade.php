@php
    $tabDasar = \Illuminate\Support\Arr::except($queryEkspor ?? [], ['bagian', 'saya']);
    $routeTab = $routeTab ?? 'laporan-pengajar.index';
@endphp

<div class="flex flex-wrap gap-1.5 rounded-2xl border border-emerald-200 bg-emerald-50/70 p-1.5">
    @foreach ($daftarBagian as $kunci => $label)
        <a href="{{ route($routeTab, array_merge($tabDasar, ['bagian' => $kunci])) }}"
           @class([
               'inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-semibold transition sm:text-sm',
               'bg-emerald-700 text-white shadow-sm' => $bagian === $kunci,
               'text-emerald-900 hover:bg-white' => $bagian !== $kunci,
           ])
           @if ($bagian === $kunci) aria-current="page" @endif>
            {{ $label }}
        </a>
    @endforeach
</div>
