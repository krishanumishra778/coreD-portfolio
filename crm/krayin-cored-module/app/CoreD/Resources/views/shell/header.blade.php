{{--
    CoreDhristi CRM top navigation. Included by the shell layout (shell/override/components/layouts/index.blade.php).

    - Logo (left), module capsule + grouped mega-menu (centre, >= 1024px), CRM utilities (right).
    - Below 1024px: logo, search, quick create, notifications and a menu button that opens a grouped drawer.
    - Search, Quick Create and Notifications are Krayin's own components, included unchanged. The search button opens
      Krayin's Ctrl+K search dialog; the inline search field of that component is not shown.
    - Links, labels, active state and visibility come from Krayin's admin menu (role permissions applied):
      App\CoreD\Services\AdminShell::groups().
    - Text that comes from data (menu labels, user name) is marked v-pre so Vue never evaluates it as a template.
--}}
@php
    $cdGroups = \App\CoreD\Services\AdminShell::groups();
    $cdUser = auth()->guard('user')->user();
    $cdBrand = app_path('CoreD/Resources/brand').'/';
    $cdV = substr(md5((string) @md5_file($cdBrand.'logo-dark.svg').(string) @md5_file($cdBrand.'mark-dark.svg')), 0, 8);
    $cdRtl = in_array(app()->getLocale(), ['fa', 'ar']);
    $cdDark = (int) (request()->cookie('dark_mode') ?? 0);
@endphp

<a href="#cd-main" class="cd-skip">Skip to content</a>

