@props([
    'value' => 0,
    'max' => 100,
    'color' => 'bg-[#2563EB]',
])

@php
    $percent = $max > 0 ? min(100, max(0, round(($value / $max) * 100))) : 0;
@endphp

<div {{ $attributes->merge(['class' => 'h-1.5 w-full overflow-hidden rounded-full bg-[#E2E8F0]']) }}
     role="progressbar"
     aria-valuenow="{{ $percent }}"
     aria-valuemin="0"
     aria-valuemax="100">
    <div class="h-full rounded-full transition-all duration-200 {{ $color }}" style="width: {{ $percent }}%"></div>
</div>
