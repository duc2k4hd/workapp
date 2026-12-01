@props([
    'label' => 'Thao tác',
    'size' => 'md',
    'type' => 'button',
])

@php
    $sizes = [
        'sm' => 'h-8 w-8 rounded-[5px]',
        'md' => 'h-9 w-9 rounded-[6px]',
        'touch' => 'h-11 w-11 rounded-[6px]',
    ];
@endphp

<button type="{{ $type }}"
        aria-label="{{ $label }}"
        title="{{ $label }}"
        {{ $attributes->merge(['class' => 'inline-flex items-center justify-center text-[#64748B] hover:text-[#0F172A] hover:bg-[#F8FAFC] transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#3B82F6] ' . ($sizes[$size] ?? $sizes['md'])]) }}>
    {{ $slot }}
</button>
