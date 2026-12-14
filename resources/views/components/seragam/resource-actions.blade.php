@props([
    'model',
    'showRoute' => null,
    'editRoute' => null,
    'destroyRoute' => null,
])

@php
    $canView = $showRoute !== null && auth()->user()?->can('view', $model);
    $canUpdate = $editRoute !== null && auth()->user()?->can('update', $model);
    $canDelete = $destroyRoute !== null && auth()->user()?->can('delete', $model);
@endphp

@if ($canView || $canUpdate || $canDelete || trim($slot) !== '')
    <x-seragam.action-dropdown>
        @if ($canView)
            <a href="{{ $showRoute }}"
                class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-sky-50 hover:text-sky-600 transition-colors">
                <i class="fa fa-eye text-sky-500" style="width: 14px;"></i>
                <span>Detail Data</span>
            </a>
        @endif

        @if ($canUpdate)
            <a href="{{ $editRoute }}"
                class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-orange-50 hover:text-orange-600 transition-colors">
                <i class="fa fa-edit text-orange-500" style="width: 14px;"></i>
                <span>Edit Data</span>
            </a>
        @endif

        {{ $slot }}

        @if ($canDelete)
            <form action="{{ $destroyRoute }}" method="POST" class="delete-form">
                @csrf
                @method('DELETE')
                <button type="button"
                    class="delete-button w-full flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 transition-colors border-0 bg-transparent text-left"
                    style="cursor: pointer;">
                    <i class="fa fa-trash text-rose-500" style="width: 14px;"></i>
                    <span>Hapus Data</span>
                </button>
            </form>
        @endif
    </x-seragam.action-dropdown>
@else
    <span class="text-muted">-</span>
@endif

