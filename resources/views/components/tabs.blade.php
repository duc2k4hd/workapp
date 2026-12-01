@props([
    'items' => [],
    'active' => null,
])

<nav {{ $attributes->merge(['class' => 'flex gap-1 overflow-x-auto border-b border-[#E2E8F0]']) }} aria-label="Điều hướng tab">
    @foreach ($items as $key => $item)
        @php
            $isActive = $active === $key;
        @endphp
        <a href="{{ $item['href'] }}"
           class="inline-flex shrink-0 items-center gap-1.5 border-b-2 px-3 py-2 text-[13px] font-medium whitespace-nowrap transition-colors {{ $isActive ? 'border-[#2563EB] text-[#2563EB]' : 'border-transparent text-[#64748B] hover:text-[#0F172A]' }}">
            @if (! empty($item['icon']))
                <x-icon :name="$item['icon']" class="h-4 w-4" />
            @endif
            <span>{{ $item['label'] }}</span>
        </a>
    @endforeach
</nav>
