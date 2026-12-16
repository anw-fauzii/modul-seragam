@once
    <script>
        window.initSeragamDataTable = (selector, config = {}) => {
            if (!window.jQuery || !$.fn.DataTable) {
                return null;
            }

            const $table = $(selector);
            if ($table.length === 0) {
                return null;
            }

            if ($.fn.DataTable.isDataTable($table)) {
                $table.DataTable().destroy();
            }

            $.fn.dataTable.ext.errMode = 'none';

            const filterForm = config.filterSelector ? document.querySelector(config.filterSelector) : null;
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

            const baseConfig = window.seragamDtBaseConfig || {};
            const isServerSide = Boolean(config.ajaxUrl);

            const dtOptions = $.extend(true, {}, baseConfig, {
                processing: isServerSide,
                serverSide: isServerSide,
                searchDelay: isServerSide ? 350 : 150,
                dom: config.dom || 'lf<"table-responsive"rt>ip',
                order: config.order !== undefined ? config.order : [],
                pageLength: config.pageLength || 15,
                columns: config.columns || undefined,
                autoWidth: false,
            });

            if (isServerSide) {
                dtOptions.ajax = {
                    url: config.ajaxUrl,
                    type: 'GET',
                    data: (d) => Object.assign(d, collectFilters(), config.extraParams ? config.extraParams() : {}),
                    dataSrc: (json) => {
                        if (typeof config.onPayload === 'function') {
                            config.onPayload(json);
                        }
                        return json.data || [];
                    },
                };
            }

            const table = $table.DataTable(dtOptions);

            $table.on('error.dt', () => {
                if (window.toastr) {
                    toastr.error('Gagal memuat data tabel. Silakan muat ulang atau periksa koneksi.');
                }
            });

            if (filterForm) {
                filterForm.addEventListener('submit', (event) => {
                    event.preventDefault();
                    table.ajax.reload();
                });

                filterForm.querySelectorAll('select, input[type="date"]').forEach((el) => {
                    el.addEventListener('change', () => {
                        table.ajax.reload();
                    });
                });

                const resetBtn = filterForm.querySelector('[data-dt-reset]');
                if (resetBtn) {
                    resetBtn.addEventListener('click', (event) => {
                        event.preventDefault();
                        filterForm.querySelectorAll('select').forEach((sel) => {
                            sel.value = sel.dataset.defaultValue !== undefined ? sel.dataset.defaultValue : '';
                            sel.dispatchEvent(new Event('searchable-select:refresh'));
                        });
                        filterForm.querySelectorAll('input:not([type="hidden"])').forEach((inp) => {
                            inp.value = inp.dataset.defaultValue !== undefined ? inp.dataset.defaultValue : '';
                        });
                        table.search('').ajax.reload();
                    });
                }
            }

            return table;
        };

        window.downloadSeragamFilteredPdf = (baseUrl, filterSelector = null, tableInstance = null, extraParams = {}) => {
            const params = new URLSearchParams();
            if (filterSelector) {
                const form = document.querySelector(filterSelector);
                if (form) {
                    for (const [key, value] of new FormData(form).entries()) {
                        if (value !== '' && value !== null) {
                            params.set(key, String(value));
                        }
                    }
                }
            }
            if (tableInstance && typeof tableInstance.search === 'function') {
                const query = (tableInstance.search() || '').trim();
                if (query !== '') {
                    params.set('search', query);
                }
            }
            Object.entries(extraParams || {}).forEach(([key, value]) => {
                if (value !== '' && value !== null && value !== undefined) {
                    params.set(key, String(value));
                }
            });
            const qs = params.toString();
            window.location.href = qs ? `${baseUrl}?${qs}` : baseUrl;
        };
    </script>
@endonce

