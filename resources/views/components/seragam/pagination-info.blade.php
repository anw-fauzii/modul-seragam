@props(['paginator'])

@if ($paginator->hasPages())
    <div class="mt-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="small text-muted">
            Menampilkan {{ $paginator->firstItem() }} s/d {{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
        </div>
        <div>
            {{ $paginator->links() }}
        </div>
    </div>
@endif

