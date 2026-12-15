<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Staff' }} | {{ config('app.name', 'Photoline') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/staff-layout.css') }}?v={{ filemtime(public_path('css/staff-layout.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/photoline-confirm.css') }}?v={{ filemtime(public_path('css/photoline-confirm.css')) }}">
</head>
<body class="staffui-body">
    @php $staffUser = auth('staff')->user(); @endphp

    <div class="staffui-shell">
        <div class="staffui-backdrop" id="staffuiBackdrop" aria-hidden="true"></div>
        <aside class="staffui-sidebar" id="staffuiSidebar">
            <div class="staffui-brand-row">
                <a href="{{ route('staff.dashboard') }}" class="staffui-brand">
                    <span class="staffui-brand-name">PHOTO<span>LINE</span></span>
                    <span class="staffui-brand-tag">STAFF PORTAL</span>
                </a>
                <button type="button" class="staffui-sidebar-close" id="staffuiSidebarClose" aria-label="Close navigation">&times;</button>
            </div>

            <div class="staffui-menu-label">WORKSPACE</div>

            <nav class="staffui-menu" aria-label="Staff navigation">
                <a href="{{ route('staff.dashboard') }}"
                   class="staffui-link {{ request()->routeIs('staff.dashboard') ? 'is-active' : '' }}"
                   @if (request()->routeIs('staff.dashboard')) aria-current="page" @endif>
                    <span class="staffui-icon" aria-hidden="true">▦</span>
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('staff.transactions') }}"
                   class="staffui-link {{ request()->routeIs('staff.transactions*') ? 'is-active' : '' }}"
                   @if (request()->routeIs('staff.transactions*')) aria-current="page" @endif>
                    <span class="staffui-icon" aria-hidden="true">⇄</span>
                    <span>Transactions</span>
                </a>

                <a href="{{ route('staff.inventory') }}"
                   class="staffui-link {{ request()->routeIs('staff.inventory', 'staff.inventory.*') ? 'is-active' : '' }}"
                   @if (request()->routeIs('staff.inventory', 'staff.inventory.*')) aria-current="page" @endif>
                    <span class="staffui-icon" aria-hidden="true">▣</span>
                    <span>Inventory</span>
                </a>

                <a href="{{ route('staff.audits') }}"
                   class="staffui-link {{ request()->routeIs('staff.audits*') ? 'is-active' : '' }}"
                   @if (request()->routeIs('staff.audits*')) aria-current="page" @endif>
                    <span class="staffui-icon" aria-hidden="true">☷</span>
                    <span>Audits</span>
                </a>
            </nav>

            <div class="staffui-sidebar-bottom">
                <div class="staffui-account">
                    <div class="staffui-avatar" aria-hidden="true">{{ strtoupper(substr($staffUser->first_name ?? 'S', 0, 1)) }}</div>
                    <div class="staffui-account-info">
                        <span class="staffui-account-name">{{ $staffUser->full_name ?? 'Staff' }}</span>
                        <span class="staffui-account-role">{{ $staffUser->position ?? 'Staff' }}</span>
                    </div>
                </div>

                @php
                    $otherStaffAccounts = \App\Models\Staff::where('email', '!=', 'photolinemanager@gmail.com')
                        ->where('id', '!=', $staffUser?->id)
                        ->orderBy('first_name')
                        ->orderBy('last_name')
                        ->get(['id', 'staff_id', 'first_name', 'middle_name', 'last_name', 'position']);
                @endphp

                @if ($otherStaffAccounts->isNotEmpty())
                    <button type="button" class="staffui-switch-btn" id="staffuiSwitchOpen">
                        <span class="staffui-icon" aria-hidden="true">⇄</span>
                        <span>Switch Staff</span>
                    </button>
                @endif

                <form method="POST" action="{{ route('logout') }}" data-confirm="Are you sure you want to log out?" data-confirm-title="Log out" data-confirm-ok="Log out">
                    @csrf
                    <button type="submit" class="staffui-logout">
                        <span class="staffui-icon" aria-hidden="true">↪</span>
                        <span>Log out</span>
                    </button>
                </form>
            </div>
        </aside>

        <div class="staffui-main">
            <header class="staffui-topbar">
                <button type="button" class="staffui-toggle" id="staffuiToggle"
                        aria-label="Toggle navigation" aria-controls="staffuiSidebar" aria-expanded="false">☰</button>

                <div class="staffui-crumbs">
                    <span class="staffui-crumb-brand">PHOTO<span>LINE</span></span>
                    <span class="staffui-crumb-sep">/</span>
                    <span>{{ $title ?? 'Staff' }}</span>
                </div>

                <div class="staffui-topbar-user">
                    <span class="staffui-staffid">{{ $staffUser->staff_id ?? '' }}</span>
                </div>
            </header>

            <main class="staffui-content">
                {{ $slot }}
            </main>

            <footer class="staffui-footer">
                <span>Photoline Inventory &amp; Transaction System</span>
                <span>Staff Portal</span>
            </footer>
        </div>
    </div>

    @if ($otherStaffAccounts->isNotEmpty())
        @php
            $switchHasError = $errors->switchStaff->any();
            $oldSwitchId = old('switch_staff_id', old('staff_id'));
        @endphp
        <div class="staffui-switch-overlay {{ $switchHasError ? 'is-open' : '' }}" id="staffuiSwitchOverlay" role="dialog" aria-modal="true" aria-labelledby="staffuiSwitchTitle" @unless ($switchHasError) hidden @endunless>
            <div class="staffui-switch-modal">
                <div class="staffui-switch-head">
                    <h2 id="staffuiSwitchTitle">Switch Staff Account</h2>
                    <button type="button" class="staffui-switch-close" id="staffuiSwitchClose" aria-label="Close">&times;</button>
                </div>
                <p class="staffui-switch-sub">Tap the next staff member and enter their password.</p>

                <form method="POST" action="{{ route('staff.switch-account') }}" id="staffuiSwitchForm">
                    @csrf
                    <input type="hidden" name="staff_id" id="switchStaffIdInput" value="{{ $oldSwitchId }}">

                    <div class="staffui-switch-list">
                        @foreach ($otherStaffAccounts as $member)
                            @php $selected = (string) $oldSwitchId === (string) $member->id; @endphp
                            <button type="button"
                                    class="staffui-switch-chip {{ $selected ? 'is-selected' : '' }}"
                                    data-staff-id="{{ $member->id }}"
                                    aria-pressed="{{ $selected ? 'true' : 'false' }}">
                                <span class="staffui-switch-avatar" aria-hidden="true">{{ strtoupper(substr($member->first_name ?? 'S', 0, 1)) }}</span>
                                <span class="staffui-switch-meta">
                                    <strong>{{ $member->full_name }}</strong>
                                    <small>{{ $member->position ?: 'Staff' }} &middot; {{ $member->staff_id }}</small>
                                </span>
                            </button>
                        @endforeach
                    </div>

                    <div class="staffui-switch-err" id="switchSelectErr" style="display:none">Please select a staff account first.</div>
                    @if ($errors->switchStaff->has('staff_id'))
                        <div class="staffui-switch-err">{{ $errors->switchStaff->first('staff_id') }}</div>
                    @endif
                    @if ($errors->switchStaff->has('password'))
                        <div class="staffui-switch-err">{{ $errors->switchStaff->first('password') }}</div>
                    @endif

                    <div class="staffui-field" style="margin-top:12px">
                        <label for="switchStaffPassword">Password</label>
                        <input id="switchStaffPassword" type="password" name="password" required autocomplete="current-password" placeholder="Enter staff password">
                    </div>

                    <div class="staffui-switch-actions">
                        <button type="button" class="staffui-btn staffui-btn-outline" id="staffuiSwitchCancel">Cancel</button>
                        <button type="submit" class="staffui-btn">Switch Account</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <script>
        (function () {
            var toggle = document.getElementById('staffuiToggle');
            var sidebar = document.getElementById('staffuiSidebar');
            var backdrop = document.getElementById('staffuiBackdrop');
            var closeBtn = document.getElementById('staffuiSidebarClose');

            function setOpen(open) {
                sidebar.classList.toggle('is-open', open);
                if (backdrop) backdrop.classList.toggle('is-visible', open);
                toggle.setAttribute('aria-expanded', String(open));
                document.body.style.overflow = open ? 'hidden' : '';
            }

            toggle.addEventListener('click', function () {
                setOpen(!sidebar.classList.contains('is-open'));
            });
            if (backdrop) backdrop.addEventListener('click', function () { setOpen(false); });
            if (closeBtn) closeBtn.addEventListener('click', function () { setOpen(false); toggle.focus(); });

            var switchOpen = document.getElementById('staffuiSwitchOpen');
            var switchOverlay = document.getElementById('staffuiSwitchOverlay');
            var switchClose = document.getElementById('staffuiSwitchClose');
            var switchCancel = document.getElementById('staffuiSwitchCancel');
            var switchForm = document.getElementById('staffuiSwitchForm');
            var switchIdInput = document.getElementById('switchStaffIdInput');
            var switchPwd = document.getElementById('switchStaffPassword');
            var switchSelectErr = document.getElementById('switchSelectErr');

            function setSwitchOpen(open) {
                if (!switchOverlay) return;
                switchOverlay.hidden = !open;
                switchOverlay.classList.toggle('is-open', open);
                document.body.style.overflow = open ? 'hidden' : '';
                if (open) {
                    setOpen(false);
                    if (switchIdInput && switchIdInput.value && switchPwd) {
                        switchPwd.focus();
                    }
                }
            }

            if (switchOpen) switchOpen.addEventListener('click', function () { setSwitchOpen(true); });
            if (switchClose) switchClose.addEventListener('click', function () { setSwitchOpen(false); });
            if (switchCancel) switchCancel.addEventListener('click', function () { setSwitchOpen(false); });
            if (switchOverlay) {
                switchOverlay.addEventListener('click', function (e) {
                    if (e.target === switchOverlay) setSwitchOpen(false);
                });
                switchOverlay.querySelectorAll('.staffui-switch-chip').forEach(function (chip) {
                    chip.addEventListener('click', function () {
                        switchOverlay.querySelectorAll('.staffui-switch-chip').forEach(function (c) {
                            c.classList.remove('is-selected');
                            c.setAttribute('aria-pressed', 'false');
                        });
                        chip.classList.add('is-selected');
                        chip.setAttribute('aria-pressed', 'true');
                        if (switchIdInput) switchIdInput.value = chip.dataset.staffId;
                        if (switchSelectErr) switchSelectErr.style.display = 'none';
                        if (switchPwd) switchPwd.focus();
                    });
                });
            }
            if (switchForm) {
                switchForm.addEventListener('submit', function (e) {
                    if (!switchIdInput || !switchIdInput.value) {
                        e.preventDefault();
                        if (switchSelectErr) switchSelectErr.style.display = 'block';
                    }
                });
            }

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    if (switchOverlay && !switchOverlay.hidden) {
                        setSwitchOpen(false);
                    } else if (sidebar.classList.contains('is-open')) {
                        setOpen(false);
                        toggle.focus();
                    }
                }
            });
        })();
    </script>
    <script src="{{ asset('js/photoline-confirm.js') }}?v={{ filemtime(public_path('js/photoline-confirm.js')) }}"></script>
</body>
</html>
