@extends('layouts.appui')

@section('title')
    <title>Buat Stock Opname Gudang</title>
@endsection

@section('content')
    @php
        $oldItems = collect(old('items', []))->keyBy('barang_ukuran_id');
    @endphp

    <div class="app-main__inner">
        <x-seragam.page-header
            title="Input Stock Opname Gudang"
            subtitle="Isi jumlah stok fisik hasil penghitungan gudang. Kosongkan baris yang tidak ikut dihitung pada sesi ini."
            icon="pe-7s-check"
            :back-route="route('admin.seragam.stock-opname.index')"
        />

        <div class="main-card card">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.seragam.stock-opname.store') }}" id="opnameCreateForm">
                    @csrf

                    <div class="row">
                        <div class="col-md-3">
                            <div class="position-relative form-group">
                                <label for="tanggal_opname">Tanggal Opname <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal_opname" id="tanggal_opname"
                                    class="form-control @error('tanggal_opname') border-red-500 @enderror"
                                    value="{{ old('tanggal_opname', now()->toDateString()) }}">
                                <x-seragam.field-error name="tanggal_opname" />
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="position-relative form-group">
                                <label for="opname_unit">Cakupan Unit <span class="text-danger">*</span></label>
                                <select name="unit" id="opname_unit"
                                    data-searchable-select data-placeholder="Pilih Unit"
                                    class="form-select @error('unit') border-red-500 @enderror">
                                    @foreach ($units as $unit)
                                        <option value="{{ $unit }}" @selected(old('unit', 'Semua') === $unit)>
                                            {{ $unit === 'Semua' ? 'Semua Unit (PG, TK, SD)' : 'Unit ' . $unit }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-seragam.field-error name="unit" />
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="position-relative form-group">
                                <label for="catatan">Catatan Berita Acara</label>
                                <input type="text" name="catatan" id="catatan" maxlength="255"
                                    placeholder="Contoh: Opname rutin rak seragam akhir semester"
                                    class="form-control @error('catatan') border-red-500 @enderror"
                                    value="{{ old('catatan') }}">
                                <x-seragam.field-error name="catatan" />
                            </div>
                        </div>
                    </div>

                    <x-seragam.barcode-scanner
                        id="opnameBarcodeBox"
                        label="Scan Barcode Hitung Fisik (+1)"
                        hint="Scan tiap pcs atau label dus di rak untuk menaikkan kolom Stok Fisik (+1) secara otomatis."
                        button-label="+1 Fisik"
                    />

                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-3 mb-3 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="d-flex flex-wrap align-items-center gap-2" style="flex: 1; min-width: 240px;">
                            <input type="text" id="opnameRowSearch" class="form-control" style="max-width: 300px;"
                                placeholder="Cari cepat nama barang, kode SKU, atau ukuran...">
                            <button type="button" id="markVisibleMatchBtn" class="btn btn-sm btn-secondary px-3">
                                <i class="fa fa-check-double mr-1"></i> Tandai Tampil Cocok (= Sistem)
                            </button>
                            <button type="button" id="clearOpnameInputsBtn" class="btn btn-sm btn-outline-secondary px-3">
                                Kosongkan Semua
                            </button>
                        </div>
                        <div class="small font-weight-semibold text-slate-700" id="opnameLiveSummary">
                            Terisi: <strong>0</strong> SKU &bull; Cocok: <span class="text-emerald-700">0</span> &bull; Selisih +: <span class="text-sky-600">0</span> &bull; Selisih -: <span class="text-rose-600">0</span>
                        </div>
                    </div>

                    <x-seragam.field-error name="items" />

                    <div class="table-responsive mb-3">
                        <table class="mb-0 table table-hover table-striped" id="opnameSheetTable">
                            <thead>
                                <tr>
                                    <th style="width: 13%;">Kode SKU</th>
                                    <th style="width: 27%;">Barang &amp; Kategori</th>
                                    <th style="width: 7%;" class="text-center">Unit</th>
                                    <th style="width: 9%;" class="text-center">Ukuran</th>
                                    <th style="width: 9%;" class="text-center">Sistem</th>
                                    <th style="width: 14%;">Stok Fisik</th>
                                    <th style="width: 10%;" class="text-center">Selisih</th>
                                    <th style="width: 11%;">Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($barangUkurans as $idx => $u)
                                    @php
                                        $unit = $u->barang?->unit ?? '-';
                                        $sistem = (int) ($u->stok ?? 0);
                                        $oldRow = $oldItems->get($u->id);
                                        $oldFisik = is_array($oldRow) ? ($oldRow['stok_fisik'] ?? '') : '';
                                        $oldNote = is_array($oldRow) ? ($oldRow['catatan'] ?? '') : '';
                                        $searchIndex = strtolower(trim($u->id . ' ' . ($u->barang?->nama_barang ?? '') . ' ' . $unit . ' ' . $u->ukuran));
                                    @endphp
                                    <tr class="opname-row"
                                        data-unit="{{ $unit }}"
                                        data-sistem="{{ $sistem }}"
                                        data-search="{{ $searchIndex }}">
                                        <td class="align-middle">
                                            <input type="hidden" name="items[{{ $idx }}][barang_ukuran_id]"
                                                class="opname-id-input" value="{{ $u->id }}">
                                            <strong>{{ $u->id }}</strong>
                                        </td>
                                        <td class="align-middle">
                                            <div class="font-weight-bold text-slate-800">{{ $u->barang?->nama_barang ?? '-' }}</div>
                                            <div class="small text-muted">{{ $u->barang?->kategori?->nama_kategori ?? '-' }}</div>
                                        </td>
                                        <td class="align-middle text-center">
                                            <x-seragam.status-badge :value="$unit" />
                                        </td>
                                        <td class="align-middle text-center">
                                            {!! \App\Support\SeragamHtml::badge($u->ukuran, 'secondary') !!}
                                        </td>
                                        <td class="align-middle text-center">
                                            <x-seragam.stock-pill :qty="$sistem" />
                                        </td>
                                        <td class="align-middle">
                                            <input type="number" min="0"
                                                name="items[{{ $idx }}][stok_fisik]"
                                                class="form-control opname-fisik-input @error("items.{$idx}.stok_fisik") border-red-500 @enderror"
                                                placeholder="Sistem: {{ $sistem }}"
                                                value="{{ $oldFisik }}">
                                        </td>
                                        <td class="align-middle text-center">
                                            <span class="badge badge-secondary opname-selisih-badge">Belum diisi</span>
                                        </td>
                                        <td class="align-middle">
                                            <input type="text" maxlength="255"
                                                name="items[{{ $idx }}][catatan]"
                                                class="form-control form-control-sm opname-note-input"
                                                placeholder="Opsional..."
                                                value="{{ $oldNote }}">
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4">
                                            Belum ada data barang &amp; ukuran yang tersedia untuk opname.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="small text-muted">
                            Hanya baris dengan kolom <strong>Stok Fisik</strong> terisi yang ikut disimpan. Stok sistem akan langsung menyesuaikan selisih.
                        </div>
                        <x-seragam.form-actions label="Simpan Berita Acara Opname" />
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <x-seragam.searchable-select-script />
    <x-seragam.barcode-scanner-script />
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const unitSelect = document.getElementById('opname_unit');
            const searchInput = document.getElementById('opnameRowSearch');
            const summaryEl = document.getElementById('opnameLiveSummary');
            const rows = Array.from(document.querySelectorAll('#opnameSheetTable tbody tr.opname-row'));

            const updateSummary = () => {
                let filled = 0;
                let exact = 0;
                let plusTotal = 0;
                let minusTotal = 0;

                rows.forEach((row) => {
                    const input = row.querySelector('.opname-fisik-input');
                    const badge = row.querySelector('.opname-selisih-badge');
                    if (!input || !badge || input.disabled) {
                        return;
                    }

                    const raw = input.value.trim();
                    if (raw === '') {
                        badge.textContent = 'Belum diisi';
                        badge.className = 'badge badge-secondary opname-selisih-badge';
                        return;
                    }

                    const fisik = parseInt(raw, 10);
                    const sistem = parseInt(row.dataset.sistem || '0', 10);
                    const diff = fisik - sistem;

                    filled++;
                    if (diff === 0) {
                        exact++;
                        badge.textContent = 'Cocok (0)';
                        badge.className = 'badge badge-success opname-selisih-badge';
                    } else if (diff > 0) {
                        plusTotal += diff;
                        badge.textContent = `+${diff} lebih`;
                        badge.className = 'badge badge-info opname-selisih-badge';
                    } else {
                        minusTotal += Math.abs(diff);
                        badge.textContent = `${diff} kurang`;
                        badge.className = 'badge badge-danger opname-selisih-badge';
                    }
                });

                if (summaryEl) {
                    summaryEl.innerHTML = `Terisi: <strong>${filled}</strong> SKU &bull; Cocok: <span class="text-emerald-700">${exact}</span> &bull; Selisih +: <span class="text-sky-600">${plusTotal}</span> &bull; Selisih -: <span class="text-rose-600">${minusTotal}</span>`;
                }
            };

            const applyRowFilters = () => {
                const selectedUnit = unitSelect?.value || 'Semua';
                const keyword = (searchInput?.value || '').trim().toLowerCase();

                rows.forEach((row) => {
                    const unitMatch = selectedUnit === 'Semua' || row.dataset.unit === selectedUnit;
                    const textMatch = keyword === '' || (row.dataset.search || '').includes(keyword);
                    const show = unitMatch && textMatch;

                    row.classList.toggle('hidden', !show);

                    row.querySelectorAll('.opname-id-input, .opname-fisik-input, .opname-note-input').forEach((el) => {
                        el.disabled = !unitMatch;
                    });
                });

                updateSummary();
            };

            rows.forEach((row) => {
                row.querySelector('.opname-fisik-input')?.addEventListener('input', updateSummary);
            });

            unitSelect?.addEventListener('change', applyRowFilters);
            searchInput?.addEventListener('input', applyRowFilters);

            document.getElementById('markVisibleMatchBtn')?.addEventListener('click', () => {
                rows.forEach((row) => {
                    if (row.classList.contains('hidden')) return;
                    const input = row.querySelector('.opname-fisik-input');
                    if (!input || input.disabled) return;
                    if (input.value.trim() === '') {
                        input.value = row.dataset.sistem || '0';
                    }
                });
                updateSummary();
            });

            document.getElementById('clearOpnameInputsBtn')?.addEventListener('click', () => {
                rows.forEach((row) => {
                    const input = row.querySelector('.opname-fisik-input');
                    const note = row.querySelector('.opname-note-input');
                    if (input) input.value = '';
                    if (note) note.value = '';
                });
                updateSummary();
            });

            applyRowFilters();

            const opnameRowBySku = {};
            rows.forEach((row) => {
                const skuId = row.querySelector('.opname-id-input')?.value;
                if (skuId) opnameRowBySku[skuId.toUpperCase()] = row;
            });

            window.initSeragamBarcodeScanner('opnameBarcodeBox', {
                onScan: (rawCode) => {
                    const row = opnameRowBySku[rawCode.toUpperCase()];
                    if (!row) {
                        return { ok: false, level: 'error', message: `Kode SKU "${rawCode}" tidak ditemukan.` };
                    }

                    const input = row.querySelector('.opname-fisik-input');
                    if (!input || input.disabled) {
                        const rowUnit = row.dataset.unit || '-';
                        return { ok: false, level: 'warning', message: `SKU ini milik Unit ${rowUnit} (ubah filter cakupan unit terlebih dahulu).` };
                    }

                    if (row.classList.contains('hidden') && searchInput) {
                        searchInput.value = '';
                        applyRowFilters();
                    }

                    const nextQty = (input.value.trim() === '' ? 0 : Math.max(0, parseInt(input.value, 10) || 0)) + 1;
                    input.value = String(nextQty);
                    updateSummary();

                    row.classList.add('bg-orange-50');
                    row.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    setTimeout(() => row.classList.remove('bg-orange-50'), 900);

                    const title = row.querySelector('.font-weight-bold')?.textContent?.trim() || rawCode;
                    return {
                        ok: true,
                        level: 'success',
                        message: `${title} (${rawCode}) -> Fisik terhitung: ${nextQty} pcs`,
                    };
                },
            });
        });
    </script>
@endsection
