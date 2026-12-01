@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
])

@php
    $variants = [
        'primary' => 'bg-[#2563EB] text-white hover:bg-[#1D4ED8] focus-visible:ring-2 focus-visible:ring-[#3B82F6] border border-transparent',
        'secondary' => 'bg-white text-[#0F172A] border border-[#E2E8F0] hover:bg-[#F8FAFC] focus-visible:ring-2 focus-visible:ring-[#3B82F6]',
        'ghost' => 'bg-transparent text-[#64748B] hover:text-[#0F172A] hover:bg-[#F8FAFC] border border-transparent',
        'danger' => 'bg-[#DC2626] text-white hover:bg-[#B91C1C] focus-visible:ring-2 focus-visible:ring-[#DC2626] border border-transparent',
    ];

    $sizes = [
        'sm' => 'h-8 px-2.5 text-[12.5px] rounded-[5px]',
        'md' => 'h-9 px-3.5 text-[13.5px] rounded-[6px]',
        'lg' => 'h-11 px-4 text-[14px] rounded-[6px]',
    ];

    $classes = 'inline-flex items-center justify-center gap-1.5 font-medium transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed focus:outline-none '
        . ($variants[$variant] ?? $variants['primary']) . ' '
        . ($sizes[$size] ?? $sizes['md']);
@endphp

<button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</button>
