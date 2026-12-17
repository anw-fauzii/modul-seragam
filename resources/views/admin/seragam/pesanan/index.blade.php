@extends('layouts.appui')

@section('title')
    <title>Pesanan Seragam</title>
@endsection

@section('content')
    @php
        $filterUnits = $units ?? \App\Models\Admin\Seragam\Barang::UNITS;
        $filterKelas = $kelasOptions ?? collect();
        $filterKasir = $kasirUsers ?? collect();
    @endphp
    <div class="app-main__inner">
        <x-seragam.page-header
            title="Pesanan Seragam"
            subtitle="Kelola transaksi pemesanan seragam siswa dan status pembayaran."
            icon="pe-7s-cart"
            :create-route="route('admin.seragam.pesanan.create')"
            :create-policy-model="\App\Models\Admin\Seragam\Pesanan::class"
        >
            <button type="button" id="openTutupKasirModalBtn"
                class="btn btn-primary shadow-sm font-weight-bold text-uppercase" style="font-size: 0.78rem;">
                <i class="fa fa-cash-register mr-1"></i> Tutup Kasir
            </button>
        </x-seragam.page-header>

        <x-seragam.receipt-scanner id="pesananReceiptScannerBox" />

        <div class="main-card card mb-3">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <span><i class="fa fa-filter text-primary mr-2"></i>Filter Data Pesanan</span>
                <button type="button" id="resetPesananFilterBtn" class="btn btn-sm btn-secondary">
                    <i class="fa fa-undo mr-1"></i> Reset Filter
                </button>
            </div>
            <div class="card-body">
                <form id="pesananFilterForm">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                        <div>
                            <label for="filterDariInput" class="text-xs font-semibold text-slate-600 mb-1 d-block">Dari Tanggal</label>
                            <input type="date" id="filterDariInput" name="dari" value="{{ request('dari') }}"
                                class="form-control" data-default-value="">
                        </div>
                        <div>
                            <label for="filterSampaiInput" class="text-xs font-semibold text-slate-600 mb-1 d-block">Sampai Tanggal</label>
                            <input type="date" id="filterSampaiInput" name="sampai" value="{{ request('sampai') }}"
                                class="form-control" data-default-value="">
                        </div>
                        <div>
                            <label for="filterStatusSelect" class="text-xs font-semibold text-slate-600 mb-1 d-block">Status</label>
                            <select id="filterStatusSelect" name="status" class="form-select" data-searchable-select data-placeholder="Semua Status" data-default-value="">
                                <option value="">Semua Status</option>
                                @foreach ($statuses as $status)
                                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="filterUnitSelect" class="text-xs font-semibold text-slate-600 mb-1 d-block">Unit</label>
                            <select id="filterUnitSelect" name="unit" class="form-select" data-searchable-select data-placeholder="Semua Unit" data-default-value="">
                                <option value="">Semua Unit</option>
                                @foreach ($filterUnits as $unit)
                                    <option value="{{ $unit }}" @selected(request('unit') === $unit)>{{ $unit }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="filterKelasSelect" class="text-xs font-semibold text-slate-600 mb-1 d-block">Kelas</label>
                            <select id="filterKelasSelect" name="kelas" class="form-select" data-searchable-select data-placeholder="Semua Kelas" data-default-value="">
                                <option value="">Semua Kelas</option>
                                @foreach ($filterKelas as $kelasNama)
                                    <option value="{{ $kelasNama }}" @selected(request('kelas') === $kelasNama)>{{ $kelasNama }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 pt-3 border-t border-slate-100">
                        <span class="small text-muted">
                            <i class="fa fa-shield-alt text-primary mr-1"></i>
                            Data pesanan dimuat sesuai permintaan agar server tetap ringan.
                        </span>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <button type="button" id="filterTodayBtn" class="btn btn-outline-primary btn-sm px-3 font-weight-bold"
                                title="Set tanggal hari ini dan muat data">
                                <i class="fa fa-calendar-day mr-1"></i> Hari Ini
                            </button>
                            <button type="submit" id="loadPesananDataBtn" class="btn btn-primary btn-sm px-4 font-weight-bold">
                                <i class="fa fa-search mr-1"></i> Tampilkan Data
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="main-card card mb-3">
            <div class="card-body">
                <div id="pesananIdleState" class="text-center py-5 px-3">
                    <div class="mb-2 text-primary" style="font-size: 2rem;">
                        <i class="fa fa-filter"></i>
                    </div>
                    <h6 class="font-weight-bold text-slate-800 mb-1">Data Pesanan Belum Dimuat</h6>
                    <p class="text-muted small mb-3">
                        Pilih rentang tanggal, status, unit, atau kelas di atas lalu klik <strong>Tampilkan Data</strong> untuk memuat daftar pesanan tanpa membebani server.
                    </p>
                    <div class="d-inline-flex flex-wrap justify-content-center gap-2">
                        <button type="button" id="idleLoadTodayBtn" class="btn btn-primary btn-sm px-3 font-weight-bold">
                            <i class="fa fa-calendar-day mr-1"></i> Muat Pesanan Hari Ini
                        </button>
                        <button type="button" id="idleLoadFilteredBtn" class="btn btn-outline-secondary btn-sm px-3 font-weight-bold">
                            <i class="fa fa-search mr-1"></i> Muat Semua / Sesuai Filter
                        </button>
                    </div>
                </div>

                <div id="pesananTableWrap" class="d-none">
                    <table class="mb-0 table table-hover table-striped" id="pesananTable">
                        <thead>
                            <tr>
                                <th style="width: 5%;" class="text-center">No</th>
                                <th>Kode Invoice</th>
                                <th>Siswa</th>
                                <th>Pemesan</th>
                                <th>Kelas</th>
                                <th>Item</th>
                                <th class="text-right">Total</th>
                                <th class="text-center">Status</th>
                                <th>Petugas</th>
                                <th style="width: 12%; text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>

        <iframe id="pesananListStrukFrame" class="d-none" title="Cetak Struk Thermal 80mm" aria-hidden="true"></iframe>
    </div>
@endsection

@section('js')
    <x-seragam.action-dropdown-script />
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const strukFrame = document.getElementById('pesananListStrukFrame');
            const filterForm = document.getElementById('pesananFilterForm');
            const filterDariInput = document.getElementById('filterDariInput');
            const filterSampaiInput = document.getElementById('filterSampaiInput');
            const idleStateEl = document.getElementById('pesananIdleState');
            const tableWrapEl = document.getElementById('pesananTableWrap');
            const tutupKasirDataUrl = @js(route('admin.seragam.pesanan.tutup-kasir.data'));
            const tutupKasirPdfUrl = @js(route('admin.seragam.pesanan.tutup-kasir.pdf'));
            const pesananDataUrl = @js(route('admin.seragam.pesanan.data'));
            const hasInitialQueryFilters = @js(request()->anyFilled(['dari', 'sampai', 'status', 'unit', 'kelas', 'search']));
            const kasirOptions = @js($filterKasir->map(fn ($user) => ['id' => $user->id, 'name' => $user->name])->values());
            let table = null;

            const getLocalTodayIso = () => {
                const now = new Date();
                const year = now.getFullYear();
                const month = String(now.getMonth() + 1).padStart(2, '0');
                const day = String(now.getDate()).padStart(2, '0');
                return `${year}-${month}-${day}`;
            };

            const collectFilters = () => {
                const payload = {};
                if (!filterForm) {
                    return payload;
                }
                const formData = new FormData(filterForm);
                for (const [key, value] of formData.entries()) {
                    payload[key] = value;
                }
                return payload;
            };

            const escapeHtml = (value) => String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');

            const formatRupiah = (amount) => {
                const numeric = Number(amount || 0);
                return 'Rp ' + numeric.toLocaleString('id-ID');
            };

            const triggerThermalPrint = (url) => {
                if (!url) return;
                if (!strukFrame) {
                    window.open(url, '_blank');
                    return;
                }

                const separator = url.includes('?') ? '&' : '?';
                strukFrame.onload = () => {
                    try {
                        strukFrame.contentWindow?.focus();
                        strukFrame.contentWindow?.print();
                    } catch (err) {
                        window.open(url, '_blank');
                    }
                };
                strukFrame.src = `${url}${separator}t=${Date.now()}`;
            };

            const loadPesananTable = () => {
                idleStateEl?.classList.add('d-none');
                tableWrapEl?.classList.remove('d-none');

                if (!table) {
                    table = window.initSeragamDataTable('#pesananTable', {
                        ajaxUrl: pesananDataUrl,
                        extraParams: collectFilters,
                        columns: [
                            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
                            { data: 'id', name: 'id' },
                            { data: 'nama_siswa', name: 'nama_siswa' },
                            { data: 'nama_pemesan', name: 'nama_pemesan' },
                            { data: 'kelas', name: 'kelas' },
                            { data: 'details_count', name: 'details_count' },
                            { data: 'total_harga', name: 'total_harga', className: 'text-right' },
                            { data: 'status', name: 'status', className: 'text-center' },
                            { data: 'petugas', orderable: false, searchable: false },
                            { data: 'aksi', orderable: false, searchable: false, className: 'text-center' },
                        ],
                    });
                    return;
                }

                table.ajax.reload();
            };

            const loadTodayData = () => {
                const today = getLocalTodayIso();
                if (filterDariInput) filterDariInput.value = today;
                if (filterSampaiInput) filterSampaiInput.value = today;
                loadPesananTable();
            };

            filterForm?.addEventListener('submit', (event) => {
                event.preventDefault();
                loadPesananTable();
            });

            document.getElementById('filterTodayBtn')?.addEventListener('click', loadTodayData);
            document.getElementById('idleLoadTodayBtn')?.addEventListener('click', loadTodayData);
            document.getElementById('idleLoadFilteredBtn')?.addEventListener('click', loadPesananTable);

            document.getElementById('resetPesananFilterBtn')?.addEventListener('click', () => {
                filterForm?.querySelectorAll('select').forEach((sel) => {
                    sel.value = sel.dataset.defaultValue !== undefined ? sel.dataset.defaultValue : '';
                    sel.dispatchEvent(new Event('searchable-select:refresh'));
                });
                filterForm?.querySelectorAll('input:not([type="hidden"])').forEach((inp) => {
                    inp.value = inp.dataset.defaultValue !== undefined ? inp.dataset.defaultValue : '';
                });
                if (table) {
                    table.search('');
                }
                tableWrapEl?.classList.add('d-none');
                idleStateEl?.classList.remove('d-none');
            });

            if (hasInitialQueryFilters) {
                loadPesananTable();
            }

            // Pelunasan 1-Klik dari dropdown tabel
            document.addEventListener('click', async (event) => {
                const btn = event.target.closest('.js-pesanan-lunasi-btn');
                if (!btn) return;

                event.preventDefault();
                const lunasiUrl = btn.dataset.lunasiUrl;
                const invoice = btn.dataset.invoice || '-';
                const siswa = btn.dataset.siswa || '-';
                const total = btn.dataset.total || 'Rp 0';
                if (!lunasiUrl || typeof window.Swal !== 'function') return;

                const confirmation = await Swal.fire({
                    title: 'Pelunasan Pesanan',
                    html: `
                        <div class="text-left" style="font-size: 0.9rem;">
                            <p class="mb-2">Tandai pesanan berikut sebagai <strong>Selesai / Lunas</strong>?</p>
                            <div class="rounded border bg-light p-2 mb-2">
                                <div><strong>Invoice:</strong> ${escapeHtml(invoice)}</div>
                                <div><strong>Siswa:</strong> ${escapeHtml(siswa)}</div>
                                <div><strong>Total:</strong> <span class="text-success font-weight-bold">${escapeHtml(total)}</span></div>
                            </div>
                            <div class="small text-muted">
                                <i class="fa fa-info-circle mr-1"></i>
                                Stok barang tidak dipotong ulang karena sudah dikurangi saat pesanan dibuat.
                            </div>
                        </div>
                    `,
                    icon: 'question',
                    showCancelButton: true,
                    showDenyButton: true,
                    confirmButtonText: '<i class="fa fa-print mr-1"></i> Lunasi &amp; Cetak Struk 80mm',
                    denyButtonText: '<i class="fa fa-check mr-1"></i> Lunasi Saja',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#ea580c',
                    denyButtonColor: '#059669',
                });

                if (!confirmation.isConfirmed && !confirmation.isDenied) {
                    return;
                }

                try {
                    const response = await fetch(lunasiUrl, {
                        method: 'PATCH',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                        },
                    });
                    const payload = await response.json();

                    if (!response.ok) {
                        throw new Error(payload.message || 'Gagal memperbarui status pesanan.');
                    }

                    table?.ajax.reload(null, false);
                    if (window.toastr) {
                        toastr.success(payload.message || 'Pesanan berhasil ditandai lunas.');
                    }
                    if (confirmation.isConfirmed && payload.struk_print_url) {
                        triggerThermalPrint(payload.struk_print_url);
                    }
                } catch (err) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: err?.message || 'Terjadi kesalahan saat melunasi pesanan.',
                    });
                }
            });

            // Rekap Tutup Kasir Harian modal
            document.getElementById('openTutupKasirModalBtn')?.addEventListener('click', () => {
                if (typeof window.Swal !== 'function') {
                    window.location.href = tutupKasirPdfUrl;
                    return;
                }

                const today = getLocalTodayIso();
                const initialDari = filterDariInput?.value || filterSampaiInput?.value || today;
                const initialSampai = filterSampaiInput?.value || filterDariInput?.value || today;

                const kasirOptionsHtml = kasirOptions.map((u) =>
                    `<option value="${escapeHtml(u.id)}">${escapeHtml(u.name)}</option>`
                ).join('');

                Swal.fire({
                    title: 'Rekap Tutup Kasir Harian',
                    width: '600px',
                    showConfirmButton: false,
                    showCancelButton: true,
                    cancelButtonText: 'Tutup',
                    html: `
                        <div class="text-left" style="font-size: 0.86rem;">
                            <div class="row mb-2">
                                <div class="col-md-4 mb-2">
                                    <label for="tkDari" class="small font-weight-bold text-slate-700 mb-1 d-block">Dari Tanggal</label>
                                    <input type="date" id="tkDari" value="${escapeHtml(initialDari)}" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-4 mb-2">
                                    <label for="tkSampai" class="small font-weight-bold text-slate-700 mb-1 d-block">Sampai Tanggal</label>
                                    <input type="date" id="tkSampai" value="${escapeHtml(initialSampai)}" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-4 mb-2">
                                    <label for="tkUserId" class="small font-weight-bold text-slate-700 mb-1 d-block">Petugas Kasir</label>
                                    <select id="tkUserId" class="form-control form-control-sm">
                                        <option value="">Semua Kasir</option>
                                        ${kasirOptionsHtml}
                                    </select>
                                </div>
                            </div>

                            <div id="tkPreviewContainer" class="rounded border bg-light p-3 mb-3">
                                <div class="text-center text-muted py-3">
                                    <i class="fa fa-spinner fa-spin mr-1"></i> Memuat ringkasan kasir...
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2 justify-content-between">
                                <button type="button" id="tkPrint80mmBtn" class="btn btn-primary btn-sm flex-fill font-weight-bold">
                                    <i class="fa fa-print mr-1"></i> Cetak Struk 80mm
                                </button>
                                <a href="#" id="tkDownload80mmBtn" class="btn btn-outline-secondary btn-sm flex-fill font-weight-bold">
                                    <i class="fa fa-receipt mr-1"></i> Download PDF 80mm
                                </a>
                                <a href="#" id="tkDownloadA4Btn" class="btn btn-danger btn-sm flex-fill font-weight-bold">
                                    <i class="fa fa-file-pdf mr-1"></i> Arsip PDF A4
                                </a>
                            </div>
                        </div>
                    `,
                    didOpen: () => {
                        const modalEl = Swal.getHtmlContainer();
                        if (!modalEl) return;

                        const tkDari = modalEl.querySelector('#tkDari');
                        const tkSampai = modalEl.querySelector('#tkSampai');
                        const tkUser = modalEl.querySelector('#tkUserId');
                        const previewEl = modalEl.querySelector('#tkPreviewContainer');
                        const print80Btn = modalEl.querySelector('#tkPrint80mmBtn');
                        const dl80Btn = modalEl.querySelector('#tkDownload80mmBtn');
                        const dlA4Btn = modalEl.querySelector('#tkDownloadA4Btn');

                        const buildParams = (extra = {}) => {
                            const params = new URLSearchParams();
                            if (tkDari?.value) params.set('dari', tkDari.value);
                            if (tkSampai?.value) params.set('sampai', tkSampai.value);
                            if (tkUser?.value) params.set('user_id', tkUser.value);
                            Object.entries(extra).forEach(([k, v]) => params.set(k, String(v)));
                            return params.toString();
                        };

                        const syncActionLinks = () => {
                            if (dl80Btn) dl80Btn.href = `${tutupKasirPdfUrl}?${buildParams({ format: '80mm' })}`;
                            if (dlA4Btn) dlA4Btn.href = `${tutupKasirPdfUrl}?${buildParams({ format: 'a4' })}`;
                        };

                        const loadSummary = async () => {
                            syncActionLinks();
                            if (previewEl) {
                                previewEl.innerHTML = '<div class="text-center text-muted py-3"><i class="fa fa-spinner fa-spin mr-1"></i> Memuat ringkasan kasir...</div>';
                            }

                            try {
                                const res = await fetch(`${tutupKasirDataUrl}?${buildParams()}`, {
                                    headers: { 'Accept': 'application/json' },
                                });
                                if (!res.ok) throw new Error('Gagal memuat data tutup kasir.');
                                const data = await res.json();
                                const s = data.summary || {};
                                const kasirs = Array.isArray(data.kasirBreakdown) ? data.kasirBreakdown : [];

                                const kasirHtml = kasirs.length > 0
                                    ? kasirs.map((k) => `
                                        <div class="d-flex justify-content-between align-items-center border-top pt-1 mt-1 small">
                                            <span><strong>${escapeHtml(k.nama)}</strong> (${k.count_selesai} lunas, ${k.count_pending} pending)</span>
                                            <span class="font-weight-bold text-dark">${escapeHtml(formatRupiah(k.omzet_lunas))}</span>
                                        </div>
                                    `).join('')
                                    : '<div class="small text-muted border-top pt-2 mt-2">Tidak ada transaksi pada periode ini.</div>';

                                if (previewEl) {
                                    previewEl.innerHTML = `
                                        <div class="small text-muted mb-2">
                                            Periode: <strong>${escapeHtml(data.periodeLabel)}</strong> &bull;
                                            Kasir: <strong>${escapeHtml(data.petugasLabel)}</strong>
                                        </div>
                                        <div class="row">
                                            <div class="col-6 mb-2">
                                                <div class="rounded bg-white border p-2">
                                                    <div class="small text-muted">Setoran Lunas (Selesai)</div>
                                                    <div class="font-weight-bold text-success" style="font-size: 1.05rem;">${escapeHtml(formatRupiah(s.omzet_lunas))}</div>
                                                    <div class="small text-muted">${s.transaksi_lunas || 0} transaksi</div>
                                                </div>
                                            </div>
                                            <div class="col-6 mb-2">
                                                <div class="rounded bg-white border p-2">
                                                    <div class="small text-muted">Pending (Belum Lunas)</div>
                                                    <div class="font-weight-bold text-warning" style="font-size: 1.05rem;">${escapeHtml(formatRupiah(s.nominal_pending))}</div>
                                                    <div class="small text-muted">${s.transaksi_pending || 0} transaksi</div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="small text-muted mb-2">
                                            Total Transaksi: <strong>${s.total_transaksi || 0}</strong> &bull;
                                            Item Keluar: <strong>${s.total_pcs_aktif || 0} pcs</strong> &bull;
                                            Retur: <strong>${s.transaksi_retur || 0}</strong> &bull;
                                            Gagal: <strong>${s.transaksi_gagal || 0}</strong>
                                        </div>
                                        ${kasirHtml}
                                    `;
                                }
                            } catch (err) {
                                if (previewEl) {
                                    previewEl.innerHTML = `<div class="text-danger small py-2">${escapeHtml(err?.message || 'Gagal memuat ringkasan.')}</div>`;
                                }
                            }
                        };

                        [tkDari, tkSampai, tkUser].forEach((el) => el?.addEventListener('change', loadSummary));
                        print80Btn?.addEventListener('click', () => {
                            triggerThermalPrint(`${tutupKasirPdfUrl}?${buildParams({ format: '80mm', print: 1 })}`);
                        });

                        loadSummary();
                    },
                });
            });
        });
    </script>
    <x-seragam.receipt-scanner-script />
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const strukFrameEl = document.getElementById('pesananListStrukFrame');
            window.initSeragamReceiptLookupScanner({
                containerId: 'pesananReceiptScannerBox',
                lookupUrl: @js(route('admin.seragam.pesanan.lookup')),
                mode: 'pesanan',
                onPrintStruk: (url) => {
                    if (!url) return;
                    if (!strukFrameEl) {
                        window.open(url, '_blank');
                        return;
                    }
                    const separator = url.includes('?') ? '&' : '?';
                    strukFrameEl.onload = () => {
                        try {
                            strukFrameEl.contentWindow?.focus();
                            strukFrameEl.contentWindow?.print();
                        } catch (err) {
                            window.open(url, '_blank');
                        }
                    };
                    strukFrameEl.src = `${url}${separator}t=${Date.now()}`;
                },
                onCompleted: () => {
                    if (window.jQuery && $.fn.DataTable && $.fn.DataTable.isDataTable('#pesananTable')) {
                        $('#pesananTable').DataTable().ajax.reload(null, false);
                    }
                },
            });
        });
    </script>
@endsection
