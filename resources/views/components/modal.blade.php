@props([
    'id' => 'app-modal',
    'title' => '',
    'maxWidth' => 'max-w-lg',
])

<div id="{{ $id }}"
     data-overlay-backdrop
     data-modal-backdrop
     class="fixed inset-0 z-50 hidden flex items-center justify-center bg-slate-900/40 p-4"
     role="dialog"
     aria-modal="true">
    <div class="w-full {{ $maxWidth }} rounded-[8px] border border-[#E2E8F0] bg-white shadow-lg">
        <div class="flex items-center justify-between border-b border-[#E2E8F0] px-4 py-3">
            <h2 class="text-[15px] font-semibold text-[#0F172A]">{{ $title }}</h2>
            <x-icon-button label="Đóng hộp thoại" size="sm" data-close-overlay="{{ $id }}">
                <x-icon name="x" class="h-4 w-4" />
            </x-icon-button>
        </div>
        <div class="p-4">
            {{ $slot }}
        </div>
    </div>
</div>
