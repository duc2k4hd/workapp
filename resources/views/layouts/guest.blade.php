@php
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
<body class="min-h-screen bg-[#F8FAFC] text-[#0F172A]">
    @if (session('clear_pwa_cache'))
        <div data-clear-pwa-cache="1" class="hidden"></div>
    @endif
    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-8">
        <div class="mb-6 flex items-center gap-2.5">
            <div class="flex h-8 w-8 items-center justify-center rounded-[6px] bg-[#2563EB] text-white">
                <x-icon name="check-square" class="h-4 w-4" />
            </div>
            <span class="text-[16px] font-semibold tracking-tight text-[#0F172A]">{{ config('workapp.brand_name') }}</span>
        </div>

        <main class="w-full max-w-[380px] rounded-[8px] border border-[#E2E8F0] bg-white p-6">
            {{ $slot }}
        </main>
    </div>

    <div id="app-toast-container" class="pointer-events-none fixed right-4 bottom-4 z-50 flex max-w-sm flex-col gap-2"></div>
</body>
</html>
