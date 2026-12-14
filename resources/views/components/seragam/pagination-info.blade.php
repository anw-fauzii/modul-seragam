@props(['paginator'])

@if ($paginator->total() > 0)
    <div class="seragam-pagination-bar">
        <div class="small text-muted">
            Menampilkan {{ $paginator->firstItem() }} s/d {{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
        </div>
        <div>
            @if ($paginator->hasPages())
                {{ $paginator->links('vendor.pagination.seragam-orange') }}
            @else
                <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="seragam-pagination">
                    <span aria-disabled="true" aria-label="{{ __('pagination.previous') }}" class="seragam-page-btn is-disabled">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="15 18 9 12 15 6"></polyline>
                        </svg>
                    </span>
                    <span aria-current="page" class="seragam-page-btn is-active">1</span>
                    <span aria-disabled="true" aria-label="{{ __('pagination.next') }}" class="seragam-page-btn is-disabled">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="9 18 15 12 9 6"></polyline>
                        </svg>
                    </span>
                </nav>
            @endif
        </div>
    </div>
@endif
