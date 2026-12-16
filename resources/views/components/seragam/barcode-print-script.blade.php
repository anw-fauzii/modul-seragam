@once
    <script>
        (() => {
            const paperLabels = @js(\App\Services\Admin\Seragam\SeragamPdfReportService::barcodePaperLabels());
            const defaultPaper = @js(\App\Services\Admin\Seragam\SeragamPdfReportService::DEFAULT_BARCODE_PAPER);

            const escapeHtml = (value) => String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');

            window.openSeragamBarcodePrintModal = (config = {}) => {
                const baseUrl = config.url || '';
                if (!baseUrl) return;

                const title = config.title || 'Label Barcode SKU';
                const skuId = config.skuId || '';
                const barangId = config.barangId || '';
                const stok = parseInt(config.stok ?? '0', 10) || 0;
                const activePaper = config.paper
                    || document.getElementById('barangBarcodePaper')?.value
                    || document.getElementById('barcodePaperSelect')?.value
                    || defaultPaper;
                const extraFilters = config.extraParams || {};

                if (typeof window.Swal !== 'function') {
                    const params = new URLSearchParams(extraFilters);
                    if (skuId) params.set('barang_ukuran_id', skuId);
                    if (barangId) params.set('barang_id', barangId);
                    params.set('copies', String(config.defaultCopies || '1'));
                    params.set('paper', activePaper);
                    window.location.href = `${baseUrl}?${params.toString()}`;
                    return;
                }

                const presetChips = [1, 2, 4, 6, 10, 20].map((num) =>
                    `<button type="button" class="btn btn-sm btn-secondary px-2.5 py-1 swal-copy-chip" data-copy-val="${num}">${num}</button>`
                ).join('');

                const stockBtnLabel = skuId ? `Sesuai Stok (${stok})` : 'Sesuai Stok Ukuran';
                const paperOptions = Object.entries(paperLabels).map(([key, label]) =>
                    `<option value="${escapeHtml(key)}" ${key === activePaper ? 'selected' : ''}>${escapeHtml(label)}</option>`
                ).join('');

                Swal.fire({
                    title: 'Cetak Label Barcode',
                    html: `
                        <div class="text-left" style="font-size: 0.88rem;">
                            <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 mb-3 font-weight-semibold text-slate-800">
                                <i class="fa fa-barcode text-orange-600 mr-1"></i> ${escapeHtml(title)}
                            </div>

                            <div class="mb-3">
                                <label for="swalBarcodeCopies" class="small font-weight-bold text-slate-700 mb-1">
                                    Cetak Berapa Kali ${skuId ? '(Total Stiker)' : '(Per Ukuran)'}
                                </label>
                                <input type="number" id="swalBarcodeCopies" min="1" max="450" value="${escapeHtml(config.defaultCopies && config.defaultCopies !== 'stock' ? config.defaultCopies : 1)}"
                                    class="form-control font-weight-bold text-center" style="font-size: 1rem;">
                                <div class="d-flex flex-wrap gap-1 mt-2">
                                    ${presetChips}
                                    <button type="button" class="btn btn-sm btn-outline-primary px-2.5 py-1 swal-copy-stock-btn">
                                        ${escapeHtml(stockBtnLabel)}
                                    </button>
                                </div>
                                <label class="d-inline-flex align-items-center gap-2 mt-2 mb-0 small text-slate-600" style="cursor: pointer;">
                                    <input type="checkbox" id="swalUseStockCheckbox" ${config.defaultCopies === 'stock' ? 'checked' : ''}>
                                    <span>Ikuti jumlah stok sistem otomatis (maks. 450 stiker/PDF)</span>
                                </label>
                            </div>

                            <div>
                                <label for="swalBarcodePaper" class="small font-weight-bold text-slate-700 mb-1">
                                    Ukuran Kertas Label
                                </label>
                                <select id="swalBarcodePaper" class="form-select">
                                    ${paperOptions}
                                </select>
                            </div>
                        </div>
                    `,
                    showCancelButton: true,
                    confirmButtonText: '<i class="fa fa-print mr-1"></i> Cetak / Download PDF',
                    cancelButtonText: 'Batal',
                    buttonsStyling: false,
                    customClass: {
                        confirmButton: 'btn btn-primary mx-1 px-4 py-2 text-sm rounded-lg',
                        cancelButton: 'btn btn-secondary mx-1 px-4 py-2 text-sm rounded-lg',
                    },
                    didOpen: () => {
                        const popup = Swal.getPopup();
                        const input = popup?.querySelector('#swalBarcodeCopies');
                        const stockCheckbox = popup?.querySelector('#swalUseStockCheckbox');
                        if (!input || !stockCheckbox) return;

                        const syncDisabledState = () => {
                            input.disabled = stockCheckbox.checked;
                        };
                        syncDisabledState();

                        popup.querySelectorAll('.swal-copy-chip').forEach((btn) => {
                            btn.addEventListener('click', () => {
                                stockCheckbox.checked = false;
                                syncDisabledState();
                                input.value = btn.dataset.copyVal || '1';
                                input.focus();
                                input.select();
                            });
                        });

                        popup.querySelector('.swal-copy-stock-btn')?.addEventListener('click', () => {
                            if (skuId && stok > 0) {
                                stockCheckbox.checked = false;
                                syncDisabledState();
                                input.value = String(Math.min(450, stok));
                                input.focus();
                                input.select();
                            } else {
                                stockCheckbox.checked = true;
                                syncDisabledState();
                            }
                        });

                        stockCheckbox.addEventListener('change', syncDisabledState);

                        if (!stockCheckbox.checked) {
                            input.focus();
                            input.select();
                        }
                    },
                    preConfirm: () => {
                        const popup = Swal.getPopup();
                        const input = popup?.querySelector('#swalBarcodeCopies');
                        const stockCheckbox = popup?.querySelector('#swalUseStockCheckbox');
                        const paperSelect = popup?.querySelector('#swalBarcodePaper');

                        const copies = stockCheckbox?.checked
                            ? 'stock'
                            : String(Math.max(1, Math.min(450, parseInt(input?.value || '1', 10) || 1)));

                        return {
                            copies,
                            paper: paperSelect?.value || activePaper,
                        };
                    },
                }).then((result) => {
                    if (!result.isConfirmed || !result.value) return;

                    const params = new URLSearchParams(extraFilters);
                    if (skuId) params.set('barang_ukuran_id', skuId);
                    if (barangId) params.set('barang_id', barangId);
                    params.set('copies', result.value.copies);
                    params.set('paper', result.value.paper);

                    const pagePaper = document.getElementById('barangBarcodePaper') || document.getElementById('barcodePaperSelect');
                    if (pagePaper) {
                        pagePaper.value = result.value.paper;
                        pagePaper.dispatchEvent(new Event('change'));
                    }

                    window.location.href = `${baseUrl}?${params.toString()}`;
                });
            };

            document.addEventListener('click', (event) => {
                const trigger = event.target.closest('.js-barcode-print-trigger');
                if (!trigger) return;

                event.preventDefault();
                window.openSeragamBarcodePrintModal({
                    url: trigger.dataset.barcodeUrl || '',
                    title: trigger.dataset.barcodeTitle || 'Label Barcode SKU',
                    skuId: trigger.dataset.barangUkuranId || '',
                    barangId: trigger.dataset.barangId || '',
                    stok: trigger.dataset.barcodeStok || '0',
                });
            });
        })();
    </script>
@endonce

