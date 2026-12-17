@once
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const closeAllDropdowns = () => {
                document.querySelectorAll('.action-dropdown-menu').forEach((menu) => {
                    menu.classList.add('hidden');
                });
                document.querySelectorAll('.action-dropdown-btn').forEach((btn) => {
                    btn.setAttribute('aria-expanded', 'false');
                });
            };

            document.addEventListener('click', (event) => {
                const btn = event.target.closest('.action-dropdown-btn');
                if (btn) {
                    event.stopPropagation();
                    const menu = btn.nextElementSibling;
                    const isHidden = menu.classList.contains('hidden');

                    closeAllDropdowns();

                    if (isHidden) {
                        menu.classList.remove('hidden');
                        const rect = btn.getBoundingClientRect();
                        const menuHeight = menu.offsetHeight;
                        const spaceBelow = window.innerHeight - rect.bottom;
                        const top = spaceBelow < menuHeight + 12
                            ? Math.max(12, rect.top - menuHeight - 6)
                            : rect.bottom + 6;
                        const left = Math.max(12, rect.right - menu.offsetWidth);

                        menu.style.top = `${top}px`;
                        menu.style.left = `${left}px`;
                        btn.setAttribute('aria-expanded', 'true');
                    }
                    return;
                }

                if (!event.target.closest('.action-dropdown-menu') || event.target.closest('.delete-button, .js-barcode-print-trigger, .js-pesanan-lunasi-btn')) {
                    closeAllDropdowns();
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    closeAllDropdowns();
                }
            });

            window.addEventListener('scroll', closeAllDropdowns, true);
            window.addEventListener('resize', closeAllDropdowns);
        });
    </script>
@endonce

