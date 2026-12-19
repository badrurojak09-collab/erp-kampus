@if ($paginator->hasPages())
    <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-4 text-sm sm:flex-row sm:flex-wrap sm:items-center sm:justify-between sm:px-5">
        <p class="text-center text-slate-500 sm:text-left">
            Menampilkan {{ $paginator->firstItem() }}&ndash;{{ $paginator->lastItem() }}
            dari {{ $paginator->total() }} data
        </p>

        <div class="flex flex-wrap items-center justify-center gap-2">
            @if ($paginator->onFirstPage())
                <span class="cursor-not-allowed rounded-lg border border-slate-200 px-3 py-2 text-slate-400">Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
                   class="rounded-lg border border-slate-300 px-3 py-2 text-slate-700 hover:bg-slate-100">Sebelumnya</a>
            @endif

            <span class="px-1 text-xs text-slate-500 sm:px-2">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next"
                   class="rounded-lg border border-slate-300 px-3 py-2 text-slate-700 hover:bg-slate-100">Berikutnya</a>
            @else
                <span class="cursor-not-allowed rounded-lg border border-slate-200 px-3 py-2 text-slate-400">Berikutnya</span>
            @endif
        </div>
    </div>
@endif
