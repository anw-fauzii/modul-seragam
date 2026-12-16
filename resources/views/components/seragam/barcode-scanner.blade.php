@props([
    'id' => 'seragamBarcodeBox',
    'label' => 'Scan Barcode SKU',
    'placeholder' => 'Arahkan barcode scanner / ketik Kode SKU lalu tekan Enter...',
    'hint' => 'Mendukung scanner barcode USB/wireless (otomatis Enter) dan kamera browser.',
    'buttonLabel' => 'Scan',
    'autofocus' => false,
])

<div id="{{ $id }}" class="rounded-xl border border-orange-200 bg-orange-50/70 p-3 mb-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <label for="{{ $id }}Input" class="mb-0 text-xs font-bold uppercase tracking-wider text-orange-800">
            <i class="fa fa-barcode mr-1 text-orange-600"></i> {{ $label }}
        </label>
        <span data-barcode-feedback class="small font-weight-semibold text-slate-600"></span>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="d-flex align-items-center bg-white border border-orange-200 rounded-lg px-3"
            style="flex: 1 1 240px; min-width: 210px; height: 40px; box-sizing: border-box;">
            <i class="fa fa-qrcode text-orange-600 mr-2 shrink-0"></i>
            <input type="text"
                id="{{ $id }}Input"
                data-barcode-input
                autocomplete="off"
                spellcheck="false"
                @if ($autofocus) autofocus @endif
                style="border: 0; outline: none; box-shadow: none; background: transparent; width: 100%; font-size: 0.875rem;"
                class="text-slate-900 font-weight-semibold"
                placeholder="{{ $placeholder }}">
        </div>

        <button type="button" data-barcode-submit class="btn btn-primary btn-filter-action px-3 font-weight-bold" style="white-space: nowrap;">
            <i class="fa fa-check mr-1"></i> {{ $buttonLabel }}
        </button>

        <button type="button" data-barcode-camera-btn class="btn btn-outline-secondary btn-filter-action px-3 bg-white" style="white-space: nowrap;">
            <i class="fa fa-camera mr-1"></i> Kamera
        </button>
    </div>

    @if ($hint)
        <div class="small text-muted mt-2">{{ $hint }}</div>
    @endif

    <div data-barcode-camera-box class="hidden mt-3 p-2 rounded-lg border border-slate-200 bg-white">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="small font-weight-bold text-slate-700">
                <i class="fa fa-video mr-1 text-orange-600"></i> Arahkan label barcode ke kamera
            </span>
            <button type="button" data-barcode-camera-close class="btn btn-sm btn-danger py-1 px-2">
                Tutup Kamera
            </button>
        </div>
        <div class="text-center">
            <video data-barcode-video playsinline muted class="rounded border border-slate-200" style="max-width: 100%; max-height: 240px;"></video>
        </div>
    </div>
</div>
