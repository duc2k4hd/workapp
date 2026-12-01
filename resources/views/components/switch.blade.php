@props([
    'label' => null,
    'description' => null,
    'name' => null,
    'id' => null,
    'checked' => false,
])

@php
    $fieldId = $id ?? $name ?? uniqid('sw_');
@endphp

<label for="{{ $fieldId }}" class="flex cursor-pointer items-start justify-between gap-4 py-2 select-none">
    <span class="space-y-0.5">
        @if ($label)
            <span class="block text-[13.5px] font-medium text-[#0F172A]">{{ $label }}</span>
        @endif
        @if ($description)
            <span class="block text-[12.5px] text-[#64748B]">{{ $description }}</span>
        @endif
    </span>

    <span class="relative inline-flex shrink-0 items-center">
        <input id="{{ $fieldId }}"
               type="checkbox"
               value="1"
               @if ($name) name="{{ $name }}" @endif
               @checked($checked)
               {{ $attributes->merge(['class' => 'peer sr-only']) }}>
        <span class="h-5 w-9 rounded-full bg-[#CBD5E1] transition-colors peer-checked:bg-[#2563EB] peer-focus-visible:ring-2 peer-focus-visible:ring-[#3B82F6]"></span>
        <span class="pointer-events-none absolute left-0.5 h-4 w-4 rounded-full bg-white shadow-xs transition-transform peer-checked:translate-x-4"></span>
    </span>
</label>
