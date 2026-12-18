<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="app-menu-ikon h-[1.15rem] w-[1.15rem] shrink-0" aria-hidden="true">
    @foreach ($ikon as $d)
        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $d }}"/>
    @endforeach
</svg>
