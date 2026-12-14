@if ($paginator->hasPages())
    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-5 py-4 text-sm">
        <p class="text-slate-500">
            Menampilkan {{ $paginator->firstItem() }}&ndash;{{ $paginator->lastItem() }}
            dari {{ $paginator->total() }} data
        </p>

        <div class="flex items-center gap-2">
            @if ($paginator->onFirstPage())
                <span class="cursor-not-allowed rounded-lg border border-slate-200 px-3 py-1.5 text-slate-400">Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
                   class="rounded-lg border border-slate-300 px-3 py-1.5 text-slate-700 hover:bg-slate-100">Sebelumnya</a>
            @endif

            <span class="px-2 text-xs text-slate-500">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next"
                   class="rounded-lg border border-slate-300 px-3 py-1.5 text-slate-700 hover:bg-slate-100">Berikutnya</a>
            @else
                <span class="cursor-not-allowed rounded-lg border border-slate-200 px-3 py-1.5 text-slate-400">Berikutnya</span>
            @endif
        </div>
    </div>
@endif
