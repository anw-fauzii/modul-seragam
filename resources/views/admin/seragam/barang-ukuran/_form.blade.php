@php
    $isEdit = isset($barangUkuran);
    $val = fn (string $field, mixed $default = null): mixed => old($field, $isEdit ? $barangUkuran->{$field} : $default);
    $currentBarangId = $val('barang_id', $selectedBarangId ?? null);
@endphp

<div class="row">
    <div class="col-md-6">
        <div class="position-relative form-group">
            <label for="barang_id">Barang <span class="text-danger">*</span></label>
            <select name="barang_id" id="barang_id"
                data-searchable-select data-placeholder="Cari dan pilih barang..."
                class="form-select @error('barang_id') border-red-500 @enderror">
                <option value="">Pilih Barang</option>
                @foreach ($barangs as $barang)
                    <option value="{{ $barang->id }}" @selected($currentBarangId === $barang->id)>
                        [{{ $barang->unit }}] {{ $barang->nama_barang }} ({{ $barang->kategori?->nama_kategori ?? '-' }})
                    </option>
                @endforeach
            </select>
            <x-seragam.field-error name="barang_id" />
        </div>
    </div>

    <div class="col-md-6">
        <div class="position-relative form-group">
            <label for="ukuran">Ukuran <span class="text-danger">*</span></label>
            <input name="ukuran" id="ukuran" placeholder="Contoh: S, M, L, XL, 8, 10, S Dewasa" type="text"
                maxlength="255"
                class="form-control @error('ukuran') border-red-500 @enderror"
                value="{{ $val('ukuran') }}">
            <x-seragam.field-error name="ukuran" />
        </div>
    </div>

    <div class="col-md-3">
        <div class="position-relative form-group">
            <label for="harga_dasar">Harga Dasar (Rp) <span class="text-danger">*</span></label>
            <input name="harga_dasar" id="harga_dasar" type="number" min="0"
                class="form-control @error('harga_dasar') border-red-500 @enderror"
                value="{{ $val('harga_dasar', 0) }}">
            <x-seragam.field-error name="harga_dasar" />
        </div>
    </div>

    <div class="col-md-3">
        <div class="position-relative form-group">
            <label for="harga_jual">Harga Jual (Rp) <span class="text-danger">*</span></label>
            <input name="harga_jual" id="harga_jual" type="number" min="0"
                class="form-control @error('harga_jual') border-red-500 @enderror"
                value="{{ $val('harga_jual', 0) }}">
            <x-seragam.field-error name="harga_jual" />
        </div>
    </div>

    <div class="col-md-3">
        <div class="position-relative form-group">
            <label for="diskon">Diskon (Rp)</label>
            <input name="diskon" id="diskon" type="number" min="0"
                class="form-control @error('diskon') border-red-500 @enderror"
                value="{{ $val('diskon', 0) }}">
            <x-seragam.field-error name="diskon" />
        </div>
    </div>

    <div class="col-md-3">
        <div class="position-relative form-group">
            <label for="stok">Stok</label>
            <input name="stok" id="stok" type="number" min="0"
                class="form-control @error('stok') border-red-500 @enderror"
                value="{{ $val('stok', 0) }}">
            <x-seragam.field-error name="stok" />
        </div>
    </div>
</div>

<x-seragam.form-actions />

@section('js')
    <x-seragam.searchable-select-script />
    @if ($isEdit)
        <x-seragam.barcode-print-script />
    @endif
@endsection
