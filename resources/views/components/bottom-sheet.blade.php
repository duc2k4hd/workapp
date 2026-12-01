@props([
    'id' => 'app-bottom-sheet',
    'title' => '',
])

<div id="{{ $id }}"
     data-overlay-backdrop
     data-sheet-backdrop
     class="fixed inset-0 z-50 hidden flex items-end bg-slate-900/40 md:hidden"
     role="dialog"
     aria-modal="true">
    <div class="w-full rounded-t-[8px] border-t border-[#E2E8F0] bg-white pb-safe shadow-xl">
        <div class="flex items-center justify-between border-b border-[#E2E8F0] px-4 py-3">
            <h2 class="text-[14.5px] font-semibold text-[#0F172A]">{{ $title }}</h2>
            <x-icon-button label="Đóng" size="touch" data-close-overlay="{{ $id }}">
                <x-icon name="x" class="h-4 w-4" />
            </x-icon-button>
        </div>
        <div class="max-h-[75vh] overflow-y-auto p-4">
            {{ $slot }}
        </div>
    </div>
</div>
