@props([
    'title' => 'Đã xảy ra lỗi',
    'description' => 'Không thể tải dữ liệu lúc này. Vui lòng thử lại.',
])

<div {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-[6px] border border-red-200 bg-red-50/70 p-3.5 text-[#DC2626]']) }}>
    <x-icon name="alert-circle" class="mt-0.5 h-4 w-4 shrink-0" />
    <div class="min-w-0 flex-1 space-y-1">
        <p class="text-[13.5px] font-medium text-[#0F172A]">{{ $title }}</p>
        <p class="text-[13px] text-[#64748B]">{{ $description }}</p>
        @if ($slot->isNotEmpty())
            <div class="pt-1">{{ $slot }}</div>
        @endif
    </div>
</div>
