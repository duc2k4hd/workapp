@php
    $user = auth()->user();
    $setting = $user?->setting;
    $sidebarCollapsed = (bool) ($setting?->sidebar_collapsed ?? false);
    $densityMode = $setting?->density_mode ?? 'comfortable';
    $currentScope = request()->query('scope', 'all');
    $branding = \App\Support\BrandingConfig::all();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="{{ $branding['theme_color'] }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="{{ $branding['brand_name'] }}">
    <link rel="manifest" href="{{ route('pwa.manifest') }}">
    <link rel="icon" type="image/x-icon" href="/favicon.ico?v={{ $branding['favicon_version'] }}">
    <link rel="icon" type="image/png" sizes="32x32" href="/storage/pwa/favicon-32x32.png?v={{ $branding['favicon_version'] }}">
    <link rel="icon" type="image/png" href="/storage/branding/favicon.png?v={{ $branding['favicon_version'] }}">
    <link rel="apple-touch-icon" sizes="180x180" href="/storage/pwa/apple-touch-icon-180x180.png?v={{ $branding['favicon_version'] }}">
    <title>{{ \App\Support\PageTitle::make($pageTitle ?? null) }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'], 'assets/build')
</head>
<body class="min-h-screen bg-white text-[#0F172A] density-{{ $densityMode }}">
    @if (session('status'))
        <div data-flash-toast="{{ session('status') }}" data-flash-type="success" class="hidden"></div>
    @endif
    @if (session('error'))
        <div data-flash-toast="{{ session('error') }}" data-flash-type="error" class="hidden"></div>
    @endif

    <div class="flex min-h-screen w-full md:h-screen md:overflow-hidden">
        {{-- Desktop Sidebar --}}
        <aside id="app-desktop-sidebar"
               class="app-sidebar hidden shrink-0 flex-col border-r border-[#E2E8F0] bg-[#F8FAFC] md:flex md:h-screen {{ $sidebarCollapsed ? 'is-collapsed' : '' }}">
            <div class="sidebar-header flex h-12 shrink-0 items-center justify-between border-b border-[#E2E8F0] px-3">
                <a href="{{ route('dashboard') }}" class="sidebar-brand-link flex min-w-0 items-center gap-2">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-[5px] bg-[#2563EB] text-white">
                        <x-icon name="check-square" class="h-4 w-4" />
                    </span>
                    <span class="sidebar-label truncate text-[14px] font-semibold text-[#0F172A]">{{ $branding['brand_name'] }}</span>
                </a>
                <x-icon-button id="app-sidebar-toggle"
                               label="Thu gọn hoặc mở rộng thanh bên"
                               size="sm"
                               aria-expanded="{{ $sidebarCollapsed ? 'false' : 'true' }}"
                               data-endpoint="{{ route('settings.sidebar.toggle') }}">
                    <x-icon name="panel-left" class="h-4 w-4" />
                </x-icon-button>
            </div>

            <nav class="no-scrollbar flex-1 space-y-0.5 overflow-y-auto p-2" aria-label="Điều hướng chính">
                <p class="sidebar-section-title px-2.5 pt-2 pb-1 text-[11px] font-semibold tracking-wider text-[#64748B] uppercase">
                    Công việc
                </p>

                <a href="{{ route('dashboard') }}"
                   class="sidebar-nav-item flex h-9 items-center gap-2.5 rounded-[6px] px-2.5 text-[13.5px] font-medium transition-colors {{ request()->routeIs('dashboard') ? 'bg-blue-50 text-[#2563EB]' : 'text-[#0F172A] hover:bg-white' }}">
                    <x-icon name="layout-dashboard" class="h-4 w-4 shrink-0" />
                    <span class="sidebar-label truncate">Tổng Quan</span>
                </a>

                <a href="{{ route('daily-plan.index') }}"
                   class="sidebar-nav-item flex h-9 items-center gap-2.5 rounded-[6px] px-2.5 text-[13.5px] font-medium transition-colors {{ request()->routeIs('daily-plan.index') ? 'bg-blue-50 text-[#2563EB]' : 'text-[#0F172A] hover:bg-white' }}">
                    <x-icon name="calendar" class="h-4 w-4 shrink-0" />
                    <span class="sidebar-label truncate">Kế Hoạch Ngày</span>
                </a>

                <a href="{{ route('weekly-plan.index') }}"
                   class="sidebar-nav-item flex h-9 items-center gap-2.5 rounded-[6px] px-2.5 text-[13.5px] font-medium transition-colors {{ request()->routeIs('weekly-plan.*') ? 'bg-blue-50 text-[#2563EB]' : 'text-[#0F172A] hover:bg-white' }}">
                    <x-icon name="calendar-days" class="h-4 w-4 shrink-0" />
                    <span class="sidebar-label truncate">Kế Hoạch Tuần</span>
                </a>

                <a href="{{ route('monthly-plan.index') }}"
                   class="sidebar-nav-item flex h-9 items-center gap-2.5 rounded-[6px] px-2.5 text-[13.5px] font-medium transition-colors {{ request()->routeIs('monthly-plan.*') ? 'bg-blue-50 text-[#2563EB]' : 'text-[#0F172A] hover:bg-white' }}">
                    <x-icon name="calendar" class="h-4 w-4 shrink-0" />
                    <span class="sidebar-label truncate">Kế Hoạch Tháng</span>
                </a>

                <a href="{{ route('tasks.index', ['scope' => 'today']) }}"
                   class="sidebar-nav-item flex h-9 items-center gap-2.5 rounded-[6px] px-2.5 text-[13.5px] font-medium transition-colors {{ request()->routeIs('tasks.*') && $currentScope === 'today' ? 'bg-blue-50 text-[#2563EB]' : 'text-[#0F172A] hover:bg-white' }}">
                    <x-icon name="sun" class="h-4 w-4 shrink-0" />
                    <span class="sidebar-label truncate">Hôm Nay</span>
                </a>

                <a href="{{ route('tasks.index', ['scope' => 'inbox']) }}"
                   class="sidebar-nav-item flex h-9 items-center gap-2.5 rounded-[6px] px-2.5 text-[13.5px] font-medium transition-colors {{ request()->routeIs('tasks.*') && $currentScope === 'inbox' ? 'bg-blue-50 text-[#2563EB]' : 'text-[#0F172A] hover:bg-white' }}">
                    <x-icon name="inbox" class="h-4 w-4 shrink-0" />
                    <span class="sidebar-label truncate">Inbox</span>
                </a>

                <a href="{{ route('tasks.index') }}"
                   class="sidebar-nav-item flex h-9 items-center gap-2.5 rounded-[6px] px-2.5 text-[13.5px] font-medium transition-colors {{ request()->routeIs('tasks.*') && $currentScope === 'all' ? 'bg-blue-50 text-[#2563EB]' : 'text-[#0F172A] hover:bg-white' }}">
                    <x-icon name="check-square" class="h-4 w-4 shrink-0" />
                    <span class="sidebar-label truncate">Tất Cả Công Việc</span>
                </a>

                <a href="{{ route('tasks.index', ['scope' => 'overdue']) }}"
                   class="sidebar-nav-item flex h-9 items-center gap-2.5 rounded-[6px] px-2.5 text-[13.5px] font-medium transition-colors {{ request()->routeIs('tasks.*') && $currentScope === 'overdue' ? 'bg-blue-50 text-[#2563EB]' : 'text-[#0F172A] hover:bg-white' }}">
                    <x-icon name="alert-circle" class="h-4 w-4 shrink-0" />
                    <span class="sidebar-label truncate">Quá Hạn</span>
                </a>

                <a href="{{ route('recurring-tasks.index') }}"
                   class="sidebar-nav-item flex h-9 items-center gap-2.5 rounded-[6px] px-2.5 text-[13.5px] font-medium transition-colors {{ request()->routeIs('recurring-tasks.*') ? 'bg-blue-50 text-[#2563EB]' : 'text-[#0F172A] hover:bg-white' }}">
                    <x-icon name="rotate-ccw" class="h-4 w-4 shrink-0" />
                    <span class="sidebar-label truncate">Công Việc Định Kỳ</span>
                </a>

                <a href="{{ route('calendar.index') }}"
                   class="sidebar-nav-item flex h-9 items-center gap-2.5 rounded-[6px] px-2.5 text-[13.5px] font-medium transition-colors {{ request()->routeIs('calendar.*') ? 'bg-blue-50 text-[#2563EB]' : 'text-[#0F172A] hover:bg-white' }}">
                    <x-icon name="calendar-days" class="h-4 w-4 shrink-0" />
                    <span class="sidebar-label truncate">Lịch Công Việc</span>
                </a>

                <a href="{{ route('focus.index') }}"
                   class="sidebar-nav-item flex h-9 items-center gap-2.5 rounded-[6px] px-2.5 text-[13.5px] font-medium transition-colors {{ request()->routeIs('focus.*') ? 'bg-blue-50 text-[#2563EB]' : 'text-[#0F172A] hover:bg-white' }}">
                    <x-icon name="clock" class="h-4 w-4 shrink-0" />
                    <span class="sidebar-label truncate">Focus & Tính Giờ</span>
                </a>

                <p class="sidebar-section-title px-2.5 pt-4 pb-1 text-[11px] font-semibold tracking-wider text-[#64748B] uppercase">
                    Tổ chức
                </p>

                <a href="{{ route('projects.index') }}"
                   class="sidebar-nav-item flex h-9 items-center gap-2.5 rounded-[6px] px-2.5 text-[13.5px] font-medium transition-colors {{ request()->routeIs('projects.*') ? 'bg-blue-50 text-[#2563EB]' : 'text-[#0F172A] hover:bg-white' }}">
                    <x-icon name="folder" class="h-4 w-4 shrink-0" />
                    <span class="sidebar-label truncate">Dự Án</span>
                </a>

                <a href="{{ route('goals.index') }}"
                   class="sidebar-nav-item flex h-9 items-center gap-2.5 rounded-[6px] px-2.5 text-[13.5px] font-medium transition-colors {{ request()->routeIs('goals.*') ? 'bg-blue-50 text-[#2563EB]' : 'text-[#0F172A] hover:bg-white' }}">
                    <x-icon name="flag" class="h-4 w-4 shrink-0" />
                    <span class="sidebar-label truncate">Mục Tiêu</span>
                </a>

                <a href="{{ route('notes.index') }}"
                   class="sidebar-nav-item flex h-9 items-center gap-2.5 rounded-[6px] px-2.5 text-[13.5px] font-medium transition-colors {{ request()->routeIs('notes.*') ? 'bg-blue-50 text-[#2563EB]' : 'text-[#0F172A] hover:bg-white' }}">
                    <x-icon name="file-text" class="h-4 w-4 shrink-0" />
                    <span class="sidebar-label truncate">Ghi Chú</span>
                </a>

                <a href="{{ route('search.index') }}"
                   class="sidebar-nav-item flex h-9 items-center gap-2.5 rounded-[6px] px-2.5 text-[13.5px] font-medium transition-colors {{ request()->routeIs('search.*') ? 'bg-blue-50 text-[#2563EB]' : 'text-[#0F172A] hover:bg-white' }}">
                    <x-icon name="search" class="h-4 w-4 shrink-0" />
                    <span class="sidebar-label truncate">Tìm Kiếm</span>
                </a>

                <a href="{{ route('daily-plan.history') }}"
                   class="sidebar-nav-item flex h-9 items-center gap-2.5 rounded-[6px] px-2.5 text-[13.5px] font-medium transition-colors {{ request()->routeIs('daily-plan.history') ? 'bg-blue-50 text-[#2563EB]' : 'text-[#0F172A] hover:bg-white' }}">
                    <x-icon name="calendar-days" class="h-4 w-4 shrink-0" />
                    <span class="sidebar-label truncate">Lịch Sử Kế Hoạch</span>
                </a>

                <a href="{{ route('reports.index') }}"
                   class="sidebar-nav-item flex h-9 items-center gap-2.5 rounded-[6px] px-2.5 text-[13.5px] font-medium transition-colors {{ request()->routeIs('reports.*') ? 'bg-blue-50 text-[#2563EB]' : 'text-[#0F172A] hover:bg-white' }}">
                    <x-icon name="bar-chart-2" class="h-4 w-4 shrink-0" />
                    <span class="sidebar-label truncate">Báo Cáo Hiệu Suất</span>
                </a>

                <a href="{{ route('trash.index') }}"
                   class="sidebar-nav-item flex h-9 items-center gap-2.5 rounded-[6px] px-2.5 text-[13.5px] font-medium transition-colors {{ request()->routeIs('trash.*') ? 'bg-blue-50 text-[#2563EB]' : 'text-[#0F172A] hover:bg-white' }}">
                    <x-icon name="trash-2" class="h-4 w-4 shrink-0" />
                    <span class="sidebar-label truncate">Thùng Rác</span>
                </a>

                <p class="sidebar-section-title px-2.5 pt-4 pb-1 text-[11px] font-semibold tracking-wider text-[#64748B] uppercase">
                    Hệ thống
                </p>

                <a href="{{ route('notifications.index') }}"
                   class="sidebar-nav-item flex h-9 items-center justify-between rounded-[6px] px-2.5 text-[13.5px] font-medium transition-colors {{ request()->routeIs('notifications.*') ? 'bg-blue-50 text-[#2563EB]' : 'text-[#0F172A] hover:bg-white' }}">
                    <span class="flex min-w-0 items-center gap-2.5">
                        <x-icon name="bell" class="h-4 w-4 shrink-0" />
                        <span class="sidebar-label truncate">Thông Báo</span>
                    </span>
                    @if (($unreadNotificationCount ?? 0) > 0)
                        <span class="sidebar-label rounded-full bg-[#2563EB] px-1.5 py-0.5 text-[10.5px] font-semibold leading-none text-white">
                            {{ $unreadNotificationCount }}
                        </span>
                    @endif
                </a>

                <a href="{{ route('backups.index') }}"
                   class="sidebar-nav-item flex h-9 items-center gap-2.5 rounded-[6px] px-2.5 text-[13.5px] font-medium transition-colors {{ request()->routeIs('backups.*') ? 'bg-blue-50 text-[#2563EB]' : 'text-[#0F172A] hover:bg-white' }}">
                    <x-icon name="database" class="h-4 w-4 shrink-0" />
                    <span class="sidebar-label truncate">Sao Lưu & Khôi Phục</span>
                </a>

                @if ($user?->isSuperAdmin())
                    <a href="{{ route('admin.users.index') }}"
                       class="sidebar-nav-item flex h-9 items-center gap-2.5 rounded-[6px] px-2.5 text-[13.5px] font-medium transition-colors {{ request()->routeIs('admin.users.*') ? 'bg-blue-50 text-[#2563EB]' : 'text-[#0F172A] hover:bg-white' }}">
                        <x-icon name="shield" class="h-4 w-4 shrink-0" />
                        <span class="sidebar-label truncate">Quản Lý Tài Khoản</span>
                    </a>
                @endif

                <a href="{{ route('settings.index') }}"
                   class="sidebar-nav-item flex h-9 items-center gap-2.5 rounded-[6px] px-2.5 text-[13.5px] font-medium transition-colors {{ request()->routeIs('settings.*') ? 'bg-blue-50 text-[#2563EB]' : 'text-[#0F172A] hover:bg-white' }}">
                    <x-icon name="settings" class="h-4 w-4 shrink-0" />
                    <span class="sidebar-label truncate">Cài Đặt</span>
                </a>
            </nav>

            @if ($user)
                <div class="border-t border-[#E2E8F0] p-2">
                    <div class="flex items-center justify-between gap-2 rounded-[6px] px-2 py-1.5">
                        <a href="{{ route('settings.index', ['tab' => 'account']) }}" class="flex min-w-0 items-center gap-2">
                            @if ($user->avatarUrl())
                                <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" class="h-7 w-7 shrink-0 rounded-full border border-[#E2E8F0] object-cover">
                            @else
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#2563EB] text-[11px] font-semibold text-white">
                                    {{ $user->initials() }}
                                </span>
                            @endif
                            <div class="sidebar-user-meta min-w-0">
                                <p class="truncate text-[13px] font-medium text-[#0F172A]">{{ $user->name }}</p>
                                <p class="truncate text-[11.5px] text-[#64748B]">{{ $user->email }}</p>
                            </div>
                        </a>

                        <form method="POST" action="{{ route('logout') }}" class="sidebar-label shrink-0">
                            @csrf
                            <x-icon-button type="submit" label="Đăng xuất" size="sm">
                                <x-icon name="log-out" class="h-4 w-4" />
                            </x-icon-button>
                        </form>
                    </div>
                </div>
            @endif
        </aside>

        {{-- Main Shell --}}
        <div class="flex min-w-0 flex-1 flex-col md:h-screen md:overflow-hidden">
            {{-- Sticky Topbar --}}
            <header class="sticky top-0 z-30 flex h-12 shrink-0 items-center justify-between border-b border-[#E2E8F0] bg-white px-3 md:px-5">
                <div class="flex min-w-0 items-center gap-2.5">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2 md:hidden">
                        <span class="flex h-7 w-7 items-center justify-center rounded-[5px] bg-[#2563EB] text-white">
                            <x-icon name="check-square" class="h-4 w-4" />
                        </span>
                    </a>
                    <h1 class="truncate text-[16px] font-semibold text-[#0F172A] md:text-[18px]">
                        {{ $heading ?? 'Tổng Quan' }}
                    </h1>
                </div>

                <div class="flex items-center gap-2">
                    @if (!empty($activeTimeEntry))
                        <a href="{{ route('focus.index') }}"
                           title="Phiên tập trung đang mở"
                           class="inline-flex h-8 items-center gap-1.5 rounded-[6px] border border-blue-200 bg-blue-50 px-2.5 text-[12px] font-semibold text-[#2563EB] hover:bg-blue-100">
                            <span class="h-2 w-2 rounded-full {{ $activeTimeEntry->isRunning() ? 'bg-[#16A34A] animate-pulse' : 'bg-[#D97706]' }}"></span>
                            <span class="tabular-nums"
                                  data-live-timer
                                  data-elapsed="{{ $activeTimeEntry->liveElapsedSeconds() }}"
                                  data-running="{{ $activeTimeEntry->isRunning() ? '1' : '0' }}">
                                {{ gmdate('H:i:s', $activeTimeEntry->liveElapsedSeconds()) }}
                            </span>
                        </a>
                    @endif

                    <button type="button"
                            data-open-overlay="app-command-palette"
                            aria-label="Tìm nhanh (Ctrl+K)"
                            class="inline-flex h-8 items-center gap-1.5 rounded-[6px] border border-[#E2E8F0] bg-white px-2.5 text-[12.5px] text-[#64748B] hover:bg-[#F8FAFC] hover:text-[#0F172A] cursor-pointer">
                        <x-icon name="search" class="h-3.5 w-3.5" />
                        <span class="hidden sm:inline">Tìm nhanh</span>
                        <kbd class="hidden rounded border border-[#E2E8F0] bg-[#F8FAFC] px-1 text-[10px] font-medium text-[#64748B] md:inline">Ctrl+K</kbd>
                    </button>

                    <a href="{{ route('notifications.index') }}"
                       aria-label="Trung tâm thông báo"
                       class="relative inline-flex h-8 w-8 items-center justify-center rounded-[6px] border border-[#E2E8F0] bg-white text-[#64748B] hover:bg-[#F8FAFC] hover:text-[#0F172A]">
                        <x-icon name="bell" class="h-4 w-4" />
                        @if (($unreadNotificationCount ?? 0) > 0)
                            <span class="absolute -top-1 -right-1 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-[#DC2626] px-1 text-[10px] font-semibold text-white">
                                {{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}
                            </span>
                        @endif
                    </a>

                    <x-button size="sm" data-open-overlay="app-quick-create-modal">
                        <x-icon name="plus" class="h-4 w-4" />
                        <span class="hidden sm:inline">Tạo công việc</span>
                    </x-button>

                    @if ($user)
                        <div class="relative">
                            <button type="button"
                                    data-dropdown-toggle="topbar-user-menu"
                                    aria-expanded="false"
                                    aria-label="Menu tài khoản"
                                    class="flex h-8 items-center gap-2 rounded-[6px] border border-[#E2E8F0] bg-white px-2 text-[13px] hover:bg-[#F8FAFC] cursor-pointer">
                                @if ($user->avatarUrl())
                                    <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" class="h-5 w-5 rounded-full object-cover">
                                @else
                                    <span class="flex h-5 w-5 items-center justify-center rounded-full bg-[#2563EB] text-[10px] font-semibold text-white">
                                        {{ $user->initials() }}
                                    </span>
                                @endif
                                <span class="hidden max-w-[120px] truncate font-medium text-[#0F172A] sm:inline">{{ $user->name }}</span>
                            </button>

                            <div id="topbar-user-menu"
                                 data-dropdown-menu
                                 class="absolute right-0 mt-1.5 hidden w-56 rounded-[6px] border border-[#E2E8F0] bg-white p-1.5 shadow-md">
                                <div class="border-b border-[#E2E8F0] px-2.5 py-2">
                                    <p class="truncate text-[13px] font-medium text-[#0F172A]">{{ $user->name }}</p>
                                    <p class="truncate text-[12px] text-[#64748B]">{{ $user->email }}</p>
                                </div>
                                <div class="mt-1 space-y-0.5">
                                    <a href="{{ route('settings.index', ['tab' => 'account']) }}" class="flex items-center gap-2 rounded-[4px] px-2.5 py-1.5 text-[13px] text-[#0F172A] hover:bg-[#F8FAFC]">
                                        <x-icon name="user" class="h-4 w-4 text-[#64748B]" />
                                        <span>Hồ sơ cá nhân</span>
                                    </a>
                                    <a href="{{ route('settings.index', ['tab' => 'security']) }}" class="flex items-center gap-2 rounded-[4px] px-2.5 py-1.5 text-[13px] text-[#0F172A] hover:bg-[#F8FAFC]">
                                        <x-icon name="shield" class="h-4 w-4 text-[#64748B]" />
                                        <span>Đổi mật khẩu & Phiên</span>
                                    </a>
                                    <a href="{{ route('settings.index', ['tab' => 'work']) }}" class="flex items-center gap-2 rounded-[4px] px-2.5 py-1.5 text-[13px] text-[#0F172A] hover:bg-[#F8FAFC]">
                                        <x-icon name="settings" class="h-4 w-4 text-[#64748B]" />
                                        <span>Cài đặt hệ thống</span>
                                    </a>
                                </div>
                                <div class="mt-1 border-t border-[#E2E8F0] pt-1">
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="flex w-full items-center gap-2 rounded-[4px] px-2.5 py-1.5 text-left text-[13px] text-[#DC2626] hover:bg-red-50 cursor-pointer">
                                            <x-icon name="log-out" class="h-4 w-4" />
                                            <span>Đăng xuất</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </header>

            {{-- Main Content --}}
            <main class="no-scrollbar flex-1 bg-white px-3 py-4 pb-20 md:overflow-y-auto md:px-6 md:py-5 md:pb-6">
                <div id="pwa-update-banner" class="mb-3 hidden items-center justify-between gap-2 rounded-[6px] border border-blue-200 bg-blue-50 px-3 py-2 text-[12.5px] text-[#0F172A]">
                    <span>Đã có phiên bản ứng dụng mới.</span>
                    <button type="button" id="pwa-reload-btn" class="rounded-[5px] bg-[#2563EB] px-2.5 py-1 text-[12px] font-medium text-white hover:bg-[#1D4ED8] cursor-pointer">
                        Cập nhật ngay
                    </button>
                </div>

                <div id="pwa-install-banner" class="mb-3 hidden items-center justify-between gap-2 rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2 text-[12.5px] text-[#0F172A]">
                    <span id="pwa-install-message">Cài Work App lên màn hình chính để truy cập nhanh hơn.</span>
                    <div class="flex shrink-0 items-center gap-1.5">
                        <button type="button" id="pwa-install-btn" class="hidden rounded-[5px] bg-[#2563EB] px-2.5 py-1 text-[12px] font-medium text-white hover:bg-[#1D4ED8] cursor-pointer">
                            Cài đặt
                        </button>
                        <button type="button" id="pwa-install-dismiss" aria-label="Đóng gợi ý cài đặt" class="rounded px-1.5 py-1 text-[#64748B] hover:text-[#0F172A] cursor-pointer">
                            ×
                        </button>
                    </div>
                </div>

                {{ $slot }}
            </main>
        </div>
    </div>

    {{-- Mobile Bottom Navigation --}}
    <nav class="fixed inset-x-0 bottom-0 z-30 flex items-center justify-around border-t border-[#E2E8F0] bg-white pb-safe md:hidden"
         aria-label="Điều hướng di động">
        <a href="{{ route('dashboard') }}"
           class="flex min-h-[52px] min-w-[56px] flex-col items-center justify-center gap-0.5 px-1 text-[11px] font-medium {{ request()->routeIs('dashboard') ? 'text-[#2563EB]' : 'text-[#64748B]' }}">
            <x-icon name="sun" class="h-5 w-5" />
            <span>Hôm Nay</span>
        </a>

        <a href="{{ route('daily-plan.index') }}"
           class="flex min-h-[52px] min-w-[56px] flex-col items-center justify-center gap-0.5 px-1 text-[11px] font-medium {{ request()->routeIs('daily-plan.*') ? 'text-[#2563EB]' : 'text-[#64748B]' }}">
            <x-icon name="calendar" class="h-5 w-5" />
            <span>Kế Hoạch</span>
        </a>

        <button type="button"
                data-open-overlay="app-quick-create-modal"
                aria-label="Tạo công việc mới"
                class="flex min-h-[52px] min-w-[56px] flex-col items-center justify-center gap-0.5 px-1 text-[11px] font-medium text-[#2563EB] cursor-pointer">
            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-[#2563EB] text-white">
                <x-icon name="plus" class="h-4 w-4" />
            </span>
            <span>Thêm</span>
        </button>

        <a href="{{ route('calendar.index') }}"
           class="flex min-h-[52px] min-w-[56px] flex-col items-center justify-center gap-0.5 px-1 text-[11px] font-medium {{ request()->routeIs('calendar.*') ? 'text-[#2563EB]' : 'text-[#64748B]' }}">
            <x-icon name="calendar-days" class="h-5 w-5" />
            <span>Lịch</span>
        </a>

        <button type="button"
                data-open-overlay="mobile-more-sheet"
                class="flex min-h-[52px] min-w-[56px] flex-col items-center justify-center gap-0.5 px-1 text-[11px] font-medium text-[#64748B] cursor-pointer">
            <x-icon name="more-horizontal" class="h-5 w-5" />
            <span>Thêm Nữa</span>
        </button>
    </nav>

    <x-bottom-sheet id="mobile-more-sheet" title="Menu Chức Năng">
        <div class="space-y-1">
            <a href="{{ route('tasks.index') }}" class="flex min-h-[44px] items-center gap-3 rounded-[6px] px-3 text-[14px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                <x-icon name="check-square" class="h-5 w-5 text-[#64748B]" />
                <span>Tất Cả Công Việc</span>
            </a>
            <a href="{{ route('focus.index') }}" class="flex min-h-[44px] items-center gap-3 rounded-[6px] px-3 text-[14px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                <x-icon name="clock" class="h-5 w-5 text-[#64748B]" />
                <span>Focus & Tính Giờ</span>
            </a>
            <a href="{{ route('notes.index') }}" class="flex min-h-[44px] items-center gap-3 rounded-[6px] px-3 text-[14px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                <x-icon name="file-text" class="h-5 w-5 text-[#64748B]" />
                <span>Ghi Chú</span>
            </a>
            <a href="{{ route('search.index') }}" class="flex min-h-[44px] items-center gap-3 rounded-[6px] px-3 text-[14px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                <x-icon name="search" class="h-5 w-5 text-[#64748B]" />
                <span>Tìm Kiếm</span>
            </a>
            <a href="{{ route('reports.index') }}" class="flex min-h-[44px] items-center gap-3 rounded-[6px] px-3 text-[14px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                <x-icon name="bar-chart-2" class="h-5 w-5 text-[#64748B]" />
                <span>Báo Cáo Hiệu Suất</span>
            </a>
            <a href="{{ route('projects.index') }}" class="flex min-h-[44px] items-center gap-3 rounded-[6px] px-3 text-[14px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                <x-icon name="folder" class="h-5 w-5 text-[#64748B]" />
                <span>Dự Án</span>
            </a>
            <a href="{{ route('goals.index') }}" class="flex min-h-[44px] items-center gap-3 rounded-[6px] px-3 text-[14px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                <x-icon name="flag" class="h-5 w-5 text-[#64748B]" />
                <span>Mục Tiêu</span>
            </a>
            <a href="{{ route('weekly-plan.index') }}" class="flex min-h-[44px] items-center gap-3 rounded-[6px] px-3 text-[14px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                <x-icon name="calendar-days" class="h-5 w-5 text-[#64748B]" />
                <span>Kế Hoạch Tuần</span>
            </a>
            <a href="{{ route('monthly-plan.index') }}" class="flex min-h-[44px] items-center gap-3 rounded-[6px] px-3 text-[14px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                <x-icon name="calendar" class="h-5 w-5 text-[#64748B]" />
                <span>Kế Hoạch Tháng</span>
            </a>
            <a href="{{ route('recurring-tasks.index') }}" class="flex min-h-[44px] items-center gap-3 rounded-[6px] px-3 text-[14px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                <x-icon name="rotate-ccw" class="h-5 w-5 text-[#64748B]" />
                <span>Công Việc Định Kỳ</span>
            </a>
            <a href="{{ route('daily-plan.history') }}" class="flex min-h-[44px] items-center gap-3 rounded-[6px] px-3 text-[14px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                <x-icon name="calendar-days" class="h-5 w-5 text-[#64748B]" />
                <span>Lịch Sử Kế Hoạch</span>
            </a>
            <a href="{{ route('tasks.index', ['scope' => 'inbox']) }}" class="flex min-h-[44px] items-center gap-3 rounded-[6px] px-3 text-[14px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                <x-icon name="inbox" class="h-5 w-5 text-[#64748B]" />
                <span>Inbox</span>
            </a>
            <a href="{{ route('tasks.index', ['scope' => 'overdue']) }}" class="flex min-h-[44px] items-center gap-3 rounded-[6px] px-3 text-[14px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                <x-icon name="alert-circle" class="h-5 w-5 text-[#DC2626]" />
                <span>Công việc quá hạn</span>
            </a>
            <a href="{{ route('trash.index') }}" class="flex min-h-[44px] items-center gap-3 rounded-[6px] px-3 text-[14px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                <x-icon name="trash-2" class="h-5 w-5 text-[#64748B]" />
                <span>Thùng Rác</span>
            </a>
            <a href="{{ route('notifications.index') }}" class="flex min-h-[44px] items-center justify-between rounded-[6px] px-3 text-[14px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                <span class="flex items-center gap-3">
                    <x-icon name="bell" class="h-5 w-5 text-[#64748B]" />
                    <span>Thông Báo</span>
                </span>
                @if (($unreadNotificationCount ?? 0) > 0)
                    <x-badge variant="primary">{{ $unreadNotificationCount }}</x-badge>
                @endif
            </a>
            <a href="{{ route('backups.index') }}" class="flex min-h-[44px] items-center gap-3 rounded-[6px] px-3 text-[14px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                <x-icon name="database" class="h-5 w-5 text-[#64748B]" />
                <span>Sao Lưu & Khôi Phục</span>
            </a>
            @if ($user?->isSuperAdmin())
                <a href="{{ route('admin.users.index') }}" class="flex min-h-[44px] items-center gap-3 rounded-[6px] px-3 text-[14px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                    <x-icon name="shield" class="h-5 w-5 text-[#2563EB]" />
                    <span>Quản Lý Tài Khoản</span>
                </a>
            @endif
            <a href="{{ route('settings.index') }}" class="flex min-h-[44px] items-center gap-3 rounded-[6px] px-3 text-[14px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                <x-icon name="settings" class="h-5 w-5 text-[#64748B]" />
                <span>Cài Đặt Hệ Thống</span>
            </a>
            <form method="POST" action="{{ route('logout') }}" class="pt-2">
                @csrf
                <button type="submit" class="flex min-h-[44px] w-full items-center gap-3 rounded-[6px] px-3 text-left text-[14px] font-medium text-[#DC2626] hover:bg-red-50 cursor-pointer">
                    <x-icon name="log-out" class="h-5 w-5" />
                    <span>Đăng xuất</span>
                </button>
            </form>
        </div>
    </x-bottom-sheet>

    {{-- Quick Create Task Modal --}}
    <x-modal id="app-quick-create-modal" title="Tạo công việc mới" maxWidth="max-w-lg">
        <form method="POST" action="{{ route('tasks.store') }}" class="space-y-3.5">
            @csrf

            <x-input label="Tiêu đề công việc" name="title" type="text" required autofocus placeholder="Ví dụ: Hoàn thiện báo cáo tuần..." />

            <div class="grid gap-3 sm:grid-cols-2">
                <x-input label="Ngày dự kiến thực hiện"
                         name="scheduled_date"
                         type="date"
                         :value="request()->query('scope') === 'today' ? \App\Support\DateTimeHelper::todayInApp() : ''" />

                <x-select label="Mức độ ưu tiên" name="priority">
                    @foreach (\App\Enums\TaskPriority::cases() as $priority)
                        <option value="{{ $priority->value }}" @selected(($setting?->default_task_priority?->value ?? 'P3') === $priority->value)>
                            {{ $priority->value }} — {{ $priority->label() }}
                        </option>
                    @endforeach
                </x-select>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <x-select label="Dự án" name="project_id">
                    <option value="">Không thuộc dự án (Inbox / Cá nhân)</option>
                    @foreach ($shellProjects ?? [] as $proj)
                        <option value="{{ $proj->id }}">{{ $proj->name }}</option>
                    @endforeach
                </x-select>

                <x-input label="Hạn chót (Deadline)" name="deadline" type="datetime-local" />
            </div>

            <x-textarea label="Mô tả (tùy chọn)" name="description" rows="2" placeholder="Chi tiết thực hiện..." />

            <div class="flex justify-end gap-2 pt-2">
                <x-button variant="secondary" data-close-overlay="app-quick-create-modal">Hủy</x-button>
                <x-button type="submit">Tạo công việc</x-button>
            </div>
        </form>
    </x-modal>

    {{-- Command Palette Modal (Ctrl+K) --}}
    <div id="app-command-palette"
         data-overlay-backdrop
         class="fixed inset-0 z-50 hidden bg-slate-900/40 px-3 pt-16"
         role="dialog"
         aria-modal="true"
         aria-label="Tìm kiếm nhanh">
        <div class="mx-auto w-full max-w-xl overflow-hidden rounded-[8px] border border-[#E2E8F0] bg-white shadow-xl">
            <div class="flex items-center gap-2 border-b border-[#E2E8F0] px-3.5 py-2.5">
                <x-icon name="search" class="h-4 w-4 shrink-0 text-[#64748B]" />
                <input id="command-palette-input"
                       type="search"
                       placeholder="Tìm công việc, dự án, mục tiêu, ghi chú..."
                       autocomplete="off"
                       class="flex-1 text-[14px] text-[#0F172A] placeholder:text-[#94A3B8] focus:outline-none">
                <button type="button"
                        data-close-overlay="app-command-palette"
                        class="rounded border border-[#E2E8F0] px-1.5 py-0.5 text-[11px] text-[#64748B] hover:bg-[#F8FAFC] cursor-pointer">
                    ESC
                </button>
            </div>
            <div id="command-palette-results" class="max-h-80 overflow-y-auto p-2 text-[13px] text-[#64748B]">
                <p class="px-2 py-3 text-center">Nhập từ khóa để tìm nhanh trong toàn bộ dữ liệu...</p>
            </div>
            <div class="flex items-center justify-between border-t border-[#E2E8F0] bg-[#F8FAFC] px-3.5 py-2 text-[11.5px] text-[#64748B]">
                <span>Phím tắt: Ctrl+K</span>
                <a href="{{ route('search.index') }}" class="font-medium text-[#2563EB] hover:underline">Mở trang tìm kiếm đầy đủ →</a>
            </div>
        </div>
    </div>

    <x-confirm-dialog />

    <div id="app-toast-container" class="pointer-events-none fixed right-3 bottom-16 z-50 flex max-w-sm flex-col gap-2 md:right-4 md:bottom-4"></div>
</body>
</html>
