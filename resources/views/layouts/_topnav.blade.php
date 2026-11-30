@inject('devLogin', 'App\Support\DevLogin')
@php
    $menu = app(\App\Support\MainMenu::class);
    $sections = $menu->sections();
    $role = auth()->user()?->role;
    $nameParts = preg_split('/\s+/', trim((string) auth()->user()?->name)) ?: [];
    $initials = strtoupper(\Illuminate\Support\Str::substr($nameParts[0] ?? 'U', 0, 1).(\Illuminate\Support\Str::substr($nameParts[count($nameParts) - 1] ?? '', 0, 1)));
@endphp

<header class="menubar" data-menubar>
    <div class="menubar-inner">
        <a class="menubar-brand" href="{{ route('home') }}">
            <img class="menubar-brand-icon" src="{{ asset('images/pwa/easm.svg') }}" alt="EASM" width="28" height="28">
            <span>EASM</span>
        </a>

        <button type="button" class="icon-button menubar-toggle" data-nav-toggle aria-controls="menubar-nav" aria-expanded="false">Menu</button>

        <nav id="menubar-nav" class="menubar-nav" aria-label="Main" data-menubar-nav>
            <ul class="menubar-list" role="menubar">
                @foreach ($sections as $section)
                    @if (($section['type'] ?? '') === 'link')
                        <li role="none">
                            <a class="menubar-link" role="menuitem" href="{{ route($section['route']) }}"@if (request()->routeIs(...($section['active'] ?? [$section['route']]))) aria-current="page"@endif>{{ $section['label'] }}</a>
                        </li>
                    @else
                        <li class="menubar-item" role="none" data-mega-item>
                            <button type="button" class="menubar-link menubar-trigger" role="menuitem" aria-haspopup="true" aria-expanded="false" data-mega-trigger id="mega-trigger-{{ $section['key'] }}">
                                {{ $section['label'] }}
                            </button>
                            <div class="mega" role="menu" aria-labelledby="mega-trigger-{{ $section['key'] }}" hidden data-mega-panel>
                                <div class="mega-grid">
                                    @foreach ($section['columns'] ?? [] as $column)
                                        <div class="mega-col">
                                            <p class="mega-col-title">{{ $column['title'] }}</p>
                                            <ul>
                                                @foreach ($column['items'] as $item)
                                                    <li role="none">
                                                        <a class="mega-link" role="menuitem" href="{{ route($item['route'], $item['params'] ?? []) }}"
                                                           @if (request()->routeIs(...$item['active'])) aria-current="page" @endif
                                                           data-mega-option
                                                           @if (($item['shortcut'] ?? null) !== null) data-shortcut="{{ $item['shortcut'] }}" @endif>
                                                            <span class="mega-link-label">{{ $item['label'] }}</span>
                                                            @if ($item['hint'] !== '')
                                                                <span class="mega-link-hint">{{ $item['hint'] }}</span>
                                                            @endif
                                                            @if (($item['shortcut'] ?? null) !== null)
                                                                <kbd class="mega-shortcut">{{ $item['shortcut'] }}</kbd>
                                                            @endif
                                                        </a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endforeach
                                </div>
                                <p class="mega-footer">Menus show only what your role can open · Arrow keys move · Enter opens · Esc closes.</p>
                            </div>
                        </li>
                    @endif
                @endforeach
            </ul>
        </nav>

        <form class="menubar-search" method="get" action="{{ route('search') }}" role="search">
            <label class="visually-hidden" for="topbar-q">Search animals and people</label>
            <input id="topbar-q" name="q" type="search" value="{{ request()->routeIs('search') ? request('q') : '' }}"
                   placeholder="a: iggy · p: smith · cites: A" autocomplete="off" data-search-input>
            <button type="button" class="icon-button palette-hint" data-palette-open aria-haspopup="dialog" aria-controls="command-palette" title="Open quick search">
                <kbd>Ctrl</kbd><kbd>K</kbd>
            </button>
        </form>

        <div class="menubar-actions">
            <button type="button" class="icon-button" data-theme-toggle aria-pressed="false">Dark mode</button>
            @auth
                <details class="menubar-user" data-user-menu>
                    <summary class="menubar-user-summary">
                        <span class="menubar-avatar" aria-hidden="true">{{ $initials }}</span>
                        <span class="menubar-user-name">{{ auth()->user()->name }}</span>
                    </summary>
                    <div class="menubar-user-panel">
                        <p class="hint">{{ auth()->user()->role->label() }}</p>
                        @if ($devLogin->enabled())
                            <div class="menubar-qa" data-dev-login data-qa-switcher>
                                <p class="mega-col-title">Developer QA</p>
                                @foreach (\App\Enums\UserRole::cases() as $devRole)
                                    <form method="post" action="{{ route('qa.login') }}">
                                        @csrf
                                        <input type="hidden" name="role" value="{{ $devRole->value }}">
                                        <input type="hidden" name="return_to" value="{{ request()->getRequestUri() }}">
                                        <button type="submit" class="mega-link"@if ($role === $devRole) aria-current="page"@endif>{{ $devRole->label() }}</button>
                                    </form>
                                @endforeach
                            </div>
                        @endif
                        <form method="post" action="{{ route('logout') }}" data-logout>
                            @csrf
                            <button type="submit" class="linkish">Sign out</button>
                        </form>
                    </div>
                </details>
            @endauth
        </div>
    </div>
    <div class="sidebar-backdrop" data-nav-close></div>
</header>

@auth
    @php
        $quickLinkItems = app(\App\Support\QuickLinks::class)->forUser(auth()->user());
    @endphp
    <div class="quick-links" data-quick-links>
        @foreach ($quickLinkItems as $link)
            <a class="quick-link" href="{{ $link['url'] }}">{{ $link['label'] }}</a>
        @endforeach
        <a class="quick-link quick-link-edit" href="{{ route('quick-links.edit') }}">Edit quick links</a>
    </div>
@endauth
