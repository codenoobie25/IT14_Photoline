<x-guest-layout>
    @php
        $hasStaff = isset($staffAccounts) && $staffAccounts->isNotEmpty();
        $defaultMode = $hasStaff && old('login_mode') !== 'email' && ! $errors->has('email')
            ? 'staff_quick'
            : 'email';
        $selectedStaffId = old('staff_id');
    @endphp

    <div class="photoline-login-heading">
        <p class="photoline-login-kicker">WELCOME BACK</p>
        <h2>Sign in to Photoline</h2>
        <p id="loginSubtitle">
            {{ $defaultMode === 'staff_quick' ? 'Tap your name and enter your password to sign in fast.' : 'Enter your account details to continue to your workspace.' }}
        </p>
    </div>

    <x-auth-session-status
        class="photoline-status"
        :status="session('status')"
    />

    @if ($hasStaff)
        <div class="pl-login-tabs" role="tablist" aria-label="Sign in method">
            <button type="button"
                    class="pl-login-tab {{ $defaultMode === 'staff_quick' ? 'is-active' : '' }}"
                    id="tabStaffQuick"
                    role="tab"
                    aria-selected="{{ $defaultMode === 'staff_quick' ? 'true' : 'false' }}"
                    data-mode="staff_quick">
                Staff Quick Login
            </button>
            <button type="button"
                    class="pl-login-tab {{ $defaultMode === 'email' ? 'is-active' : '' }}"
                    id="tabEmailLogin"
                    role="tab"
                    aria-selected="{{ $defaultMode === 'email' ? 'true' : 'false' }}"
                    data-mode="email">
                Manager / Email
            </button>
        </div>

        {{-- Staff Quick Login (1-click name + password only) --}}
        <form method="POST"
              action="{{ route('login') }}"
              id="staffQuickForm"
              @if ($defaultMode !== 'staff_quick') hidden @endif>
            @csrf
            <input type="hidden" name="login_mode" value="staff_quick">
            <input type="hidden" name="staff_id" id="quickStaffId" value="{{ $selectedStaffId }}">

            <div class="photoline-form-group">
                <label class="photoline-field-label">Select your staff account</label>
                <div class="pl-staff-grid" id="quickStaffGrid">
                    @foreach ($staffAccounts as $member)
                        @php($isSelected = (string) $selectedStaffId === (string) $member->id)
                        <button type="button"
                                class="pl-staff-chip {{ $isSelected ? 'is-selected' : '' }}"
                                data-staff-id="{{ $member->id }}"
                                aria-pressed="{{ $isSelected ? 'true' : 'false' }}">
                            <span class="pl-staff-avatar" aria-hidden="true">{{ strtoupper(substr($member->first_name ?? 'S', 0, 1)) }}</span>
                            <span class="pl-staff-meta">
                                <strong>{{ $member->full_name }}</strong>
                                <small>{{ $member->position ?: 'Staff' }} &middot; {{ $member->staff_id }}</small>
                            </span>
                        </button>
                    @endforeach
                </div>
                @error('staff_id')
                    <div class="photoline-error">{{ $message }}</div>
                @enderror
                <div class="photoline-error" id="quickStaffClientError" style="display:none">Please select your staff account first.</div>
            </div>

            <div class="photoline-form-group photoline-password-group">
                <label for="quick_password" class="photoline-field-label">Password</label>
                <input id="quick_password"
                       class="block w-full photoline-field"
                       type="password"
                       name="password"
                       required
                       autocomplete="current-password"
                       placeholder="Enter your password">
                @if ($defaultMode === 'staff_quick')
                    @error('password')
                        <div class="photoline-error">{{ $message }}</div>
                    @enderror
                @endif
            </div>

            <div class="photoline-login-options">
                <label for="remember_staff" class="photoline-check">
                    <input id="remember_staff" type="checkbox" name="remember" value="1">
                    <span>Remember me</span>
                </label>
            </div>

            <button type="submit" class="photoline-login-button">
                SIGN IN AS STAFF
            </button>
        </form>
    @endif

    {{-- Manager / Standard Email Login --}}
    <form method="POST"
          action="{{ route('login') }}"
          id="emailLoginForm"
          @if ($hasStaff && $defaultMode !== 'email') hidden @endif>
        @csrf
        <input type="hidden" name="login_mode" value="email">

        <div class="photoline-form-group">
            <x-input-label
                for="email"
                :value="__('Email address')"
                class="photoline-field-label"
            />

            <x-text-input
                id="email"
                class="block w-full photoline-field"
                type="email"
                name="email"
                :value="old('email')"
                required
                autofocus
                autocomplete="username"
                placeholder="Enter your email address"
            />

            <x-input-error
                :messages="$errors->get('email')"
                class="photoline-error"
            />
        </div>

        <div class="photoline-form-group photoline-password-group">
            <x-input-label
                for="password"
                :value="__('Password')"
                class="photoline-field-label"
            />

            <x-text-input
                id="password"
                class="block w-full photoline-field"
                type="password"
                name="password"
                required
                autocomplete="current-password"
                placeholder="Enter your password"
            />

            @if ($defaultMode === 'email')
                <x-input-error
                    :messages="$errors->get('password')"
                    class="photoline-error"
                />
            @endif
        </div>

        <div class="photoline-login-options">
            <label for="remember_me" class="photoline-check">
                <input id="remember_me" type="checkbox" name="remember" value="1">
                <span>Remember me</span>
            </label>

            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="photoline-forgot">
                    Forgot password?
                </a>
            @endif
        </div>

        <button type="submit" class="photoline-login-button">
            LOG IN
        </button>
    </form>

    <div class="photoline-login-footer">
        <span>PHOTOLINE</span>
        <span>Inventory and Transaction Management System</span>
    </div>

    <style>
        .pl-login-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px;
            padding: 4px;
            margin-bottom: 18px;
            border-radius: 9px;
            background: #eef3fb;
        }
        .pl-login-tab {
            border: 0;
            border-radius: 7px;
            padding: 9px 10px;
            background: transparent;
            color: #52627a;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: background .15s ease, color .15s ease;
        }
        .pl-login-tab.is-active {
            background: #ffffff;
            color: #1769e8;
            box-shadow: 0 1px 4px rgba(15, 35, 70, .12);
        }
        .pl-login-tab:focus-visible {
            outline: 2px solid #1769e8;
            outline-offset: 2px;
        }
        .pl-staff-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 8px;
            max-height: 210px;
            overflow-y: auto;
            padding-right: 2px;
        }
        .pl-staff-chip {
            display: flex;
            align-items: center;
            gap: 11px;
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #d9e2ee;
            border-radius: 9px;
            background: #f9fbfe;
            text-align: left;
            font-family: inherit;
            cursor: pointer;
            transition: border-color .15s ease, background .15s ease, box-shadow .15s ease;
        }
        .pl-staff-chip:hover {
            border-color: #93c5fd;
            background: #f0f6ff;
        }
        .pl-staff-chip.is-selected {
            border-color: #1769e8;
            background: #eaf2ff;
            box-shadow: 0 0 0 2px rgba(23, 105, 232, .16);
        }
        .pl-staff-chip:focus-visible {
            outline: 2px solid #1769e8;
            outline-offset: 2px;
        }
        .pl-staff-avatar {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: #1769e8;
            color: #fff;
            font-size: 13px;
            font-weight: 800;
            flex-shrink: 0;
        }
        .pl-staff-meta {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }
        .pl-staff-meta strong {
            color: #172033;
            font-size: 13px;
            font-weight: 700;
            line-height: 1.3;
        }
        .pl-staff-meta small {
            color: #52627a;
            font-size: 11px;
            line-height: 1.35;
        }
    </style>

    @if ($hasStaff)
    <script>
        (function () {
            var tabs = document.querySelectorAll('.pl-login-tab');
            var quickForm = document.getElementById('staffQuickForm');
            var emailForm = document.getElementById('emailLoginForm');
            var subtitle = document.getElementById('loginSubtitle');
            var quickStaffId = document.getElementById('quickStaffId');
            var quickPassword = document.getElementById('quick_password');
            var quickErr = document.getElementById('quickStaffClientError');
            var chips = document.querySelectorAll('#quickStaffGrid .pl-staff-chip');

            function switchMode(mode) {
                tabs.forEach(function (t) {
                    var active = t.dataset.mode === mode;
                    t.classList.toggle('is-active', active);
                    t.setAttribute('aria-selected', String(active));
                });
                quickForm.hidden = mode !== 'staff_quick';
                emailForm.hidden = mode !== 'email';
                if (subtitle) {
                    subtitle.textContent = mode === 'staff_quick'
                        ? 'Tap your name and enter your password to sign in fast.'
                        : 'Enter your account details to continue to your workspace.';
                }
            }

            tabs.forEach(function (tab) {
                tab.addEventListener('click', function () {
                    switchMode(tab.dataset.mode);
                });
            });

            chips.forEach(function (chip) {
                chip.addEventListener('click', function () {
                    chips.forEach(function (c) {
                        c.classList.remove('is-selected');
                        c.setAttribute('aria-pressed', 'false');
                    });
                    chip.classList.add('is-selected');
                    chip.setAttribute('aria-pressed', 'true');
                    quickStaffId.value = chip.dataset.staffId;
                    if (quickErr) quickErr.style.display = 'none';
                    if (quickPassword) quickPassword.focus();
                });
            });

            quickForm.addEventListener('submit', function (e) {
                if (!quickStaffId.value) {
                    e.preventDefault();
                    if (quickErr) quickErr.style.display = 'block';
                }
            });
        })();
    </script>
    @endif
</x-guest-layout>