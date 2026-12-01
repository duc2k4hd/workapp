<div id="app-confirm-dialog"
     data-overlay-backdrop
     data-modal-backdrop
     class="fixed inset-0 z-50 hidden flex items-center justify-center bg-slate-900/40 p-4"
     role="alertdialog"
     aria-modal="true"
     aria-labelledby="app-confirm-title">
    <div class="w-full max-w-md rounded-[8px] border border-[#E2E8F0] bg-white p-4 shadow-lg">
        <div class="flex items-start gap-3">
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[6px] bg-red-50 text-[#DC2626]">
                <x-icon name="alert-circle" class="h-5 w-5" />
            </div>
            <div class="min-w-0 flex-1 space-y-1">
                <h2 id="app-confirm-title" class="text-[15px] font-semibold text-[#0F172A]">Xác nhận thao tác</h2>
                <p id="app-confirm-message" class="text-[13.5px] text-[#64748B]">Bạn có chắc chắn muốn thực hiện thao tác này?</p>
            </div>
        </div>
        <div class="mt-4 flex justify-end gap-2">
            <x-button variant="secondary" size="sm" data-close-overlay="app-confirm-dialog">
                Hủy
            </x-button>
            <x-button id="app-confirm-accept" variant="danger" size="sm">
                Xác nhận
            </x-button>
        </div>
    </div>
</div>
