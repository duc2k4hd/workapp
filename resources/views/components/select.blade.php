@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'error' => null,
])

@php
    $fieldId = $id ?? $name ?? uniqid('select_');
    $errorMsg = $error ?? ($name ? $errors->first($name) : null);
@endphp

<div class="space-y-1">
    @if ($label)
        <label for="{{ $fieldId }}" class="block text-[13px] font-medium text-[#0F172A]">
            {{ $label }}
        </label>
    @endif

    <select id="{{ $fieldId }}"
            @if ($name) name="{{ $name }}" @endif
            {{ $attributes->merge([
                'class' => 'block w-full rounded-[6px] border px-3 py-2 text-[13.5px] text-[#0F172A] bg-white focus:outline-none focus:ring-2 focus:ring-[#3B82F6]/30 focus:border-[#2563EB] '
                    . ($errorMsg ? 'border-[#DC2626]' : 'border-[#E2E8F0]'),
            ]) }}>
        {{ $slot }}
    </select>

    @if ($errorMsg)
        <p class="text-[12px] text-[#DC2626]">{{ $errorMsg }}</p>
    @endif
</div>
