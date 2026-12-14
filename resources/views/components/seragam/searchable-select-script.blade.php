@once
    <script>
        (() => {
            const initializedSelects = new WeakSet();

            const createSvg = (paths, className, viewBox = '0 0 24 24') => {
                const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                svg.setAttribute('viewBox', viewBox);
                svg.setAttribute('fill', 'none');
                svg.setAttribute('stroke', 'currentColor');
                svg.setAttribute('stroke-width', '2');
                svg.setAttribute('stroke-linecap', 'round');
                svg.setAttribute('stroke-linejoin', 'round');
                svg.setAttribute('class', className);
                svg.setAttribute('aria-hidden', 'true');
                svg.innerHTML = paths;
                return svg;
            };

            const isPlaceholderOption = (option) => {
                if (!option || option.value !== '') {
                    return false;
                }
                const text = (option.textContent || '').trim();
                return option.disabled || /^pilih\b/i.test(text);
            };

            const closeAllSearchSelects = (exceptWrapper = null) => {
                document.querySelectorAll('.searchable-select-ui.is-open').forEach((ui) => {
                    if (exceptWrapper && ui === exceptWrapper) {
                        return;
                    }
                    ui.classList.remove('is-open');
                    ui.querySelector('.searchable-select-trigger')?.classList.remove('is-open');
                    const panel = ui.querySelector('.searchable-select-panel');
                    if (panel) {
                        panel.classList.add('is-hidden', 'hidden');
                        panel.classList.remove('align-right', 'open-upward');
                    }
                });
            };

            const positionPanel = (trigger, panel) => {
                panel.classList.remove('align-right', 'open-upward');
                const triggerRect = trigger.getBoundingClientRect();
                const panelWidth = Math.max(triggerRect.width, 250);
                if (triggerRect.left + panelWidth > window.innerWidth - 16) {
                    panel.classList.add('align-right');
                }
                const spaceBelow = window.innerHeight - triggerRect.bottom;
                if (spaceBelow < 240 && triggerRect.top > 260) {
                    panel.classList.add('open-upward');
                }
            };

            const buildOptionsList = (select, listEl, query, onChoose) => {
                const tokens = (query || '').trim().toLowerCase().split(/\s+/).filter(Boolean);
                listEl.innerHTML = '';

                let visibleCount = 0;
                Array.from(select.options).forEach((opt) => {
                    const text = (opt.textContent || '').trim();
                    const lower = text.toLowerCase();
                    if (tokens.length > 0 && !tokens.every((t) => lower.includes(t))) {
                        return;
                    }

                    visibleCount++;
                    const isSelected = opt.value === select.value && !isPlaceholderOption(opt);

                    const itemBtn = document.createElement('button');
                    itemBtn.type = 'button';
                    itemBtn.className = `searchable-select-item${isSelected ? ' is-selected' : ''}`;
                    itemBtn.dataset.value = opt.value;

                    const textSpan = document.createElement('span');
                    textSpan.className = 'searchable-select-item-text';
                    textSpan.textContent = text;
                    itemBtn.appendChild(textSpan);

                    if (isSelected) {
                        const checkSvg = createSvg(
                            '<polyline points="20 6 9 17 4 12"></polyline>',
                            'searchable-select-check'
                        );
                        checkSvg.setAttribute('stroke-width', '2.5');
                        itemBtn.appendChild(checkSvg);
                    }

                    itemBtn.addEventListener('click', () => onChoose(opt.value));
                    listEl.appendChild(itemBtn);
                });

                if (visibleCount === 0) {
                    const emptyEl = document.createElement('div');
                    emptyEl.className = 'searchable-select-empty';
                    emptyEl.textContent = 'Tidak ada pilihan yang cocok.';
                    listEl.appendChild(emptyEl);
                }
            };

            window.initSearchableSelect = (select) => {
                if (!select) {
                    return;
                }

                const existingNext = select.nextElementSibling;
                if (existingNext && existingNext.classList.contains('searchable-select-ui')) {
                    existingNext.remove();
                }

                select.classList.add('searchable-select-native', 'hidden');

                const placeholder = select.dataset.placeholder || 'Pilih opsi...';
                const hasError = select.classList.contains('border-red-500');

                const ui = document.createElement('div');
                ui.className = 'searchable-select-ui';

                const trigger = document.createElement('button');
                trigger.type = 'button';
                trigger.className = `searchable-select-trigger${hasError ? ' is-invalid' : ''}`;

                const labelSpan = document.createElement('span');
                labelSpan.className = 'searchable-select-trigger-label';

                const chevronSvg = createSvg(
                    '<polyline points="6 9 12 15 18 9"></polyline>',
                    'searchable-select-chevron'
                );

                trigger.appendChild(labelSpan);
                trigger.appendChild(chevronSvg);

                const panel = document.createElement('div');
                panel.className = 'searchable-select-panel is-hidden hidden';

                const searchWrap = document.createElement('div');
                searchWrap.className = 'searchable-select-search-wrap';

                const searchIcon = createSvg(
                    '<circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line>',
                    'searchable-select-search-icon'
                );

                const searchInput = document.createElement('input');
                searchInput.type = 'text';
                searchInput.className = 'searchable-select-search';
                searchInput.placeholder = 'Ketik untuk mencari...';
                searchInput.autocomplete = 'off';

                searchWrap.appendChild(searchIcon);
                searchWrap.appendChild(searchInput);

                const listEl = document.createElement('div');
                listEl.className = 'searchable-select-list';

                panel.appendChild(searchWrap);
                panel.appendChild(listEl);
                ui.appendChild(trigger);
                ui.appendChild(panel);
                select.insertAdjacentElement('afterend', ui);

                const syncTriggerLabel = () => {
                    const selected = select.options[select.selectedIndex];
                    if (selected && !isPlaceholderOption(selected)) {
                        labelSpan.textContent = selected.textContent.trim();
                        labelSpan.classList.remove('is-placeholder');
                    } else {
                        labelSpan.textContent = placeholder;
                        labelSpan.classList.add('is-placeholder');
                    }
                };

                const chooseValue = (value) => {
                    select.value = value;
                    syncTriggerLabel();
                    closeAllSearchSelects();
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                };

                const refreshList = () => {
                    if (!panel.classList.contains('is-hidden')) {
                        buildOptionsList(select, listEl, searchInput.value, chooseValue);
                    }
                };

                select._searchableSync = syncTriggerLabel;
                select._searchableRefresh = refreshList;

                trigger.addEventListener('click', (event) => {
                    event.stopPropagation();
                    const isHidden = panel.classList.contains('is-hidden');
                    closeAllSearchSelects(ui);
                    if (isHidden) {
                        searchInput.value = '';
                        buildOptionsList(select, listEl, '', chooseValue);
                        positionPanel(trigger, panel);
                        ui.classList.add('is-open');
                        trigger.classList.add('is-open');
                        panel.classList.remove('is-hidden', 'hidden');
                        searchInput.focus();
                    } else {
                        closeAllSearchSelects();
                    }
                });

                searchInput.addEventListener('input', () => {
                    buildOptionsList(select, listEl, searchInput.value, chooseValue);
                });

                searchInput.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape') {
                        closeAllSearchSelects();
                        trigger.focus();
                    } else if (event.key === 'Enter') {
                        event.preventDefault();
                        const firstBtn = listEl.querySelector('button[data-value]');
                        if (firstBtn) {
                            chooseValue(firstBtn.dataset.value);
                        }
                    }
                });

                if (!initializedSelects.has(select)) {
                    initializedSelects.add(select);
                    select.addEventListener('searchable-select:refresh', () => {
                        select._searchableSync?.();
                        select._searchableRefresh?.();
                    });
                    select.addEventListener('change', () => {
                        select._searchableSync?.();
                    });
                }

                syncTriggerLabel();
            };

            document.addEventListener('DOMContentLoaded', () => {
                document.querySelectorAll('select[data-searchable-select]').forEach((select) => {
                    window.initSearchableSelect(select);
                });
            });

            document.addEventListener('click', (event) => {
                if (!event.target.closest('.searchable-select-ui')) {
                    closeAllSearchSelects();
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    closeAllSearchSelects();
                }
            });
        })();
    </script>
@endonce
