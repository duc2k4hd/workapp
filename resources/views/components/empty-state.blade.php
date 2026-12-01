@props([
    'icon' => 'inbox',
    'title' => 'Chưa có dữ liệu',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-[6px] border border-dashed border-[#E2E8F0] bg-[#F8FAFC] px-4 py-8 text-center']) }}>
    <div class="mb-2 flex h-10 w-10 items-center justify-center rounded-[6px] border border-[#E2E8F0] bg-white text-[#64748B]">
        <x-icon :name="$icon" class="h-5 w-5" />
    </div>
    <p class="text-[14px] font-medium text-[#0F172A]">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 max-w-sm text-[13px] text-[#64748B]">{{ $description }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-4">{{ $slot }}</div>
    @endif
</div>