<header class="cd-header" id="cd-header">
    <div class="cd-header-bar">
        <!-- Logo -->
        <a
            class="cd-logo"
            href="{{ route('admin.dashboard.index') }}"
            aria-label="{{ config('app.name') }} CRM, dashboard"
        >
            <img class="cd-logo-full" src="{{ url('cored/brand/logo-dark.svg') }}?v={{ $cdV }}" alt="" width="125" height="40">
            <img class="cd-logo-mark" src="{{ url('cored/brand/mark-dark.svg') }}?v={{ $cdV }}" alt="" width="36" height="38">
        </a>

        <!-- Module capsule, mega-menu and mobile drawer -->
        <v-cored-nav>
            <div class="cd-nav">
                <div class="cd-capsule">
                    <ul class="cd-capsule-list">
                        @foreach ($cdGroups as $cdGroup)
                            <li><span class="cd-capsule-btn {{ $cdGroup['active'] ? 'is-current' : '' }}" v-pre>{{ $cdGroup['label'] }}<span class="cd-caret" aria-hidden="true"></span></span></li>
                        @endforeach
                    </ul>
                </div>

                <span class="cd-menu-btn" aria-hidden="true"><span class="cd-burger"><span></span><span></span></span></span>
            </div>
        </v-cored-nav>

        <!-- CRM utilities -->
        <div class="cd-utils">
            <button
                type="button"
                class="cd-search-btn"
                data-cd-search
                aria-keyshortcuts="Control+K Meta+K"
                aria-label="Search the CRM (Ctrl+K)"
                title="Search (Ctrl+K)"
            >
                <span class="icon-search" aria-hidden="true"></span>
                <span class="cd-search-label">Search</span>
                <kbd class="cd-kbd" aria-hidden="true">Ctrl K</kbd>
            </button>

            {{-- Krayin's search component: provides the Ctrl+K dialog. Its inline field is hidden (the button above opens the dialog). --}}
            <div class="cd-search-host">
                @include('admin::components.layouts.header.desktop.mega-search')
            </div>

            <div class="cd-util cd-quick">
                @include('admin::components.layouts.header.quick-creation')
            </div>

            <div class="cd-util cd-bell">
                @include('admin::components.layouts.header.notifications')
            </div>

            <div class="cd-util cd-theme">
                <v-cored-theme>
                    <span class="cd-icon-btn"><span class="{{ $cdDark ? 'icon-light' : 'icon-dark' }}" aria-hidden="true"></span></span>
                </v-cored-theme>
            </div>

            <!-- Account -->
            <div class="cd-util cd-account">
                <x-admin::dropdown position="bottom-{{ $cdRtl ? 'left' : 'right' }}">
                    <x-slot:toggle>
                        <button type="button" class="cd-avatar" aria-label="Account menu" aria-haspopup="true">
                            @if ($cdUser->image)
                                <img src="{{ $cdUser->image_url }}" alt="">
                            @else
                                <span v-pre>{{ mb_strtoupper(mb_substr($cdUser->name, 0, 1)) }}</span>
                            @endif
                        </button>
                    </x-slot>

                    <x-slot:content class="cd-account-menu mt-2 !p-0">
                        <div class="cd-account-head">
                            <p class="cd-account-name" v-pre>{{ $cdUser->name }}</p>
                            <p class="cd-account-meta">@lang('admin::app.layouts.app-version', ['version' => core()->version()])</p>
                        </div>

                        <div class="cd-account-links">
                            <a href="{{ route('admin.user.account.edit') }}">@lang('admin::app.layouts.my-account')</a>
                            <a
                                href="{{ route('admin.session.destroy') }}"
                                onclick="event.preventDefault(); document.getElementById('cdLogout').submit();"
                            >@lang('admin::app.layouts.sign-out')</a>
                        </div>
                    </x-slot>
                </x-admin::dropdown>
            </div>
        </div>
    </div>
</header>

<form method="POST" action="{{ route('admin.session.destroy') }}" id="cdLogout" class="hidden">
    @csrf
    @method('DELETE')
</form>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-cored-nav-template"
    >
        <div class="cd-nav" ref="root" @focusout="onFocusOut">
            <!-- Desktop: module capsule -->
            <nav class="cd-capsule" aria-label="CRM sections">
                <ul class="cd-capsule-list" role="list">
                    @foreach ($cdGroups as $cdGroup)
                        <li>
                            <button
                                type="button"
                                class="cd-capsule-btn {{ $cdGroup['active'] ? 'is-current' : '' }}"
                                :class="{ 'is-open': open === '{{ $cdGroup['key'] }}' }"
                                :aria-expanded="open === '{{ $cdGroup['key'] }}' ? 'true' : 'false'"
                                aria-controls="cd-mega"
                                data-cd-group="{{ $cdGroup['key'] }}"
                                @click="toggle('{{ $cdGroup['key'] }}', $event)"
                                @keydown="onTriggerKey($event, '{{ $cdGroup['key'] }}')"
                            >
                                <span v-pre>{{ $cdGroup['label'] }}</span>
                                @if ($cdGroup['active'])
                                    <span class="cd-sr">(current section)</span>
                                @endif
                                <span class="cd-caret" aria-hidden="true"></span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <!-- Desktop: grouped mega-menu -->
            <div
                id="cd-mega"
                class="cd-mega"
                ref="panel"
                v-show="open"
                @keydown="onPanelKey"
            >
                <div class="cd-mega-grid" style="--cd-cols: {{ max(1, count($cdGroups)) }}">
                    @foreach ($cdGroups as $cdGroup)
                        <section
                            class="cd-mega-col"
                            :class="{ 'is-focus': open === '{{ $cdGroup['key'] }}' }"
                            data-cd-col="{{ $cdGroup['key'] }}"
                            aria-labelledby="cd-mega-h-{{ $cdGroup['key'] }}"
                        >
                            <h2 class="cd-mega-h" id="cd-mega-h-{{ $cdGroup['key'] }}" v-pre>{{ $cdGroup['label'] }}</h2>

                            <ul class="cd-mega-list" role="list">
                                @foreach ($cdGroup['links'] as $cdLink)
                                    <li>
                                        <a
                                            href="{{ $cdLink['url'] }}"
                                            class="cd-mega-link {{ $cdLink['active'] ? 'is-active' : '' }}"
                                            data-cd-link="{{ $cdLink['key'] }}"
                                            @if ($cdLink['active']) aria-current="page" @endif
                                        >
                                            <span class="cd-mega-icon {{ $cdLink['icon'] }}" aria-hidden="true"></span>
                                            <span class="cd-mega-text" v-pre>
                                                <span class="cd-mega-name">{{ $cdLink['name'] }}</span>
                                                @if ($cdLink['hint'])
                                                    <span class="cd-mega-hint">{{ $cdLink['hint'] }}</span>
                                                @endif
                                            </span>
                                        </a>

                                        @if ($cdLink['children'])
                                            <ul class="cd-mega-sub" role="list" aria-label="{{ $cdLink['name'] }}">
                                                @foreach ($cdLink['children'] as $cdChild)
                                                    <li>
                                                        <a
                                                            href="{{ $cdChild['url'] }}"
                                                            class="cd-mega-chip {{ $cdChild['active'] ? 'is-active' : '' }}"
                                                            data-cd-link="{{ $cdChild['key'] }}"
                                                            @if ($cdChild['active']) aria-current="page" @endif
                                                            v-pre
                                                        >{{ $cdChild['name'] }}</a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>

                <p class="cd-mega-foot" aria-hidden="true">
                    <span><kbd class="cd-kbd">Ctrl K</kbd> Search</span>
                    <span><kbd class="cd-kbd">↑ ↓ ← →</kbd> Move</span>
                    <span><kbd class="cd-kbd">Esc</kbd> Close</span>
                </p>
            </div>

            <!-- Mobile: menu button -->
            <button
                type="button"
                class="cd-menu-btn"
                ref="menuBtn"
                :aria-expanded="drawer ? 'true' : 'false'"
                aria-controls="cd-drawer"
                @click="openDrawer"
            >
                <span class="cd-burger" aria-hidden="true"><span></span><span></span></span>
                <span class="cd-sr">Menu</span>
            </button>

            <!-- Mobile: grouped drawer -->
            <Teleport to="body">
                <div
                    class="cd-drawer-wrap"
                    v-if="drawer"
                    @keydown="onDrawerKey"
                >
                    <div class="cd-drawer-backdrop" @click="closeDrawer(true)"></div>

                    <div
                        id="cd-drawer"
                        class="cd-drawer"
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="cd-drawer-title"
                        ref="drawer"
                    >
                        <div class="cd-drawer-head">
                            <p class="cd-drawer-title" id="cd-drawer-title">Menu</p>

                            <button
                                type="button"
                                class="cd-drawer-close"
                                ref="closeBtn"
                                @click="closeDrawer(true)"
                            >
                                <span class="icon-cross-large" aria-hidden="true"></span>
                                <span class="cd-sr">Close menu</span>
                            </button>
                        </div>

                        <div class="cd-drawer-body">
                            <button
                                type="button"
                                class="cd-drawer-search"
                                data-cd-search
                                @click="closeDrawer(false)"
                            >
                                <span class="icon-search" aria-hidden="true"></span>
                                <span>Search the CRM</span>
                            </button>

                            <nav aria-label="CRM sections">
                                @foreach ($cdGroups as $cdGroup)
                                    <section class="cd-drawer-group" aria-labelledby="cd-drawer-h-{{ $cdGroup['key'] }}">
                                        <h2 class="cd-drawer-h" id="cd-drawer-h-{{ $cdGroup['key'] }}" v-pre>{{ $cdGroup['label'] }}</h2>

                                        <ul role="list">
                                            @foreach ($cdGroup['links'] as $cdLink)
                                                <li>
                                                    <a
                                                        href="{{ $cdLink['url'] }}"
                                                        class="cd-drawer-link {{ $cdLink['active'] ? 'is-active' : '' }}"
                                                        @if ($cdLink['active']) aria-current="page" @endif
                                                    >
                                                        <span class="{{ $cdLink['icon'] }}" aria-hidden="true"></span>
                                                        <span v-pre>{{ $cdLink['name'] }}</span>
                                                    </a>

                                                    @if ($cdLink['children'])
                                                        <ul class="cd-drawer-sub" role="list" aria-label="{{ $cdLink['name'] }}">
                                                            @foreach ($cdLink['children'] as $cdChild)
                                                                <li>
                                                                    <a
                                                                        href="{{ $cdChild['url'] }}"
                                                                        class="cd-mega-chip {{ $cdChild['active'] ? 'is-active' : '' }}"
                                                                        @if ($cdChild['active']) aria-current="page" @endif
                                                                        v-pre
                                                                    >{{ $cdChild['name'] }}</a>
                                                                </li>
                                                            @endforeach
                                                        </ul>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                    </section>
                                @endforeach
                            </nav>
                        </div>

                        <div class="cd-drawer-foot">
                            <p class="cd-drawer-user" v-pre>{{ $cdUser->name }}</p>

                            <div class="cd-drawer-actions">
                                <button
                                    type="button"
                                    class="cd-drawer-action"
                                    :aria-pressed="isDark ? 'true' : 'false'"
                                    @click="toggleTheme"
                                >
                                    <span :class="isDark ? 'icon-light' : 'icon-dark'" aria-hidden="true"></span>
                                    <span>Dark theme</span>
                                </button>

                                <a class="cd-drawer-action" href="{{ route('admin.user.account.edit') }}">
                                    <span class="icon-user" aria-hidden="true"></span>
                                    <span>@lang('admin::app.layouts.my-account')</span>
                                </a>

                                <button
                                    type="button"
                                    class="cd-drawer-action"
                                    @click="signOut"
                                >
                                    <span class="icon-forward" aria-hidden="true"></span>
                                    <span>@lang('admin::app.layouts.sign-out')</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </Teleport>
        </div>
    </script>

    <script
        type="text/x-template"
        id="v-cored-theme-template"
    >
        <button
            type="button"
            class="cd-icon-btn"
            :aria-pressed="isDark ? 'true' : 'false'"
            :title="isDark ? 'Switch to light theme' : 'Switch to dark theme'"
            @click="toggle"
        >
            <span :class="isDark ? 'icon-light' : 'icon-dark'" aria-hidden="true"></span>
            <span class="cd-sr">Dark theme</span>
        </button>
    </script>

    <script type="module">
        /*
         * Theme: same cookie and events as Krayin's own toggle (v-dark), so pages that listen for 'change-theme'
         * (charts, date pickers) keep working. Shared by the header button and the drawer button.
         */
        const cdTheme = {
            isDark() {
                return document.documentElement.classList.contains('dark');
            },

            toggle(emitter) {
                const dark = ! this.isDark();
                const expires = new Date();

                expires.setMonth(expires.getMonth() + 1);

                document.cookie = 'dark_mode=' + (dark ? 1 : 0) + '; path=/; expires=' + expires.toGMTString();
                document.documentElement.classList.toggle('dark', dark);

                (emitter || window.emitter)?.emit('change-theme', dark ? 'dark' : 'light');
                window.dispatchEvent(new CustomEvent('cd-theme', { detail: dark }));

                return dark;
            },
        };

        /* Search buttons open Krayin's Ctrl+K dialog (the mega search component listens for the shortcut on window). */
        document.addEventListener('click', (event) => {
            if (! event.target.closest('[data-cd-search]')) {
                return;
            }

            event.preventDefault();

            window.dispatchEvent(new KeyboardEvent('keydown', { key: 'k', ctrlKey: true, bubbles: true }));
        });

        /* Header shadow once the page scrolls under it. */
        const cdOnScroll = () => document.documentElement.classList.toggle('cd-scrolled', window.scrollY > 4);

        window.addEventListener('scroll', cdOnScroll, { passive: true });
        cdOnScroll();

        const cdFocusable = 'a[href], button:not([disabled]), input:not([disabled]), select, textarea, [tabindex]:not([tabindex="-1"])';

        app.component('v-cored-theme', {
            template: '#v-cored-theme-template',

            data() {
                return { isDark: cdTheme.isDark() };
            },

            mounted() {
                this.sync = (event) => { this.isDark = event.detail; };
                window.addEventListener('cd-theme', this.sync);
            },

            beforeUnmount() {
                window.removeEventListener('cd-theme', this.sync);
            },

            methods: {
                toggle() {
                    cdTheme.toggle(this.$emitter);
                },
            },
        });

        app.component('v-cored-nav', {
            template: '#v-cored-nav-template',

            data() {
                return {
                    open: null,
                    drawer: false,
                    isDark: cdTheme.isDark(),
                };
            },

            mounted() {
                this.trigger = null;

                this.onDocPointer = (event) => {
                    if (this.open && ! this.$refs.root.contains(event.target)) {
                        this.close(false);
                    }
                };

                this.onDocKey = (event) => {
                    if ((event.ctrlKey || event.metaKey) && event.key?.toLowerCase() === 'k') {
                        // Search takes over: close our menus first (no focus return; the dialog takes focus).
                        this.close(false);
                        this.closeDrawer(false);

                        return;
                    }

                    if (event.key === 'Escape' && this.open && ! this.drawer) {
                        this.close(true);
                    }
                };

                this.onSync = (event) => { this.isDark = event.detail; };

                this.desktop = window.matchMedia('(min-width: 1024px)');
                this.onMedia = () => {
                    if (this.desktop.matches) {
                        this.closeDrawer(false);
                    } else {
                        this.close(false);
                    }
                };

                document.addEventListener('pointerdown', this.onDocPointer);
                document.addEventListener('keydown', this.onDocKey);
                window.addEventListener('cd-theme', this.onSync);
                this.desktop.addEventListener?.('change', this.onMedia);
            },

            beforeUnmount() {
                document.removeEventListener('pointerdown', this.onDocPointer);
                document.removeEventListener('keydown', this.onDocKey);
                window.removeEventListener('cd-theme', this.onSync);
                this.desktop.removeEventListener?.('change', this.onMedia);
                document.documentElement.classList.remove('cd-lock');
            },

            methods: {
                /* ---------- Desktop mega-menu ---------- */

                toggle(key, event) {
                    this.trigger = event?.currentTarget || this.triggerFor(key);

                    if (this.open === key) {
                        this.close(true);

                        return;
                    }

                    this.open = key;
                },

                close(returnFocus) {
                    if (! this.open) {
                        return;
                    }

                    const trigger = this.trigger || this.triggerFor(this.open);

                    this.open = null;

                    if (returnFocus && trigger) {
                        trigger.focus();
                    }
                },

                triggerFor(key) {
                    return this.$refs.root?.querySelector(`[data-cd-group="${key}"]`);
                },

                triggers() {
                    return [...this.$refs.root.querySelectorAll('[data-cd-group]')];
                },

                columnLinks(key) {
                    return [...this.$refs.panel.querySelectorAll(`[data-cd-col="${key}"] a[href]`)];
                },

                openAndFocus(key, last = false) {
                    this.trigger = this.triggerFor(key);
                    this.open = key;

                    this.$nextTick(() => {
                        const links = this.columnLinks(key);

                        (last ? links[links.length - 1] : links[0])?.focus();
                    });
                },

                onTriggerKey(event, key) {
                    const triggers = this.triggers();
                    const index = triggers.indexOf(event.currentTarget);
                    const rtl = document.documentElement.dir === 'rtl';

                    switch (event.key) {
                        case 'ArrowDown':
                            event.preventDefault();
                            this.openAndFocus(key);
                            break;

                        case 'ArrowUp':
                            event.preventDefault();
                            this.openAndFocus(key, true);
                            break;

                        case 'ArrowRight':
                        case 'ArrowLeft': {
                            event.preventDefault();

                            const step = (event.key === 'ArrowRight') !== rtl ? 1 : -1;
                            const next = triggers[(index + step + triggers.length) % triggers.length];

                            next.focus();

                            if (this.open) {
                                this.trigger = next;
                                this.open = next.dataset.cdGroup;
                            }

                            break;
                        }

                        case 'Home':
                            event.preventDefault();
                            triggers[0]?.focus();
                            break;

                        case 'End':
                            event.preventDefault();
                            triggers[triggers.length - 1]?.focus();
                            break;
                    }
                },

                onPanelKey(event) {
                    const link = event.target.closest('a[href]');

                    if (! link) {
                        return;
                    }

                    const column = link.closest('[data-cd-col]');
                    const key = column?.dataset.cdCol;
                    const links = this.columnLinks(key);
                    const index = links.indexOf(link);
                    const keys = this.triggers().map((trigger) => trigger.dataset.cdGroup);
                    const rtl = document.documentElement.dir === 'rtl';

                    switch (event.key) {
                        case 'ArrowDown':
                            event.preventDefault();
                            links[(index + 1) % links.length]?.focus();
                            break;

                        case 'ArrowUp':
                            event.preventDefault();

                            if (index <= 0) {
                                this.close(true);
                            } else {
                                links[index - 1]?.focus();
                            }

                            break;

                        case 'ArrowRight':
                        case 'ArrowLeft': {
                            event.preventDefault();

                            const step = (event.key === 'ArrowRight') !== rtl ? 1 : -1;
                            const nextKey = keys[(keys.indexOf(key) + step + keys.length) % keys.length];

                            this.openAndFocus(nextKey);
                            break;
                        }

                        case 'Home':
                            event.preventDefault();
                            links[0]?.focus();
                            break;

                        case 'End':
                            event.preventDefault();
                            links[links.length - 1]?.focus();
                            break;
                    }
                },

                onFocusOut(event) {
                    // Tabbing out of the capsule + panel closes the menu.
                    if (this.open && event.relatedTarget && ! this.$refs.root.contains(event.relatedTarget)) {
                        this.close(false);
                    }
                },

                /* ---------- Mobile drawer ---------- */

                openDrawer() {
                    this.drawer = true;
                    document.documentElement.classList.add('cd-lock');

                    this.$nextTick(() => this.$refs.closeBtn?.focus());
                },

                closeDrawer(returnFocus) {
                    if (! this.drawer) {
                        return;
                    }

                    this.drawer = false;
                    document.documentElement.classList.remove('cd-lock');

                    if (returnFocus) {
                        this.$nextTick(() => this.$refs.menuBtn?.focus());
                    }
                },

                onDrawerKey(event) {
                    if (event.key === 'Escape') {
                        event.stopPropagation();
                        this.closeDrawer(true);

                        return;
                    }

                    if (event.key !== 'Tab') {
                        return;
                    }

                    // Keep focus inside the drawer while it is open.
                    const items = [...this.$refs.drawer.querySelectorAll(cdFocusable)].filter((el) => el.offsetParent !== null);
                    const first = items[0];
                    const last = items[items.length - 1];

                    if (event.shiftKey && document.activeElement === first) {
                        event.preventDefault();
                        last.focus();
                    } else if (! event.shiftKey && document.activeElement === last) {
                        event.preventDefault();
                        first.focus();
                    }
                },

                toggleTheme() {
                    this.isDark = cdTheme.toggle(this.$emitter);
                },

                signOut() {
                    document.getElementById('cdLogout')?.submit();
                },
            },
        });
    </script>
@endPushOnce
