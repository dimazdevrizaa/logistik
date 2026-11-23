@php
    $user = auth()->user();
    $role = $user?->role;
    $isStaff = in_array($role, ['logistik', 'admin', 'keuangan', 'pengawas'], true);
    $isFieldStaff = in_array($role, ['logistik', 'admin', 'pengawas'], true);
    $canAccessAllClusters = $user?->canAccessAllClusters() ?? false;
    $assignedClusterIds = $user?->assignedClusterIds() ?? [];
    $assignedWarehouseIds = $user?->assignedWarehouseIds() ?? [];
    $assignedClusterName = in_array($role, ['logistik', 'pengawas'], true)
        ? (count($assignedClusterIds) > 1 ? count($assignedClusterIds).' Cluster' : ($user?->cluster?->name ?? 'Belum ditugaskan'))
        : null;
    $assignedWarehouseName = in_array($role, ['logistik', 'pengawas'], true)
        ? (count($assignedWarehouseIds) > 1 ? count($assignedWarehouseIds).' Gudang' : ($user?->warehouse?->name ?? null))
        : null;
    $assignedClusterLabel = in_array($role, ['logistik', 'pengawas'], true)
        ? (collect([$assignedClusterName, $assignedWarehouseName])->filter()->join(' • ') ?: 'Belum ditugaskan')
        : null;

    // Nav model: each section is a label plus its links. Sections with no
    // visible links are dropped, so role changes never leave an empty header.
    $sections = collect([
        [
            'label' => 'Ringkasan',
            'links' => [
                ['route' => 'dashboard', 'active' => 'dashboard', 'icon' => 'i-dashboard', 'label' => 'Dashboard'],
                ['route' => 'logistik.guide', 'active' => 'logistik.guide', 'icon' => 'i-book', 'label' => 'Panduan Sistem'],
            ],
        ],
        [
            'label' => 'Inventaris',
            'show' => $isStaff,
            'links' => [
                ['route' => 'logistik.materials', 'active' => 'logistik.materials', 'icon' => 'i-box', 'label' => 'Material'],
                ['route' => 'logistik.tools', 'active' => 'logistik.tools', 'icon' => 'i-wrench', 'label' => 'Alat'],
                ['route' => $user?->assignedWarehouseId() ? 'logistik.warehouse-detail' : 'logistik.warehouses', 'query' => $user?->assignedWarehouseId() ? ['warehouse' => $user->assignedWarehouseId()] : [], 'active' => 'logistik.warehouses', 'icon' => 'i-box', 'label' => 'Gudang'],
                ['route' => 'logistik.suppliers', 'active' => 'logistik.suppliers', 'icon' => 'i-truck', 'label' => 'Supplier'],
                ['route' => 'logistik.categories', 'active' => 'logistik.categories', 'icon' => 'i-tags', 'label' => 'Kategori'],
            ],
        ],
        [
            'label' => 'Lapangan',
            'show' => $isFieldStaff,
            'links' => array_filter([
                $isFieldStaff ? ['route' => 'logistik.houses', 'active' => 'logistik.houses*', 'icon' => 'i-houses', 'label' => 'Rumah'] : null,
                $isFieldStaff ? ['route' => 'logistik.public-works', 'active' => 'logistik.public-works*', 'icon' => 'i-wrench', 'label' => 'Pekerjaan Umum'] : null,
                $canAccessAllClusters ? ['route' => 'logistik.clusters', 'active' => 'logistik.clusters', 'icon' => 'i-cluster', 'label' => 'Cluster'] : null,
                $isFieldStaff ? ['route' => 'logistik.transfers', 'active' => 'logistik.transfers', 'icon' => 'i-transfer', 'label' => 'Transfer Gudang'] : null,
                $isFieldStaff ? ['route' => 'logistik.alokasi', 'active' => 'logistik.alokasi', 'icon' => 'i-transfer', 'label' => 'Alokasi Material & Alat'] : null,
            ]),
        ],
        [
            'label' => 'Riwayat',
            'show' => $isStaff,
            'links' => [
                ['route' => 'logistik.material-log', 'active' => 'logistik.material-log', 'icon' => 'i-journal-text', 'label' => 'Catatan Material'],
                ['route' => 'logistik.tool-log', 'active' => 'logistik.tool-log', 'icon' => 'i-journal-check', 'label' => 'Catatan Alat'],
            ],
        ],
        [
            'label' => 'Keuangan',
            'show' => $isStaff,
            'links' => array_values(array_filter([
                in_array($role, ['admin', 'keuangan', 'pengawas'], true)
                    ? ['route' => $canAccessAllClusters ? 'admin.house-costs' : 'logistik.house-costs', 'active' => $canAccessAllClusters ? 'admin.house-costs*' : 'logistik.house-costs*', 'icon' => 'i-chart', 'label' => 'Biaya Rumah']
                    : null,
                $canAccessAllClusters || count($assignedClusterIds) > 1
                    ? ['route' => 'logistik.cluster-costs', 'active' => 'logistik.cluster-*', 'icon' => 'i-chart', 'label' => 'Biaya Cluster']
                    : ($user?->soleClusterId() ?? $user?->cluster_id ? ['route' => 'clusters.expenses', 'query' => [$user->soleClusterId() ?? $user->cluster_id], 'active' => 'clusters.expenses', 'icon' => 'i-chart', 'label' => 'Biaya Cluster'] : null),
            ])),
        ],
        [
            'label' => 'Admin',
            'show' => $role === 'admin',
            'links' => [
                ['route' => 'admin.users', 'active' => 'admin.users', 'icon' => 'i-people', 'label' => 'Manajemen User'],
            ],
        ],
    ])->filter(fn ($s) => $s['show'] ?? true)->values();

    $currentLabel = collect($sections)->flatMap(fn ($s) => $s['links'])
        ->first(fn ($l) => request()->routeIs($l['active']) || (($l['route'] ?? null) === 'logistik.alokasi' && request()->routeIs('logistik.transaksi')))['label'] ?? null;
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="dark">
<head>
    @include('partials.head')
    <script>
        // Applied before first paint and on every Livewire navigation so selected theme is preserved
        function applyTheme() {
            try {
                var t = localStorage.getItem('theme');
                if (t !== 'light' && t !== 'dark') {
                    t = 'dark'; // the operational ledger defaults to the night surface
                }
                document.documentElement.setAttribute('data-bs-theme', t);

                if (localStorage.getItem('sidebar-rail') === '1') {
                    document.documentElement.classList.add('is-rail-initial');
                }
            } catch (e) {}
        }
        applyTheme();
        document.addEventListener('livewire:navigated', applyTheme);
    </script>
