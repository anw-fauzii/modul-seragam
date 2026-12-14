<div class="inline-block text-left">
    <button type="button"
        class="btn btn-sm btn-secondary shadow-sm action-dropdown-btn"
        style="border-radius: 8px; width: 32px; height: 32px; padding: 0;"
        title="Aksi"
        aria-expanded="false">
        <i class="fa fa-ellipsis-v"></i>
    </button>

    <div class="action-dropdown-menu hidden fixed z-50 w-44 rounded-xl bg-white p-1.5 shadow-xl border border-slate-200 text-left">
        {{ $slot }}
    </div>
</div>

