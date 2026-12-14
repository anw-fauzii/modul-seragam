@props([
    'label' => 'Simpan',
])

<div class="form-group mb-0 mt-3">
    <button type="submit" class="btn btn-xl text-white shadow-sm fw-bold px-4" id="submitBtn"
        style="background: linear-gradient(135deg, #ea580c 0%, #d97706 100%) !important; border-radius: 8px; border: none;">
        <i class="fa fa-save mr-1"></i> {{ $label }}
    </button>
</div>

