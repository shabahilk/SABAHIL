@if ($paginator->hasPages())
    <div class="row" style="align-items:center;justify-content:space-between">
        <span class="muted" style="font-size:.85rem;flex:none">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
        <span style="flex:none">
            @if ($paginator->onFirstPage())
                <span class="btn sm ghost" style="opacity:.4">‹ Sebelumnya</span>
            @else
                <a class="btn sm ghost" href="{{ $paginator->previousPageUrl() }}">‹ Sebelumnya</a>
            @endif
            @if ($paginator->hasMorePages())
                <a class="btn sm ghost" href="{{ $paginator->nextPageUrl() }}">Berikutnya ›</a>
            @else
                <span class="btn sm ghost" style="opacity:.4">Berikutnya ›</span>
            @endif
        </span>
    </div>
@endif
