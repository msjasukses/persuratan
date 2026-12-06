@if ($paginator->hasPages())
<nav class="flex items-center justify-between gap-3 border-t border-garis px-5 py-3 text-sm" aria-label="Halaman">
    <span class="angka text-redup">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}</span>
    <span class="flex gap-2">
        @if ($paginator->previousPageUrl())<a class="btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">Sebelumnya</a>@endif
        @if ($paginator->nextPageUrl())<a class="btn" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya</a>@endif
    </span>
</nav>
@endif
