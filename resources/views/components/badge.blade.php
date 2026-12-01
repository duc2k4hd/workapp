@props([
    'variant' => 'neutral',
])

@php
    $variants = [
        'neutral' => 'bg-[#F8FAFC] text-[#64748B] border-[#E2E8F0]',
        'primary' => 'bg-blue-50 text-[#2563EB] border-blue-200',
        'success' => 'bg-emerald-50 text-[#16A34A] border-emerald-200',
        'warning' => 'bg-amber-50 text-[#D97706] border-amber-200',
        'danger' => 'bg-red-50 text-[#DC2626] border-red-200',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-[4px] border px-2 py-0.5 text-[11.5px] font-medium leading-tight ' . ($variants[$variant] ?? $variants['neutral'])]) }}>
    {{ $slot }}
</span>
