@if ($paginator->hasPages())
    <nav class="flex items-center justify-between gap-4 text-sm" aria-label="{{ __('store.pagination.label') }}">
        @if ($paginator->onFirstPage())
            <span class="text-muted">{{ __('store.pagination.previous') }}</span>
        @else
            <a class="hover:text-rosewood" href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('store.pagination.previous') }}</a>
        @endif
        <span class="text-muted">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <a class="hover:text-rosewood" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('store.pagination.next') }}</a>
        @else
            <span class="text-muted">{{ __('store.pagination.next') }}</span>
        @endif
    </nav>
@endif
