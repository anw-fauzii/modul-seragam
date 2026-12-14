@props([
    'action',
    'searchPlaceholder' => 'Cari data...',
    'searchValue' => request('search'),
])

<form method="GET" action="{{ $action }}" class="mb-3">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <div style="min-width: 220px; flex: 1 1 240px;">
            <input type="text" name="search" value="{{ $searchValue }}" class="form-control"
                placeholder="{{ $searchPlaceholder }}">
        </div>

        {{ $slot }}

        <div class="d-flex align-items-center gap-2">
            <button type="submit" class="btn btn-primary btn-sm px-3 py-2">
                <i class="fa fa-search"></i> Filter
            </button>
            @if (request()->query())
                <a href="{{ $action }}" class="btn btn-secondary btn-sm px-3 py-2">
                    Reset
                </a>
            @endif
        </div>
    </div>
</form>

