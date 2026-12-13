@if ($paginator->hasPages())
    <div class="pager">
        @if ($paginator->onFirstPage())
            <span class="btn sm muted">← Назад</span>
        @else
            <a class="btn sm" href="{{ $paginator->previousPageUrl() }}">← Назад</a>
        @endif

        <span class="muted">Страница {{ $paginator->currentPage() }} из {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a class="btn sm" href="{{ $paginator->nextPageUrl() }}">Вперёд →</a>
        @else
            <span class="btn sm muted">Вперёд →</span>
        @endif
    </div>
@endif
