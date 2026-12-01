<x-guest-layout pageTitle="Ngoại tuyến">
    <div class="space-y-4 text-center">
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-[#D97706]">
            <x-icon name="alert-circle" class="h-6 w-6" />
        </div>

        <div class="space-y-1.5">
            <h1 class="text-[18px] font-semibold text-[#0F172A]">Bạn đang ngoại tuyến</h1>
            <p class="text-[13.5px] text-[#64748B]">
                Work App không thể kết nối tới máy chủ. Để bảo mật dữ liệu cá nhân, danh sách công việc chỉ đồng bộ khi có mạng.
            </p>
        </div>

        <div class="pt-2">
            <a href="{{ route('dashboard') }}"
               class="inline-flex h-10 w-full items-center justify-center rounded-[6px] bg-[#2563EB] px-4 text-[13.5px] font-medium text-white hover:bg-[#1D4ED8]">
                Thử kết nối lại
            </a>
        </div>
    </div>
</x-guest-layout>
