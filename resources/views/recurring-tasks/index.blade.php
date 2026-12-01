@php
    $weekdays = [1 => 'T2', 2 => 'T3', 3 => 'T4', 4 => 'T5', 5 => 'T6', 6 => 'T7', 7 => 'CN'];
@endphp

<x-app-layout pageTitle="Công Việc Định Kỳ" heading="Công Việc Định Kỳ">
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] pb-4">
            <p class="text-[13px] text-[#64748B]">
                Quản lý các mẫu công việc lặp lại (template). Mỗi kỳ đến hạn sẽ sinh một công việc độc lập có lịch sử riêng.
            </p>
            <x-button size="sm" data-open-overlay="recurring-create-modal">
                <x-icon name="plus" class="h-4 w-4" />
                <span>Tạo công việc định kỳ</span>
            </x-button>
        </div>

        @if ($rules->isEmpty())
            <x-empty-state icon="rotate-ccw"
                           title="Chưa có quy tắc công việc định kỳ nào"
                           description="Tạo quy tắc lặp hàng ngày, ngày làm việc, hàng tuần, hàng tháng, ngày cuối tháng hoặc mỗi X ngày.">
                <x-button size="sm" data-open-overlay="recurring-create-modal">Tạo quy tắc đầu tiên</x-button>
            </x-empty-state>
        @else
            <div class="divide-y divide-[#E2E8F0] rounded-[6px] border border-[#E2E8F0] bg-white">
                @foreach ($rules as $rule)
                    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-[14px] font-semibold text-[#0F172A]">{{ $rule->title }}</span>
                                <x-badge variant="primary">{{ $rule->frequency->label() }}</x-badge>
                                @if ($rule->is_paused)
                                    <x-badge variant="warning">Đang tạm dừng</x-badge>
                                @else
                                    <x-badge variant="success">Đang hoạt động</x-badge>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-3 text-[12px] text-[#64748B]">
                                <span>Bắt đầu: {{ \App\Support\DateTimeHelper::formatDate($rule->start_date) }}</span>
                                @if ($rule->end_date)
                                    <span>Kết thúc: {{ \App\Support\DateTimeHelper::formatDate($rule->end_date) }}</span>
                                @endif
                                <span>Đã sinh: {{ $rule->generated_count }}{{ $rule->max_occurrences ? '/'.$rule->max_occurrences : '' }} lần</span>
                                @if ($rule->project)
                                    <span>Dự án: {{ $rule->project->name }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5">
                            <form method="POST" action="{{ route('recurring-tasks.generate-now', $rule) }}">
                                @csrf
                                <x-button type="submit" variant="secondary" size="sm">Sinh hôm nay</x-button>
                            </form>

                            <form method="POST" action="{{ route('recurring-tasks.toggle-pause', $rule) }}">
                                @csrf
                                @method('PATCH')
                                <x-button type="submit" variant="secondary" size="sm">
                                    {{ $rule->is_paused ? 'Tiếp tục' : 'Tạm dừng' }}
                                </x-button>
                            </form>

                            <form method="POST"
                                  action="{{ route('recurring-tasks.destroy', $rule) }}"
                                  data-confirm="Quy tắc lặp sẽ bị xóa. Các công việc đã sinh trước đó vẫn được giữ nguyên."
                                  data-confirm-title="Xóa quy tắc định kỳ">
                                @csrf
                                @method('DELETE')
                                <x-button type="submit" variant="danger" size="sm">Xóa</x-button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <x-modal id="recurring-create-modal" title="Tạo công việc định kỳ" maxWidth="max-w-xl">
        <form method="POST" action="{{ route('recurring-tasks.store') }}" class="space-y-3.5">
            @csrf

            <x-input label="Tiêu đề công việc" name="title" type="text" required placeholder="Ví dụ: Kiểm tra tiến độ và tổng kết ngày" />

            <div class="grid gap-3 sm:grid-cols-2">
                <x-select label="Tần suất lặp" name="frequency">
                    @foreach ($frequencies as $freq)
                        <option value="{{ $freq->value }}">{{ $freq->label() }}</option>
                    @endforeach
                </x-select>

                <x-input label="Khoảng lặp (mỗi X lần)" name="interval_value" type="number" min="1" max="365" value="1" />
            </div>

            <div class="space-y-1">
                <p class="text-[12.5px] font-medium text-[#0F172A]">Các ngày trong tuần (nếu lặp theo tuần)</p>
                <div class="flex flex-wrap gap-2.5">
                    @foreach ($weekdays as $dayNum => $dayLabel)
                        <x-checkbox :label="$dayLabel" name="days_of_week[]" value="{{ $dayNum }}" />
                    @endforeach
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-3">
                <x-input label="Ngày trong tháng (1–31)" name="day_of_month" type="number" min="1" max="31" />
                <x-select label="Xử lý ngày 31 / 29-02" name="month_end_policy">
                    <option value="last_day">Chuyển về ngày cuối tháng</option>
                    <option value="skip">Bỏ qua tháng không có ngày này</option>
                </x-select>
                <x-select label="Độ ưu tiên" name="priority">
                    @foreach ($priorities as $pr)
                        <option value="{{ $pr->value }}" @selected($pr === \App\Enums\TaskPriority::P3)>{{ $pr->value }} — {{ $pr->label() }}</option>
                    @endforeach
                </x-select>
            </div>

            <div class="grid gap-3 sm:grid-cols-3">
                <x-input label="Ngày bắt đầu" name="start_date" type="date" :value="$todayDate" required />
                <x-input label="Ngày kết thúc (tùy chọn)" name="end_date" type="date" />
                <x-input label="Số lần tối đa (tùy chọn)" name="max_occurrences" type="number" min="1" />
            </div>

            <x-select label="Dự án (tùy chọn)" name="project_id">
                <option value="">Không thuộc dự án</option>
                @foreach ($projects as $proj)
                    <option value="{{ $proj->id }}">{{ $proj->name }}</option>
                @endforeach
            </x-select>

            <div class="divide-y divide-[#E2E8F0] rounded-[6px] border border-[#E2E8F0] px-3">
                <x-switch label="Tự động chuyển ngày nếu chưa hoàn thành" name="auto_rollover" :checked="true" />
                <x-switch label="Bỏ qua lần mới nếu lần trước chưa hoàn thành" name="skip_if_previous_incomplete" :checked="false" />
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <x-button variant="secondary" data-close-overlay="recurring-create-modal">Hủy</x-button>
                <x-button type="submit">Lưu quy tắc</x-button>
            </div>
        </form>
    </x-modal>
</x-app-layout>
