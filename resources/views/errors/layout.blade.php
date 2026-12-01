<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#2563EB">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/png" sizes="32x32" href="/storage/pwa/favicon-32x32.png">
    <link rel="icon" type="image/png" href="/storage/branding/favicon.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/storage/pwa/apple-touch-icon-180x180.png">
    <title>{{ $code }} — {{ $title }} | {{ config('workapp.brand_name', 'Work App') }}</title>
    @if (file_exists(public_path('assets/build/manifest.json')))
        @vite(['resources/css/app.css'], 'assets/build')
    @endif
</head>
<body class="flex min-h-screen items-center justify-center bg-[#F8FAFC] px-4 text-[#0F172A]">
    <div class="w-full max-w-md rounded-[8px] border border-[#E2E8F0] bg-white p-6 text-center">
        <p class="text-[13px] font-semibold text-[#2563EB]">Mã lỗi {{ $code }}</p>
        <h1 class="mt-1 text-[18px] font-semibold text-[#0F172A]">{{ $title }}</h1>
        <p class="mt-2 text-[13.5px] text-[#64748B]">{{ $message }}</p>
        <div class="mt-5 flex justify-center gap-2">
            <a href="{{ url('/') }}" class="inline-flex h-9 items-center rounded-[6px] bg-[#2563EB] px-4 text-[13px] font-medium text-white hover:bg-[#1D4ED8]">
                Về trang chủ
            </a>
        </div>
    </div>
</body>
</html>