</head>
<body class="bg-body">
    @include('partials.icons')

    <div
        class="app-shell d-flex"
        x-data="{
            rail: (function() { try { return localStorage.getItem('sidebar-rail') === '1' } catch(e) { return false } })(),
            open: false,
            mobileOpen: false,
            init() {
                this.$watch('rail', v => {
                    try { localStorage.setItem('sidebar-rail', v ? '1' : '0') } catch (e) {}
                    if (v) { document.documentElement.classList.add('is-rail-initial'); }
                    else { document.documentElement.classList.remove('is-rail-initial'); }
                })
            },
            theme: document.documentElement.getAttribute('data-bs-theme'),
            toggleTheme() {
                this.theme = this.theme === 'dark' ? 'light' : 'dark'
                document.documentElement.setAttribute('data-bs-theme', this.theme)
                try { localStorage.setItem('theme', this.theme) } catch (e) {}
            },
        }"
        :class="{ 'is-rail': rail, 'is-open': open }"
        @keydown.escape.window="open = false; mobileOpen = false;"
    >
        <div class="sidebar-backdrop" @click="open = false" aria-hidden="true"></div>

        <aside class="sidebar" aria-label="Navigasi utama">
            <!-- Brand -->
            <div class="app-header d-flex align-items-center justify-content-between px-3 border-bottom overflow-hidden">
                <a href="{{ route('dashboard') }}" class="rail-hide d-flex align-items-center text-decoration-none overflow-hidden my-auto">
                    <img src="{{ asset('images/logo-light.png') }}" alt="D'Royal Village" class="sidebar-label img-fluid d-dark-none" style="height: 32px; object-fit: contain;" />
                    <img src="{{ asset('images/logo-dark.png') }}" alt="D'Royal Village" class="sidebar-label img-fluid d-light-none" style="height: 32px; object-fit: contain;" />
                </a>

                <!-- Desktop rail toggle button -->
                <button
                    type="button"
                    class="btn btn-sm btn-icon text-secondary p-1.5 d-none d-lg-inline-flex align-items-center justify-content-center rounded-2 hover-bg flex-shrink-0"
                    :class="{ 'ms-1': !rail, 'mx-auto': rail }"
                    @click.stop="rail = !rail"
                    :aria-label="rail ? 'Lebarkan menu' : 'Ciutkan menu'"
                    :title="rail ? 'Lebarkan menu' : 'Ciutkan menu'"
                >
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect width="18" height="18" x="3" y="3" rx="2"/>
                        <path d="M9 3v18"/>
                    </svg>
                </button>
            </div>

            <!-- Navigation -->
            <nav 
                class="flex-grow-1 overflow-y-auto overflow-x-hidden px-3 pb-2 scroll-fade" 
                style="overscroll-behavior: contain;"
                x-data="{ isScrolling: false, scrollTimer: null }"
                :class="{ 'is-scrolling': isScrolling }"
                @scroll="
                    isScrolling = true;
                    clearTimeout(scrollTimer);
                    scrollTimer = setTimeout(() => { isScrolling = false; }, 800);
                "
            >
                @foreach ($sections as $section)
                    <div class="sidebar-section">
                        <span class="sidebar-label">{{ $section['label'] }}</span>
                    </div>
                    @foreach ($section['links'] as $link)
                        @php
                            $isActive = request()->routeIs($link['active'])
                                || (($link['route'] ?? null) === 'logistik.alokasi' && request()->routeIs('logistik.transaksi'))
                                || (in_array($link['route'] ?? null, ['logistik.warehouses', 'logistik.warehouse-detail'], true) && request()->routeIs('logistik.warehouses', 'logistik.warehouse-detail'));
                            if (($link['view'] ?? null) === 'history') {
                                $isActive = $isActive && request('view') === 'history';
                            } elseif (($link['view'] ?? null) === 'request') {
                                $isActive = $isActive && request('view', 'request') === 'request';
                            }
                        @endphp
                        <a
                            href="{{ Route::has($link['route']) ? route($link['route'], $link['query'] ?? []) : ($link['route'] === 'logistik.guide' ? url('panduan') : '#') }}"
                            class="sidebar-link {{ $isActive ? 'active' : '' }}"
                            data-label="{{ $link['label'] }}"
                            :title="rail ? '{{ $link['label'] }}' : ''"
                            @if ($isActive) aria-current="page" @endif
                            @click="open = false"
                        >
                            <svg width="17" height="17" fill="currentColor" aria-hidden="true"><use href="#{{ $link['icon'] }}"/></svg>
                            <span class="sidebar-label">{{ $link['label'] }}</span>
                        </a>
                    @endforeach
                @endforeach
            </nav>

            <!-- Account Footer -->
            <div class="border-top p-2 mt-auto">
                <div class="d-flex align-items-center justify-content-between user-profile-card p-1 rounded-3">
                    <div
                        class="d-flex align-items-center gap-2 overflow-hidden"
                        title="{{ trim(($user?->name ?? '') . ' — ' . ucfirst($role ?? '') . ($assignedClusterLabel ? ' • ' . $assignedClusterLabel : '')) }}"
                    >
                        <span class="d-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success fw-bold flex-shrink-0 extra-small" style="width: 32px; height: 32px;">
                            {{ $user?->initials() }}
                        </span>
                        <span class="sidebar-label overflow-hidden lh-sm">
                            <span class="d-block small fw-semibold text-body text-truncate">{{ $user?->name }}</span>
                            <span class="d-block extra-small text-secondary text-truncate">
                                {{ ucfirst($role ?? '') }}@if ($assignedClusterName) <span class="text-body-secondary">&bull;</span> <span class="{{ $user?->cluster_id ? 'text-success fw-medium' : 'text-warning fw-medium' }}">{{ $assignedClusterName }}</span>@endif
                            </span>
                            @if ($assignedWarehouseName)
                                <span class="d-block extra-small text-success fw-medium text-truncate">{{ $assignedWarehouseName }}</span>
                            @endif
                        </span>
                    </div>

                    <!-- Action buttons: Settings & Logout on far right -->
                    <div class="d-flex align-items-center gap-1 sidebar-label flex-shrink-0">
                        <a href="{{ route('profile.edit') }}" class="btn btn-icon text-secondary p-0 rounded-2 hover-bg d-inline-flex align-items-center justify-content-center border-0 bg-transparent" style="width: 32px; height: 32px;" title="Pengaturan" aria-label="Pengaturan">
                            <svg width="16" height="16" fill="currentColor" aria-hidden="true"><use href="#i-gear"/></svg>
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="m-0 d-inline-flex align-items-center">
                            @csrf
                            <button type="submit" class="btn btn-icon text-danger p-0 rounded-2 hover-bg d-inline-flex align-items-center justify-content-center border-0 bg-transparent" style="width: 32px; height: 32px;" title="Keluar" aria-label="Keluar">
                                <svg width="16" height="16" fill="currentColor" aria-hidden="true"><use href="#i-logout"/></svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </aside>

        <div class="main-content min-vh-100 d-flex flex-column">
            <!-- Mobile top bar header (Single Seamless Expanding Capsule) -->
            <header class="app-header-mobile d-lg-none sticky-top border shadow-sm rounded-4 mb-3 overflow-hidden" style="top: 0.5rem; z-index: 1060;" @click.outside="mobileOpen = false">
                <div class="d-flex align-items-center justify-content-between px-3" style="height: 56px; min-height: 56px;">
                    <div class="d-flex align-items-center gap-2 overflow-hidden">
                        <button type="button" class="btn btn-icon text-body p-2 d-inline-flex align-items-center justify-content-center rounded-3 hover-bg border-0 bg-transparent" @click="mobileOpen = !mobileOpen" :aria-label="mobileOpen ? 'Tutup menu' : 'Buka menu'" aria-controls="mobile-navigation-dropdown" :aria-expanded="mobileOpen.toString()">
                            <svg width="18" height="18" fill="currentColor" aria-hidden="true" :style="mobileOpen ? 'transform: rotate(90deg); transition: transform 0.2s ease;' : 'transition: transform 0.2s ease;'"><use href="#i-menu"/></svg>
                        </button>
                        <a href="{{ route('dashboard') }}" class="app-header-brand d-flex align-items-center text-decoration-none ms-1">
                            <img src="{{ asset('images/logo-light.png') }}" alt="D'Royal Village" class="img-fluid d-dark-none" style="height: 24px; object-fit: contain;" />
                            <img src="{{ asset('images/logo-dark.png') }}" alt="D'Royal Village" class="img-fluid d-light-none" style="height: 24px; object-fit: contain;" />
                        </a>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn p-0 border-0" @click="mobileOpen = !mobileOpen" aria-label="Buka atau tutup menu navigasi" aria-controls="mobile-navigation-dropdown" :aria-expanded="mobileOpen.toString()">
                            <span class="d-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success fw-bold extra-small" style="width: 32px; height: 32px;">
                                {{ $user?->initials() }}
                            </span>
                        </button>
                    </div>
                </div>

                <div id="mobile-navigation-dropdown" class="mobile-nav-dropdown d-lg-none" :class="{ 'is-open': mobileOpen }" :aria-hidden="(!mobileOpen).toString()" aria-label="Navigasi utama">
                    <nav class="mobile-nav-dropdown-content d-flex flex-column gap-1 p-3" aria-label="Menu utama">
                    @foreach ($sections as $section)
                        <div class="sidebar-section px-2 mt-2 mb-1 text-uppercase font-geist fw-bold extra-small text-secondary">
                            {{ $section['label'] }}
                        </div>
                        @foreach ($section['links'] as $link)
                            @php
                                $isActive = request()->routeIs($link['active']) || (($link['route'] ?? null) === 'logistik.alokasi' && request()->routeIs('logistik.transaksi'));
                                if (($link['view'] ?? null) === 'history') {
                                    $isActive = $isActive && request('view') === 'history';
                                } elseif (($link['view'] ?? null) === 'request') {
                                    $isActive = $isActive && request('view', 'request') === 'request';
                                }
                            @endphp
                            <a
                                href="{{ Route::has($link['route']) ? route($link['route'], $link['query'] ?? []) : ($link['route'] === 'logistik.guide' ? url('panduan') : '#') }}"
                                class="sidebar-link d-flex align-items-center gap-3 px-3 py-2 rounded-3 text-decoration-none {{ $isActive ? 'active bg-success-subtle text-success fw-bold' : 'text-body hover-bg' }}"
                                @if ($isActive) aria-current="page" @endif
                                @click="mobileOpen = false"
                            >
                                <svg width="18" height="18" fill="currentColor" aria-hidden="true"><use href="#{{ $link['icon'] }}"/></svg>
                                <span class="small">{{ $link['label'] }}</span>
                            </a>
                        @endforeach
                    @endforeach
                    </nav>
                    <div class="mobile-nav-dropdown-footer border-top p-3 d-flex align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-2 overflow-hidden">
                            <span class="d-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success fw-bold extra-small flex-shrink-0" style="width: 32px; height: 32px;">
                                {{ $user?->initials() }}
                            </span>
                            <div class="lh-sm overflow-hidden">
                                <div class="fw-bold small text-body text-truncate">{{ $user?->name }}</div>
                                <div class="extra-small text-secondary text-truncate">
                                    {{ ucfirst($role ?? '') }}@if ($assignedClusterLabel) <span class="text-body-secondary">&bull;</span> <span class="{{ $user?->cluster_id ? 'text-success fw-medium' : 'text-warning fw-medium' }}">{{ $assignedClusterLabel }}</span>@endif
                                </div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                            <a href="{{ route('profile.edit') }}" class="btn btn-icon text-secondary p-0 rounded-2 hover-bg d-inline-flex align-items-center justify-content-center border-0 bg-transparent" style="width: 44px; height: 44px;" title="Pengaturan" aria-label="Pengaturan" @click="mobileOpen = false">
                                <svg width="16" height="16" fill="currentColor" aria-hidden="true"><use href="#i-gear"/></svg>
                            </a>
                            <form method="POST" action="{{ route('logout') }}" class="m-0 d-inline-flex align-items-center">
                                @csrf
                                <button type="submit" class="btn btn-icon text-danger p-0 rounded-2 hover-bg d-inline-flex align-items-center justify-content-center border-0 bg-transparent" style="width: 44px; height: 44px;" title="Keluar" aria-label="Keluar">
                                    <svg width="16" height="16" fill="currentColor" aria-hidden="true"><use href="#i-logout"/></svg>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-grow-1 p-0 d-flex flex-column overflow-lg-hidden">
                <div 
                    class="main-card-container {{ request()->routeIs('logistik.materials') ? 'main-card-container--materials' : '' }} p-3 p-md-4 flex-grow-1 scroll-fade"
                    x-data="{ isScrolling: false, scrollTimer: null }"
                    :class="{ 'is-scrolling': isScrolling }"
                    @scroll="
                        isScrolling = true;
                        clearTimeout(scrollTimer);
                        scrollTimer = setTimeout(() => { isScrolling = false; }, 800);
                    "
                >
                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>
    @livewireScripts
</body>
</html>
