@if ($paginator->hasPages())
    <nav class="d-flex justify-content-between align-items-center my-3">
        @if ($paginator->onFirstPage())
            <span class="btn btn-outline-secondary disabled">« Назад</span>
        @else
            <a class="btn btn-outline-secondary" href="{{ $paginator->previousPageUrl() }}">« Назад</a>
        @endif
        <span class="text-muted">Страница {{ $paginator->currentPage() }} из {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <a class="btn btn-outline-secondary" href="{{ $paginator->nextPageUrl() }}">Вперёд »</a>
        @else
            <span class="btn btn-outline-secondary disabled">Вперёд »</span>
        @endif
    </nav>
@endif
