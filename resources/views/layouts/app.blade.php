
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Photoline') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="stylesheet" href="{{ asset('css/photoline-layout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/photoline-confirm.css') }}">
</head>
<body>
    @php
        $managerPageTitle = match (true) {
            request()->routeIs('branch-manager.dashboard') => 'Dashboard',
            request()->routeIs('branch-manager.users.*') => 'Staff Accounts',
            request()->routeIs('branch-manager.transactions.*') => 'Transactions',
            request()->routeIs('branch-manager.inventory.*') => 'Inventory',
            request()->routeIs('branch-manager.service-material-rules.*') => 'Service Material Rules',
            request()->routeIs('branch-manager.inventory-requests.*') => 'Inventory Requests',
            request()->routeIs('branch-manager.audits.*') => 'Audit Records',
            request()->routeIs('branch-manager.reports.*') => 'Reports',
            request()->routeIs('profile.*') => 'Profile',
            default => 'Workspace',
        };
    @endphp
    <div class="photoline-layout">
        <div class="photoline-backdrop" id="photolineBackdrop" aria-hidden="true"></div>
        <aside class="photoline-sidebar" id="photolineSidebar">
            <div class="photoline-brand-row">
                <a href="{{ route('branch-manager.dashboard') }}" class="photoline-brand">
                    <span class="photoline-brand-name">PHOTO<span>LINE</span></span>
                    <span class="photoline-brand-subtitle">Inventory &amp; Transaction System</span>
                </a>
                <button type="button" class="photoline-sidebar-close" id="photolineSidebarClose" aria-label="Close navigation">&times;</button>
            </div>

            <div class="photoline-menu-label">MAIN MENU</div>

            <nav class="photoline-menu" aria-label="Branch Manager navigation">
                <a href="{{ route('branch-manager.dashboard') }}"
                   class="photoline-nav-link {{ request()->routeIs('branch-manager.dashboard') ? 'active' : '' }}"
                   @if (request()->routeIs('branch-manager.dashboard')) aria-current="page" @endif>
                    <span class="photoline-nav-icon" aria-hidden="true">▦</span>
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('branch-manager.users.index') }}"
                   class="photoline-nav-link {{ request()->routeIs('branch-manager.users.*') ? 'active' : '' }}"
                   @if (request()->routeIs('branch-manager.users.*')) aria-current="page" @endif>
                    <span class="photoline-nav-icon" aria-hidden="true">♙</span>
                    <span>Users</span>
                </a>

                <a href="{{ route('branch-manager.transactions.index') }}"
                   class="photoline-nav-link {{ request()->routeIs('branch-manager.transactions.*') ? 'active' : '' }}"
                   @if (request()->routeIs('branch-manager.transactions.*')) aria-current="page" @endif>
                    <span class="photoline-nav-icon" aria-hidden="true">⇄</span>
                    <span>Transactions</span>
                </a>

                @php($lowStockTotal = array_sum(\App\Models\InventoryItem::lowStockCounts()))
                <a href="{{ route('branch-manager.inventory.index') }}"
                   class="photoline-nav-link {{ request()->routeIs('branch-manager.inventory.*') ? 'active' : '' }}"
                   @if (request()->routeIs('branch-manager.inventory.*')) aria-current="page" @endif
                   @if ($lowStockTotal > 0) title="{{ $lowStockTotal }} item(s) low or out of stock" @endif>
                    <span class="photoline-nav-icon" aria-hidden="true">▣</span>
                    <span>Inventory</span>
                    @if ($lowStockTotal > 0)
                        <span class="photoline-nav-badge">{{ $lowStockTotal }}</span>
                    @endif
                </a>

                <a href="{{ route('branch-manager.service-material-rules.index') }}"
                   class="photoline-nav-link {{ request()->routeIs('branch-manager.service-material-rules.*') ? 'active' : '' }}"
                   @if (request()->routeIs('branch-manager.service-material-rules.*')) aria-current="page" @endif>
                    <span class="photoline-nav-icon" aria-hidden="true">⚙</span>
                    <span>Material Rules</span>
                </a>

                @php($pendingInventoryRequests = \App\Models\InventoryRequest::where('status', 'pending')->count())
                <a href="{{ route('branch-manager.inventory-requests.index') }}"
                   class="photoline-nav-link {{ request()->routeIs('branch-manager.inventory-requests.*') ? 'active' : '' }}"
                   @if (request()->routeIs('branch-manager.inventory-requests.*')) aria-current="page" @endif>
                    <span class="photoline-nav-icon" aria-hidden="true">✉</span>
                    <span>Inventory Requests</span>
                    @if ($pendingInventoryRequests > 0)
                        <span class="photoline-nav-badge">{{ $pendingInventoryRequests }}</span>
                    @endif
                </a>

                <a href="{{ route('branch-manager.audits.index') }}"
                   class="photoline-nav-link {{ request()->routeIs('branch-manager.audits.*') ? 'active' : '' }}"
                   @if (request()->routeIs('branch-manager.audits.*')) aria-current="page" @endif>
                    <span class="photoline-nav-icon" aria-hidden="true">☷</span>
                    <span>Audit Records</span>
                </a>

                <a href="{{ route('branch-manager.reports.index') }}"
                   class="photoline-nav-link {{ request()->routeIs('branch-manager.reports.*') ? 'active' : '' }}"
                   @if (request()->routeIs('branch-manager.reports.*')) aria-current="page" @endif>
                    <span class="photoline-nav-icon" aria-hidden="true">▤</span>
                    <span>Reports</span>
                </a>

            </nav>

            <div class="photoline-sidebar-bottom">
                <a href="{{ route('profile.edit') }}"
                   class="photoline-account {{ request()->routeIs('profile.*') ? 'active' : '' }}"
                   title="Manage profile and password">
                    <div class="photoline-avatar" aria-hidden="true">
                        {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                    </div>

                    <div class="photoline-account-info">
                        <span class="photoline-account-name">{{ auth()->user()->name ?? 'User' }}</span>
                        <span class="photoline-account-role">Branch Manager</span>
                    </div>
                </a>

                <form method="POST" action="{{ route('logout') }}" data-confirm="Are you sure you want to log out?" data-confirm-title="Log out" data-confirm-ok="Log out">
                    @csrf

                    <button type="submit" class="photoline-logout">
                        <span class="photoline-nav-icon" aria-hidden="true">↪</span>
                        <span>Log out</span>
                    </button>
                </form>
            </div>
        </aside>

        <div class="photoline-main">
            <header class="photoline-topbar">
                <button type="button"
                        class="photoline-menu-toggle"
                        id="photolineMenuToggle"
                        aria-label="Toggle navigation"
                        aria-controls="photolineSidebar"
                        aria-expanded="false">
                    ☰
                </button>

                <div class="photoline-topbar-title">
                    <span class="photoline-topbar-kicker">PHOTO<span>LINE</span></span>
                    <span class="photoline-topbar-divider">/</span>
                    <span>{{ $managerPageTitle }}</span>
                </div>
            </header>

            @isset($header)
                <div class="photoline-page-heading">
                    {{ $header }}
                </div>
            @endisset

            <main class="photoline-page-content">
                {{ $slot }}
            </main>

            <footer class="photoline-footer">
                <span>Photoline Inventory &amp; Transaction System</span>
            </footer>
        </div>
    </div>

    <script>
        (function () {
            const menuToggle = document.getElementById('photolineMenuToggle');
            const sidebar = document.getElementById('photolineSidebar');
            const backdrop = document.getElementById('photolineBackdrop');
            const closeBtn = document.getElementById('photolineSidebarClose');

            function setOpen(open) {
                sidebar.classList.toggle('sidebar-open', open);
                if (backdrop) backdrop.classList.toggle('is-visible', open);
                menuToggle.setAttribute('aria-expanded', String(open));
                document.body.style.overflow = open ? 'hidden' : '';
            }

            menuToggle.addEventListener('click', function () {
                setOpen(!sidebar.classList.contains('sidebar-open'));
            });
            if (backdrop) backdrop.addEventListener('click', function () { setOpen(false); });
            if (closeBtn) closeBtn.addEventListener('click', function () { setOpen(false); menuToggle.focus(); });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && sidebar.classList.contains('sidebar-open')) {
                    setOpen(false);
                    menuToggle.focus();
                }
            });
        })();
    </script>
    <script src="{{ asset('js/photoline-confirm.js') }}"></script>
</body>
</html>