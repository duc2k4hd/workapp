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
<body class="min-h-screen bg-[#F8FAFC] text-[#0F172A]">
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
