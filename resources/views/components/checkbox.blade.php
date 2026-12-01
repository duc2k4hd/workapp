@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'checked' => false,
])

@php
    $fieldId = $id ?? $name ?? uniqid('chk_');
@endphp

<label for="{{ $fieldId }}" class="inline-flex min-h-[36px] cursor-pointer items-center gap-2 text-[13.5px] text-[#0F172A] select-none">
    <input id="{{ $fieldId }}"
           type="checkbox"
           @if ($name) name="{{ $name }}" @endif
           @checked($checked)
           {{ $attributes->merge(['class' => 'h-4 w-4 rounded-[4px] border-[#CBD5E1] text-[#2563EB] focus:ring-[#3B82F6]']) }}>
    @if ($label)
        <span>{{ $label }}</span>
    @else
        {{ $slot }}
    @endif
</label>
