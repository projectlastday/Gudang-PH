@php
    $user = auth()->user();
    $namaAkun = $user?->username;
    $labelRole = $user?->roleLabel();
@endphp

<header class="topbar">
    <div class="topbar__inner">
        <button type="button" id="sidebar-toggle" class="topbar__menu-toggle lg:hidden" aria-label="Buka Menu" aria-controls="sidebar" aria-expanded="false">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-6 w-6" aria-hidden="true">
                <path d="M4 6h16M4 12h16M4 18h16"></path>
            </svg>
        </button>

        <div class="topbar__context">
            <div class="topbar__copy">
                <h1 class="topbar__title">{{ $judul ?? $systemName }}</h1>

                @hasSection('topbar_description')
                    <p class="topbar__description">@yield('topbar_description')</p>
                @endif
            </div>
        </div>

        <div class="topbar__actions">
            @if ($aiChatEnabled && $user?->hasPermission('ai_chat.use'))
                <button type="button" id="ai-chat-open" class="brand-btn-secondary ai-chat-trigger">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4" aria-hidden="true">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                    </svg>
                    <span class="hidden sm:inline">AI Chat</span>
                </button>
            @endif

            @hasSection('topbar_actions')
                @yield('topbar_actions')
            @endif

            @if ($user)
                <div class="topbar-account" data-account-dropdown>
                    <button type="button" class="topbar-account__trigger" data-account-trigger aria-expanded="false">
                        <span class="topbar-account__meta">
                            <span class="topbar-account__name">{{ $namaAkun }}</span>
                            <span class="topbar-account__role">{{ $labelRole }}</span>
                        </span>
                        <svg class="topbar-account__chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                        </svg>
                    </button>

                    <div class="topbar-account__menu hidden" data-account-menu>
                        <a href="{{ route('akun.pengaturan') }}" class="topbar-account__item">Pengaturan Akun</a>
                        @if ($user->hasPermission('system_settings.manage'))
                            <a href="{{ route('admin.website-settings') }}" class="topbar-account__item">Pengaturan Sistem</a>
                        @endif
                        <a href="{{ route('logout') }}" class="topbar-account__item topbar-account__item--danger">Logout</a>
                    </div>
                </div>
            @endif
        </div>
    </div>
</header>
