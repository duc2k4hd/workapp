@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'error' => null,
    'rows' => 3,
])

@php
    $fieldId = $id ?? $name ?? uniqid('textarea_');
    $errorMsg = $error ?? ($name ? $errors->first($name) : null);
@endphp

<div class="space-y-1">
    @if ($label)
        <label for="{{ $fieldId }}" class="block text-[13px] font-medium text-[#0F172A]">
            {{ $label }}
        </label>
    @endif

    <textarea id="{{ $fieldId }}"
              rows="{{ $rows }}"
              @if ($name) name="{{ $name }}" @endif
              {{ $attributes->merge([
                  'class' => 'block w-full rounded-[6px] border px-3 py-2 text-[13.5px] text-[#0F172A] bg-white placeholder:text-[#94A3B8] focus:outline-none focus:ring-2 focus:ring-[#3B82F6]/30 focus:border-[#2563EB] '
                      . ($errorMsg ? 'border-[#DC2626]' : 'border-[#E2E8F0]'),
              ]) }}>{{ $slot }}</textarea>

    @if ($errorMsg)
        <p class="text-[12px] text-[#DC2626]">{{ $errorMsg }}</p>
    @endif
</div>
