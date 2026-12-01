@php
    $user = auth()->user();
    $setting = $user?->setting;
    $sidebarCollapsed = (bool) ($setting?->sidebar_collapsed ?? false);
    $densityMode = $setting?->density_mode ?? 'comfortable';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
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

    <div class="flex min-h-screen w-full">
        {{-- Desktop Sidebar --}}
        <aside id="app-desktop-sidebar"
               class="app-sidebar hidden shrink-0 flex-col border-r border-[#E2E8F0] bg-[#F8FAFC] md:flex {{ $sidebarCollapsed ? 'is-collapsed' : '' }}">
            <div class="flex h-12 items-center justify-between border-b border-[#E2E8F0] px-3">
                <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-2">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-[5px] bg-[#2563EB] text-white">
                        <x-icon name="check-square" class="h-4 w-4" />
                    </span>
                    <span class="sidebar-label truncate text-[14px] font-semibold text-[#0F172A]">{{ config('workapp.brand_name') }}</span>
                </a>
                <x-icon-button id="app-sidebar-toggle"
                               label="Thu gọn hoặc mở rộng thanh bên"
                               size="sm"
                               aria-expanded="{{ $sidebarCollapsed ? 'false' : 'true' }}"
                               data-endpoint="{{ route('settings.sidebar.toggle') }}">
                    <x-icon name="panel-left" class="h-4 w-4" />
                </x-icon-button>
            </div>

            <nav class="flex-1 space-y-1 p-2" aria-label="Điều hướng chính">
                <p class="sidebar-section-title px-2.5 pt-2 pb-1 text-[11px] font-semibold tracking-wider text-[#64748B] uppercase">
                    Không gian làm việc
                </p>

                <a href="{{ route('dashboard') }}"
                   class="sidebar-nav-item flex h-9 items-center gap-2.5 rounded-[6px] px-2.5 text-[13.5px] font-medium transition-colors {{ request()->routeIs('dashboard') ? 'bg-blue-50 text-[#2563EB]' : 'text-[#0F172A] hover:bg-white' }}">
                    <x-icon name="layout-dashboard" class="h-4 w-4 shrink-0" />
                    <span class="sidebar-label truncate">Tổng Quan</span>
                </a>

                <p class="sidebar-section-title px-2.5 pt-4 pb-1 text-[11px] font-semibold tracking-wider text-[#64748B] uppercase">
                    Hệ thống
                </p>

                <a href="{{ route('settings.index') }}"
                   class="sidebar-nav-item flex h-9 items-center gap-2.5 rounded-[6px] px-2.5 text-[13.5px] font-medium transition-colors {{ request()->routeIs('settings.*') && request()->query('tab') !== 'security' ? 'bg-blue-50 text-[#2563EB]' : 'text-[#0F172A] hover:bg-white' }}">
                    <x-icon name="settings" class="h-4 w-4 shrink-0" />
                    <span class="sidebar-label truncate">Cài Đặt</span>
                </a>

                <a href="{{ route('settings.index', ['tab' => 'security']) }}"
                   class="sidebar-nav-item flex h-9 items-center gap-2.5 rounded-[6px] px-2.5 text-[13.5px] font-medium transition-colors {{ request()->routeIs('settings.*') && request()->query('tab') === 'security' ? 'bg-blue-50 text-[#2563EB]' : 'text-[#0F172A] hover:bg-white' }}">
                    <x-icon name="shield" class="h-4 w-4 shrink-0" />
                    <span class="sidebar-label truncate">Bảo Mật & Phiên</span>
                </a>
            </nav>

            @if ($user)
                <div class="border-t border-[#E2E8F0] p-2">
                    <div class="flex items-center justify-between gap-2 rounded-[6px] px-2 py-1.5">
                        <a href="{{ route('settings.index', ['tab' => 'account']) }}" class="flex min-w-0 items-center gap-2">
                            @if ($user->avatarUrl())
                                <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" class="h-7 w-7 shrink-0 rounded-full object-cover border border-[#E2E8F0]">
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
        <div class="flex min-w-0 flex-1 flex-col">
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
                    <span class="hidden text-[12.5px] text-[#64748B] sm:inline">
                        {{ \App\Support\DateTimeHelper::nowInApp()->format(config('workapp.formats.date', 'd/m/Y')) }}
                    </span>

                    @if ($user)
                        <div class="relative">
                            <button type="button"
                                    data-dropdown-toggle="topbar-user-menu"
                                    aria-expanded="false"
                                    aria-label="Menu tài khoản"
                                    class="flex h-9 items-center gap-2 rounded-[6px] border border-[#E2E8F0] bg-white px-2 text-[13px] hover:bg-[#F8FAFC] cursor-pointer">
                                @if ($user->avatarUrl())
                                    <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" class="h-6 w-6 rounded-full object-cover">
                                @else
                                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-[#2563EB] text-[10.5px] font-semibold text-white">
                                        {{ $user->initials() }}
                                    </span>
                                @endif
                                <span class="hidden max-w-[140px] truncate font-medium text-[#0F172A] sm:inline">{{ $user->name }}</span>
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
            <main class="flex-1 bg-white px-3 py-4 pb-20 md:px-6 md:py-5 md:pb-6">
                {{ $slot }}
            </main>
        </div>
    </div>

    {{-- Mobile Bottom Navigation (Phase 1 active actions + Thêm Nữa sheet) --}}
    <nav class="fixed inset-x-0 bottom-0 z-30 flex items-center justify-around border-t border-[#E2E8F0] bg-white pb-safe md:hidden"
         aria-label="Điều hướng di động">
        <a href="{{ route('dashboard') }}"
           class="flex min-h-[52px] min-w-[64px] flex-col items-center justify-center gap-0.5 px-2 text-[11px] font-medium {{ request()->routeIs('dashboard') ? 'text-[#2563EB]' : 'text-[#64748B]' }}">
            <x-icon name="layout-dashboard" class="h-5 w-5" />
            <span>Tổng Quan</span>
        </a>

        <a href="{{ route('settings.index', ['tab' => 'work']) }}"
           class="flex min-h-[52px] min-w-[64px] flex-col items-center justify-center gap-0.5 px-2 text-[11px] font-medium {{ request()->routeIs('settings.*') && request()->query('tab') === 'work' ? 'text-[#2563EB]' : 'text-[#64748B]' }}">
            <x-icon name="sliders" class="h-5 w-5" />
            <span>Công Việc</span>
        </a>

        <a href="{{ route('settings.index', ['tab' => 'account']) }}"
           class="flex min-h-[52px] min-w-[64px] flex-col items-center justify-center gap-0.5 px-2 text-[11px] font-medium {{ request()->routeIs('settings.*') && request()->query('tab') === 'account' ? 'text-[#2563EB]' : 'text-[#64748B]' }}">
            <x-icon name="user" class="h-5 w-5" />
            <span>Hồ Sơ</span>
        </a>

        <button type="button"
                data-open-overlay="mobile-more-sheet"
                class="flex min-h-[52px] min-w-[64px] flex-col items-center justify-center gap-0.5 px-2 text-[11px] font-medium text-[#64748B] cursor-pointer">
            <x-icon name="more-horizontal" class="h-5 w-5" />
            <span>Thêm Nữa</span>
        </button>
    </nav>

    <x-bottom-sheet id="mobile-more-sheet" title="Menu Hệ Thống">
        <div class="space-y-1">
            <a href="{{ route('settings.index', ['tab' => 'security']) }}" class="flex min-h-[44px] items-center gap-3 rounded-[6px] px-3 text-[14px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                <x-icon name="shield" class="h-5 w-5 text-[#64748B]" />
                <span>Đổi mật khẩu & Phiên đăng nhập</span>
            </a>
            <a href="{{ route('settings.index', ['tab' => 'notifications']) }}" class="flex min-h-[44px] items-center gap-3 rounded-[6px] px-3 text-[14px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                <x-icon name="bell" class="h-5 w-5 text-[#64748B]" />
                <span>Cài đặt thông báo</span>
            </a>
            <a href="{{ route('settings.index', ['tab' => 'appearance']) }}" class="flex min-h-[44px] items-center gap-3 rounded-[6px] px-3 text-[14px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                <x-icon name="monitor" class="h-5 w-5 text-[#64748B]" />
                <span>Giao diện & Hiển thị</span>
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

    <x-confirm-dialog />

    <div id="app-toast-container" class="pointer-events-none fixed right-3 bottom-16 z-50 flex max-w-sm flex-col gap-2 md:right-4 md:bottom-4"></div>
</body>
</html>
