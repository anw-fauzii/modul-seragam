<x-seragam.barcode-scanner-script />

@once
    <script>
        window.initSeragamReceiptLookupScanner = (config = {}) => {
            const containerId = config.containerId || 'seragamReceiptScannerBox';
            const lookupUrl = config.lookupUrl || '';
            const mode = config.mode || 'pesanan';
            const onPrintStruk = typeof config.onPrintStruk === 'function'
                ? config.onPrintStruk
                : (url) => { if (url) window.open(url, '_blank'); };
            const onCompleted = typeof config.onCompleted === 'function' ? config.onCompleted : () => {};

            const container = document.getElementById(containerId);
            const feedbackEl = container?.querySelector('[data-barcode-feedback]');
            const inputEl = container?.querySelector('[data-barcode-input]');
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            if (!container || !lookupUrl || typeof window.initSeragamBarcodeScanner !== 'function') {
                return null;
            }

            const escapeHtml = (value) => String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');

            const statusBadgeHtml = (status) => {
                const map = {
                    'Selesai': 'background: #dcfce7; color: #166534;',
                    'Pending': 'background: #fef3c7; color: #92400e;',
                    'Retur': 'background: #e0f2fe; color: #075985;',
                    'Gagal': 'background: #fee2e2; color: #991b1b;',
                };
                const style = map[status] || 'background: #f1f5f9; color: #475569;';
                return `<span style="display:inline-block;padding:2px 8px;border-radius:999px;font-size:0.75rem;font-weight:700;${style}">${escapeHtml(status)}</span>`;
            };

            const setStatusText = (message, level = 'info') => {
                if (!feedbackEl) return;
                feedbackEl.textContent = message || '';
                feedbackEl.className = 'small font-weight-semibold ' + (
                    level === 'success'
                        ? 'text-emerald-700'
                        : (level === 'warning' ? 'text-amber-700' : (level === 'error' ? 'text-rose-600' : 'text-slate-600'))
                );
            };

            const openReceiptModal = (data) => {
                const p = data.pesanan || {};
                const perm = data.permissions || {};
                const urls = data.urls || {};
                const items = Array.isArray(p.items) ? p.items : [];

                if (typeof window.Swal !== 'function') {
                    window.location.href = mode === 'retur' && perm.can_retur
                        ? urls.retur_create
                        : urls.show;
                    return;
                }

                const itemsHtml = items.length > 0
                    ? items.map((item) => `
                        <div class="d-flex justify-content-between align-items-center py-1 border-bottom small">
                            <div>
                                <strong>${escapeHtml(item.nama_barang)}</strong>
                                <span class="text-muted">(${escapeHtml(item.unit)} &bull; ${escapeHtml(item.ukuran)}) &times; ${item.kuantitas}</span>
                            </div>
                            <span class="font-weight-bold text-dark">${escapeHtml(item.subtotal_formatted)}</span>
                        </div>
                    `).join('')
                    : '<div class="small text-muted py-2">Tidak ada rincian item.</div>';

                const lunasiButtonsHtml = perm.can_lunasi
                    ? `
                        <button type="button" id="rsLunasiPrintBtn" class="btn btn-primary btn-sm font-weight-bold flex-fill">
                            <i class="fa fa-print mr-1"></i> Lunasi &amp; Cetak Struk 80mm
                        </button>
                        <button type="button" id="rsLunasiOnlyBtn" class="btn btn-success btn-sm font-weight-bold flex-fill">
                            <i class="fa fa-check-circle mr-1"></i> Lunasi Saja
                        </button>
                    `
                    : '';

                const returButtonHtml = perm.can_retur
                    ? `
                        <a href="${escapeHtml(urls.retur_create)}" class="btn btn-warning btn-sm font-weight-bold flex-fill">
                            <i class="fa fa-undo mr-1"></i> ${mode === 'retur' ? 'Lanjut Proses Retur' : 'Proses Retur'}
                        </a>
                    `
                    : '';

                const gagalAlertHtml = p.status === 'Gagal'
                    ? '<div class="alert alert-danger py-2 px-3 small mb-2"><i class="fa fa-ban mr-1"></i> Pesanan ini berstatus <strong>Gagal</strong> sehingga tidak dapat dilunasi atau diretur.</div>'
                    : '';

                Swal.fire({
                    title: 'Hasil Scan Struk Pesanan',
                    width: '580px',
                    showConfirmButton: false,
                    showCancelButton: true,
                    cancelButtonText: 'Tutup',
                    html: `
                        <div class="text-left" style="font-size: 0.88rem;">
                            <div class="rounded border bg-light p-3 mb-2">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <div>
                                        <div class="small text-muted">Kode Invoice</div>
                                        <div class="font-weight-bold text-dark" style="font-size: 1rem;">${escapeHtml(p.id)}</div>
                                    </div>
                                    <div class="text-right">
                                        ${statusBadgeHtml(p.status)}
                                        <div class="small text-muted mt-1">${escapeHtml(p.created_at_formatted)}</div>
                                    </div>
                                </div>
                                <div class="row small">
                                    <div class="col-6 mb-1">
                                        <span class="text-muted">Siswa:</span> <strong>${escapeHtml(p.nama_siswa)}</strong> (${escapeHtml(p.kelas)})
                                    </div>
                                    <div class="col-6 mb-1 text-right">
                                        <span class="text-muted">Pemesan:</span> <strong>${escapeHtml(p.nama_pemesan)}</strong>
                                    </div>
                                    <div class="col-6">
                                        <span class="text-muted">Petugas:</span> ${escapeHtml(p.petugas)}
                                    </div>
                                    <div class="col-6 text-right">
                                        <span class="text-muted">Total:</span> <strong class="text-success">${escapeHtml(p.total_harga_formatted)}</strong>
                                    </div>
                                </div>
                            </div>

                            ${gagalAlertHtml}

                            <div class="rounded border px-3 py-2 mb-3" style="max-height: 165px; overflow-y: auto;">
                                <div class="small font-weight-bold text-muted text-uppercase mb-1">Rincian Item (${items.length})</div>
                                ${itemsHtml}
                            </div>

                            <div class="d-flex flex-wrap gap-2 mb-2">
                                ${mode === 'retur' ? returButtonHtml + lunasiButtonsHtml : lunasiButtonsHtml + returButtonHtml}
                            </div>

                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" id="rsPrintStrukBtn" class="btn btn-outline-secondary btn-sm flex-fill">
                                    <i class="fa fa-print mr-1"></i> Cetak Ulang Struk 80mm
                                </button>
                                <a href="${escapeHtml(urls.show)}" class="btn btn-outline-primary btn-sm flex-fill">
                                    <i class="fa fa-eye mr-1"></i> Buka Halaman Detail
                                </a>
                            </div>
                        </div>
                    `,
                    didOpen: () => {
                        const modalEl = Swal.getHtmlContainer();
                        if (!modalEl) return;

                        const handleLunasi = async (withPrint) => {
                            if (!urls.lunasi) return;
                            try {
                                const res = await fetch(urls.lunasi, {
                                    method: 'PATCH',
                                    headers: {
                                        'X-CSRF-TOKEN': csrfToken,
                                        'Accept': 'application/json',
                                        'Content-Type': 'application/json',
                                    },
                                });
                                const payload = await res.json();
                                if (!res.ok) {
                                    throw new Error(payload.message || 'Gagal melunasi pesanan.');
                                }

                                Swal.close();
                                setStatusText(`${p.id} berhasil ditandai Lunas / Selesai.`, 'success');
                                if (window.toastr) {
                                    toastr.success(payload.message || `Pesanan ${p.id} berhasil dilunasi.`);
                                }
                                onCompleted(payload, p);
                                if (withPrint && (payload.struk_print_url || urls.struk_print)) {
                                    onPrintStruk(payload.struk_print_url || urls.struk_print);
                                }
                            } catch (err) {
                                Swal.showValidationMessage(err?.message || 'Gagal memproses pelunasan.');
                            }
                        };

                        modalEl.querySelector('#rsLunasiPrintBtn')?.addEventListener('click', () => handleLunasi(true));
                        modalEl.querySelector('#rsLunasiOnlyBtn')?.addEventListener('click', () => handleLunasi(false));
                        modalEl.querySelector('#rsPrintStrukBtn')?.addEventListener('click', () => {
                            if (urls.struk_print) {
                                onPrintStruk(urls.struk_print);
                            }
                        });
                    },
                    didClose: () => {
                        inputEl?.focus();
                    },
                });
            };

            const lookupReceipt = async (code) => {
                setStatusText(`Mencari struk ${code}...`, 'info');
                try {
                    const separator = lookupUrl.includes('?') ? '&' : '?';
                    const response = await fetch(`${lookupUrl}${separator}kode=${encodeURIComponent(code)}`, {
                        headers: { 'Accept': 'application/json' },
                    });
                    const payload = await response.json();

                    if (!response.ok) {
                        const errMsg = payload.message || `Struk ${code} tidak ditemukan.`;
                        setStatusText(errMsg, 'error');
                        if (typeof window.Swal === 'function') {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Struk Tidak Ditemukan',
                                text: errMsg,
                                didClose: () => inputEl?.focus(),
                            });
                        } else if (window.toastr) {
                            toastr.warning(errMsg);
                        }
                        return;
                    }

                    setStatusText(`Ditemukan: ${payload.pesanan?.id || code} (${payload.pesanan?.status || '-'})`, 'success');
                    openReceiptModal(payload);
                } catch (err) {
                    const fallbackMsg = 'Gagal menghubungi server saat mencari struk.';
                    setStatusText(fallbackMsg, 'error');
                    if (window.toastr) {
                        toastr.error(fallbackMsg);
                    }
                }
            };

            return window.initSeragamBarcodeScanner(containerId, {
                onScan: (code) => {
                    lookupReceipt(code);
                    return {
                        ok: true,
                        level: 'info',
                        message: `Mencari struk ${code}...`,
                        refocus: false,
                    };
                },
            });
        };
    </script>
@endonce

