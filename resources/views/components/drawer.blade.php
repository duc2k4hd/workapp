@props([
    'id' => 'app-detail-drawer',
    'title' => 'Chi tiết',
])

<div id="{{ $id }}"
     data-overlay-backdrop
     data-drawer-backdrop
     class="fixed inset-0 z-40 hidden flex justify-end bg-slate-900/30"
     role="dialog"
     aria-modal="true">
    <aside class="flex h-full w-full max-w-[460px] flex-col border-l border-[#E2E8F0] bg-white shadow-xl">
        <div class="flex h-12 shrink-0 items-center justify-between border-b border-[#E2E8F0] px-4">
            <h2 class="truncate text-[14.5px] font-semibold text-[#0F172A]">{{ $title }}</h2>
            <x-icon-button label="Đóng ngăn chi tiết" size="sm" data-close-overlay="{{ $id }}">
                <x-icon name="x" class="h-4 w-4" />
            </x-icon-button>
        </div>
        <div class="flex-1 overflow-y-auto p-4">
            {{ $slot }}
        </div>
    </aside>
</div>
