<x-app-layout heading="Tổng Quan">
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] pb-4">
            <div>
                <p class="text-[12.5px] text-[#64748B]">{{ $weekdayLabel }}, {{ $todayFormatted }} ({{ config('workapp.timezone') }})</p>
                <h2 class="mt-0.5 text-[18px] font-semibold text-[#0F172A]">Không gian làm việc cá nhân</h2>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('settings.index', ['tab' => 'work']) }}"
                   class="inline-flex h-9 items-center gap-1.5 rounded-[6px] border border-[#E2E8F0] bg-white px-3 text-[13px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                    <x-icon name="sliders" class="h-4 w-4 text-[#64748B]" />
                    <span>Cấu hình công việc</span>
                </a>
                <a href="{{ route('settings.index', ['tab' => 'account']) }}"
                   class="inline-flex h-9 items-center gap-1.5 rounded-[6px] bg-[#2563EB] px-3 text-[13px] font-medium text-white hover:bg-[#1D4ED8]">
                    <x-icon name="user" class="h-4 w-4" />
                    <span>Hồ sơ & Bảo mật</span>
                </a>
            </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-3.5">
                <p class="text-[12px] text-[#64748B]">Trạng thái mặc định</p>
                <p class="mt-1 text-[14.5px] font-semibold text-[#0F172A]">
                    {{ $setting?->default_task_status?->label() ?? 'Chưa Thực Hiện' }}
                </p>
            </div>

            <div class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-3.5">
                <p class="text-[12px] text-[#64748B]">Độ ưu tiên mặc định</p>
                <p class="mt-1 text-[14.5px] font-semibold text-[#0F172A]">
                    {{ $setting?->default_task_priority?->value ?? 'P3' }} — {{ $setting?->default_task_priority?->label() ?? 'Bình Thường' }}
                </p>
            </div>

            <div class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-3.5">
                <p class="text-[12px] text-[#64748B]">Tự động chuyển việc</p>
                <p class="mt-1 text-[14.5px] font-semibold text-[#0F172A]">
                    {{ ($setting?->auto_rollover_enabled ?? true) ? 'Đang bật (' . config('workapp.rollover.default_time', '00:00') . ')' : 'Đang tắt' }}
                </p>
            </div>

            <div class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-3.5">
                <p class="text-[12px] text-[#64748B]">Lần đăng nhập gần nhất</p>
                <p class="mt-1 text-[14.5px] font-semibold text-[#0F172A]">
                    {{ $lastLoginFormatted ?? 'Phiên hiện tại' }}
                </p>
            </div>
        </div>

        <x-empty-state icon="check-square"
                       title="Nền tảng Phase 1 đã sẵn sàng"
                       description="Hệ thống xác thực Admin, cài đặt cấu hình, và giao diện khung đã hoạt động. Các module Công việc, Kế hoạch Ngày/Tuần/Tháng sẽ được kích hoạt ở các phase tiếp theo.">
            <a href="{{ route('settings.index') }}"
               class="inline-flex h-8 items-center rounded-[5px] border border-[#E2E8F0] bg-white px-3 text-[12.5px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                Kiểm tra Cài Đặt Hệ Thống
            </a>
        </x-empty-state>
    </div>
</x-app-layout>
