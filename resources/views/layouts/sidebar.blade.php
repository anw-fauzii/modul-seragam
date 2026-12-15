<!-- Mobile Backdrop -->
<div id="mobileSidebarBackdrop"
    class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-xs transition-opacity duration-300 hidden opacity-0 lg:hidden"
    aria-hidden="true"></div>

<!-- Sidebar Container -->
<aside id="appSidebar"
    class="fixed inset-y-0 left-0 z-50 flex w-72 flex-col bg-slate-900 border-r border-slate-800/90 text-slate-300 transition-all duration-300 ease-in-out -translate-x-full lg:sticky lg:top-0 lg:h-screen lg:translate-x-0 lg:w-68 shrink-0 shadow-2xl lg:shadow-none">

    <!-- Sidebar Header / Logo (Pinned Top) -->
    <div class="flex h-16 shrink-0 items-center justify-between px-5 border-b border-slate-800/80 bg-slate-950/40">
        <a href="{{ route('home') }}" class="flex items-center gap-3">
            <img src="{{ asset('storage/logo/samping.png') }}" class="h-9 w-auto object-contain brightness-110 logo-full"
                alt="Logo PION Seragam Yayasan Prima Insani" onerror="this.src='{{ asset('logo.png') }}'; this.onerror=null;">
            <img src="{{ asset('logo.png') }}" class="h-9 w-9 object-contain brightness-110 logo-mini hidden"
                alt="Logo Mini" onerror="this.src='{{ asset('storage/logo/samping.png') }}'; this.onerror=null;">
        </a>
        <!-- Close button on mobile -->
        <button type="button" id="closeMobileSidebarBtn"
            class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-800 hover:text-white lg:hidden"
            aria-label="Tutup Menu">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <!-- Navigation Menu (Scrolls ONLY if items overflow screen height) -->
    <div class="flex-1 overflow-y-auto min-h-0 px-4 py-4 space-y-6 sidebar-scroll">

        <!-- Section 1: Menu Utama -->
        <div>
            <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2 menu-heading">
                Menu Utama
            </p>
            <nav class="space-y-1">
                <!-- Dashboard -->
                <div class="relative group/tooltip">
                    <a href="{{ route('home') }}"
                        class="group flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all {{ request()->routeIs('home') ? 'bg-gradient-to-r from-orange-600 to-amber-600 text-white shadow-md shadow-orange-600/30' : 'text-slate-300 hover:text-white hover:bg-slate-800/80' }}">
                        <div class="flex items-center gap-3">
                            <svg class="h-4 w-4 shrink-0 {{ request()->routeIs('home') ? 'text-white' : 'text-slate-400 group-hover:text-orange-400' }}"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                            </svg>
                            <span class="menu-text">Dashboard</span>
                        </div>
                    </a>
                    <div class="sidebar-tooltip">Dashboard</div>
                </div>
            </nav>
        </div>

        @php
            $seragamGroups = [
                [
                    'id' => 'submenu-seragam-master',
                    'label' => 'Master Data',
                    'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
                    'children' => [
                        [
                            'label' => 'Kategori',
                            'route' => 'admin.seragam.kategori.index',
                            'pattern' => 'admin.seragam.kategori.*',
                            'model' => \App\Models\Admin\Seragam\Kategori::class,
                        ],
                        [
                            'label' => 'Supplier',
                            'route' => 'admin.seragam.supplier.index',
                            'pattern' => 'admin.seragam.supplier.*',
                            'model' => \App\Models\Admin\Seragam\Supplier::class,
                        ],
                        [
                            'label' => 'Data Barang',
                            'route' => 'admin.seragam.barang.index',
                            'pattern' => 'admin.seragam.barang.*',
                            'model' => \App\Models\Admin\Seragam\Barang::class,
                        ],
                        [
                            'label' => 'Ukuran & Harga',
                            'route' => 'admin.seragam.barang-ukuran.index',
                            'pattern' => 'admin.seragam.barang-ukuran.*',
                            'model' => \App\Models\Admin\Seragam\BarangUkuran::class,
                        ],
                    ],
                ],
                [
                    'id' => 'submenu-seragam-transaksi',
                    'label' => 'Stok & Transaksi',
                    'icon' => 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z',
                    'children' => [
                        [
                            'label' => 'Mutasi Stok',
                            'route' => 'admin.seragam.stok-barang.index',
                            'pattern' => 'admin.seragam.stok-barang.*',
                            'model' => \App\Models\Admin\Seragam\StokBarang::class,
                        ],
                        [
                            'label' => 'Kartu Stok',
                            'route' => 'admin.seragam.kartu-stok.index',
                            'pattern' => 'admin.seragam.kartu-stok.*',
                            'model' => \App\Models\Admin\Seragam\StokBarang::class,
                        ],
                        [
                            'label' => 'Stock Opname',
                            'route' => 'admin.seragam.stock-opname.index',
                            'pattern' => 'admin.seragam.stock-opname.*',
                            'model' => \App\Models\Admin\Seragam\StockOpname::class,
                        ],
                        [
                            'label' => 'Pesanan',
                            'route' => 'admin.seragam.pesanan.index',
                            'pattern' => 'admin.seragam.pesanan.*',
                            'model' => \App\Models\Admin\Seragam\Pesanan::class,
                        ],
                        [
                            'label' => 'Retur',
                            'route' => 'admin.seragam.retur.index',
                            'pattern' => 'admin.seragam.retur.*',
                            'model' => \App\Models\Admin\Seragam\Retur::class,
                        ],
                    ],
                ],
            ];

            $visibleGroups = collect($seragamGroups)
                ->map(function (array $group): array {
                    $group['children'] = collect($group['children'])
                        ->filter(fn (array $child): bool => (bool) auth()->user()?->can('viewAny', $child['model']))
                        ->values()
                        ->all();

                    return $group;
                })
                ->filter(fn (array $group): bool => $group['children'] !== []);
        @endphp

        @if ($visibleGroups->isNotEmpty())
            <div>
                <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2 menu-heading">
                    Manajemen Seragam
                </p>
                <nav class="space-y-1">
                    @foreach ($visibleGroups as $group)
                        @php
                            $isGroupActive = collect($group['children'])
                                ->contains(fn (array $child): bool => request()->routeIs($child['pattern']));
                        @endphp

                        <div class="has-submenu relative">
                            <button type="button"
                                data-sidebar-toggle="{{ $group['id'] }}"
                                aria-expanded="{{ $isGroupActive ? 'true' : 'false' }}"
                                class="w-full group flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all {{ $isGroupActive ? 'bg-gradient-to-r from-orange-600 to-amber-600 text-white shadow-md shadow-orange-600/30' : 'text-slate-300 hover:text-white hover:bg-slate-800/80' }}">
                                <div class="flex items-center gap-3">
                                    <svg class="h-4 w-4 shrink-0 {{ $isGroupActive ? 'text-white' : 'text-slate-400 group-hover:text-orange-400' }}"
                                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="{{ $group['icon'] }}" />
                                    </svg>
                                    <span class="menu-text">{{ $group['label'] }}</span>
                                </div>
                                <svg class="h-3.5 w-3.5 shrink-0 menu-chevron transition-transform duration-200 {{ $isGroupActive ? 'rotate-180 text-white' : 'text-slate-400' }}"
                                    fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div id="{{ $group['id'] }}"
                                class="{{ $isGroupActive ? '' : 'hidden' }} space-y-1 pl-9 pr-2 pt-1.5 pb-1">
                                <div class="flyout-header hidden">{{ $group['label'] }}</div>
                                @foreach ($group['children'] as $child)
                                    @php $isChildActive = request()->routeIs($child['pattern']); @endphp
                                    <a href="{{ route($child['route']) }}"
                                        class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-xs font-medium transition-colors {{ $isChildActive ? 'bg-orange-500/15 text-orange-400 font-semibold' : 'text-slate-400 hover:bg-slate-800/70 hover:text-white' }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $isChildActive ? 'bg-orange-400' : 'bg-slate-600' }}"></span>
                                        <span>{{ $child['label'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </nav>
            </div>
        @endif

        @if (auth()->user()?->can('viewAny', \App\Models\Admin\Seragam\Pesanan::class))
            <div>
                <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2 menu-heading">
                    Laporan &amp; Analitik
                </p>
                <nav class="space-y-1">
                    <div class="relative group/tooltip">
                        @php $isStatActive = request()->routeIs('admin.seragam.statistik.*'); @endphp
                        <a href="{{ route('admin.seragam.statistik.index') }}"
                            class="group flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all {{ $isStatActive ? 'bg-gradient-to-r from-orange-600 to-amber-600 text-white shadow-md shadow-orange-600/30' : 'text-slate-300 hover:text-white hover:bg-slate-800/80' }}">
                            <div class="flex items-center gap-3">
                                <svg class="h-4 w-4 shrink-0 {{ $isStatActive ? 'text-white' : 'text-slate-400 group-hover:text-orange-400' }}"
                                    fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                </svg>
                                <span class="menu-text">Statistik &amp; Laporan</span>
                            </div>
                        </a>
                        <div class="sidebar-tooltip">Statistik &amp; Laporan</div>
                    </div>
                </nav>
            </div>
        @endif
    </div>

    <!-- Section 2: Akun & Logout (Pinned Bottom) -->
    <div class="shrink-0 p-3 border-t border-slate-800/80 bg-slate-950/40 relative group/tooltip">
        <a href="{{ route('logout') }}"
            onclick="event.preventDefault(); document.getElementById('sidebar-logout-form').submit();"
            class="group flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold text-rose-400 hover:text-rose-300 hover:bg-rose-500/10 transition-all">
            <div class="flex items-center gap-3">
                <svg class="h-4 w-4 shrink-0 text-rose-400 group-hover:text-rose-300" fill="none"
                    stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                <span class="menu-text">Keluar Sistem</span>
            </div>
        </a>
        <div class="sidebar-tooltip">Keluar Sistem</div>
        <form id="sidebar-logout-form" action="{{ route('logout') }}" method="POST" class="hidden">
            @csrf
        </form>
    </div>
</aside>
