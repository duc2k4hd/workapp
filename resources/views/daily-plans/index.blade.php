<x-app-layout pageTitle="Kế Hoạch Ngày" heading="Kế Hoạch Ngày">
    <div class="space-y-5">
        {{-- Date Navigation & Status Actions --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] pb-4">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('daily-plan.index', ['date' => $prevDate]) }}"
                   class="inline-flex h-9 w-9 items-center justify-center rounded-[6px] border border-[#E2E8F0] bg-white text-[#0F172A] hover:bg-[#F8FAFC]"
                   aria-label="Ngày trước">
                    <x-icon name="chevron-left" class="h-4 w-4" />
                </a>

                <form method="GET" action="{{ route('daily-plan.index') }}" class="flex items-center gap-2">
                    <input type="date"
                           name="date"
                           value="{{ $dateStr }}"
                           onchange="this.form.submit()"
                           aria-label="Chọn ngày lập kế hoạch"
                           class="h-9 rounded-[6px] border border-[#E2E8F0] bg-white px-2.5 text-[13.5px] font-medium text-[#0F172A]">
                </form>

                <a href="{{ route('daily-plan.index', ['date' => $nextDate]) }}"
                   class="inline-flex h-9 w-9 items-center justify-center rounded-[6px] border border-[#E2E8F0] bg-white text-[#0F172A] hover:bg-[#F8FAFC]"
                   aria-label="Ngày tiếp theo">
                    <x-icon name="chevron-right" class="h-4 w-4" />
                </a>

                <div class="ml-1 flex items-center gap-2">
                    <span class="text-[14px] font-semibold text-[#0F172A]">{{ $weekdayLabel }}, {{ $dateFormatted }}</span>
                    @if ($plan === null)
                        <x-badge variant="neutral">Chưa lập kế hoạch</x-badge>
                    @else
                        <x-badge :variant="$plan->status->badgeVariant()">{{ $plan->status->label() }}</x-badge>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('daily-plan.index', ['date' => $todayDate]) }}"
                   class="inline-flex h-8 items-center rounded-[5px] border border-[#E2E8F0] bg-white px-2.5 text-[12.5px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                    Hôm nay
                </a>
                <a href="{{ route('daily-plan.index', ['date' => $tomorrowDate]) }}"
                   class="inline-flex h-8 items-center rounded-[5px] border border-[#E2E8F0] bg-white px-2.5 text-[12.5px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                    Ngày mai
                </a>
                <a href="{{ route('daily-plan.history') }}"
                   class="inline-flex h-8 items-center rounded-[5px] border border-[#E2E8F0] bg-white px-2.5 text-[12.5px] font-medium text-[#64748B] hover:text-[#0F172A]">
                    Lịch sử
                </a>

                @if ($plan === null)
                    <form method="POST" action="{{ route('daily-plan.ensure') }}">
                        @csrf
                        <input type="hidden" name="planned_date" value="{{ $dateStr }}">
                        <x-button type="submit" variant="secondary" size="sm">Tạo nháp kế hoạch</x-button>
                    </form>
                @endif

                @if ($plan === null || $plan->status === \App\Enums\PlanStatus::Draft || $plan->status === \App\Enums\PlanStatus::RestDay)
                    <form method="POST" action="{{ route('daily-plan.confirm') }}">
                        @csrf
                        <input type="hidden" name="planned_date" value="{{ $dateStr }}">
                        <x-button type="submit" size="sm">
                            <x-icon name="check" class="h-3.5 w-3.5" />
                            <span>Xác nhận kế hoạch</span>
                        </x-button>
                    </form>
                @endif

                @if ($plan === null || ($plan->status !== \App\Enums\PlanStatus::RestDay && $plan->status !== \App\Enums\PlanStatus::Closed))
                    <form method="POST" action="{{ route('daily-plan.rest-day') }}">
                        @csrf
                        <input type="hidden" name="planned_date" value="{{ $dateStr }}">
                        <x-button type="submit" variant="secondary" size="sm">Đánh dấu ngày nghỉ</x-button>
                    </form>
                @endif

                @if ($plan !== null && $plan->status !== \App\Enums\PlanStatus::Closed)
                    <form method="POST" action="{{ route('rollover.day') }}">
                        @csrf
                        <input type="hidden" name="from_date" value="{{ $dateStr }}">
                        <x-button type="submit" variant="secondary" size="sm">Chuyển việc chưa xong sang ngày mai</x-button>
                    </form>
                    <x-button variant="secondary" size="sm" data-open-overlay="daily-plan-close-modal">
                        Tổng kết cuối ngày
                    </x-button>
                @endif
            </div>
        </div>

        {{-- Cảnh báo nếu có việc được hẹn vào ngày này nhưng chưa tạo/xác nhận kế hoạch --}}
        @if ($plan === null && $scheduledWithoutPlan->isNotEmpty())
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-[6px] border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-[13px] text-amber-900">
                <span>
                    Có <strong>{{ $scheduledWithoutPlan->count() }}</strong> công việc đang mang ngày thực hiện {{ $dateFormatted }}, nhưng ngày này vẫn <strong>chưa lập/chưa xác nhận kế hoạch</strong>.
                </span>
                <form method="POST" action="{{ route('daily-plan.ensure') }}">
                    @csrf
                    <input type="hidden" name="planned_date" value="{{ $dateStr }}">
                    <x-button type="submit" size="sm">Đưa vào bản nháp kế hoạch</x-button>
                </form>
            </div>
        @endif

        {{-- Daily Plan Stats --}}
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6">
            <div class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-3">
                <p class="text-[11.5px] text-[#64748B]">Đã lập kế hoạch</p>
                <p class="mt-0.5 text-[16px] font-semibold text-[#0F172A]">{{ $stats['planned_count'] }}</p>
            </div>
            <div class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-3">
                <p class="text-[11.5px] text-[#64748B]">Phát sinh</p>
                <p class="mt-0.5 text-[16px] font-semibold text-[#2563EB]">{{ $stats['unplanned_count'] }}</p>
            </div>
            <div class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-3">
                <p class="text-[11.5px] text-[#64748B]">Hoàn thành / Chưa xong</p>
                <p class="mt-0.5 text-[16px] font-semibold text-[#0F172A]">
                    <span class="text-[#16A34A]">{{ $stats['completed_count'] }}</span> / {{ $stats['incomplete_count'] }}
                </p>
            </div>
            <div class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-3">
                <p class="text-[11.5px] text-[#64748B]">Đã hủy / Chuyển tiếp</p>
                <p class="mt-0.5 text-[16px] font-semibold text-[#0F172A]">{{ $stats['cancelled_count'] }} / {{ $stats['rolled_over_count'] }}</p>
            </div>
            <div class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-3">
                <p class="text-[11.5px] text-[#64748B]">Dự kiến / Thực tế (phút)</p>
                <p class="mt-0.5 text-[16px] font-semibold text-[#0F172A]">{{ $stats['estimated_minutes_total'] }} / {{ $stats['actual_minutes_total'] }}</p>
            </div>
            <div class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-3">
                <p class="text-[11.5px] text-[#64748B]">Tỷ lệ hoàn thành</p>
                <p class="mt-0.5 text-[16px] font-semibold text-[#0F172A]">
                    {{ $stats['completion_rate'] !== null ? $stats['completion_rate'].'%' : 'Chưa có dữ liệu' }}
                </p>
            </div>
        </div>

        <div class="grid gap-5 lg:grid-cols-3">
            {{-- Left 2 columns: Main Goal + Top 3 + Plan Tasks --}}
            <div class="space-y-4 lg:col-span-2">
                @if ($plan !== null)
                    <form method="POST" action="{{ route('daily-plan.update', $plan) }}" class="space-y-3 rounded-[6px] border border-[#E2E8F0] bg-white p-4">
                        @csrf
                        @method('PUT')
                        <x-input label="Mục tiêu chính trong ngày"
                                 name="main_goal"
                                 type="text"
                                 :value="old('main_goal', $plan->main_goal)"
                                 placeholder="Điều quan trọng nhất cần đạt được hôm nay..." />

                        <x-textarea label="Ghi chú kế hoạch" name="note" rows="2">{{ old('note', $plan->note) }}</x-textarea>

                        @if ($plan->isClosed())
                            <x-textarea label="Tổng kết cuối ngày (chỉnh sửa sau tổng kết sẽ được ghi lịch sử)" name="closing_summary" rows="2">{{ old('closing_summary', $plan->closing_summary) }}</x-textarea>
                        @endif

                        <div class="flex justify-end">
                            <x-button type="submit" variant="secondary" size="sm">Lưu ghi chú & mục tiêu</x-button>
                        </div>
                    </form>
                @endif

                {{-- Add New Task Directly Into Plan --}}
                <form method="POST" action="{{ route('daily-plan.tasks.add') }}" class="flex flex-wrap items-center gap-2">
                    @csrf
                    <input type="hidden" name="planned_date" value="{{ $dateStr }}">
                    <input type="text"
                           name="title"
                           required
                           placeholder="Thêm công việc mới vào kế hoạch ngày {{ $dateFormatted }}..."
                           class="h-9 min-w-[200px] flex-1 rounded-[6px] border border-[#E2E8F0] bg-white px-3 text-[13.5px] focus:border-[#2563EB] focus:outline-none">
                    <label class="inline-flex items-center gap-1.5 text-[12.5px] text-[#0F172A]">
                        <input type="checkbox" name="is_top_priority" value="1" class="h-4 w-4 rounded border-[#CBD5E1] text-[#2563EB]">
                        <span>Top 3</span>
                    </label>
                    <x-button type="submit" size="md">Thêm việc</x-button>
                </form>

                {{-- Plan Tasks List --}}
                @if ($plan === null || $plan->items->isEmpty())
                    <x-empty-state icon="calendar"
                                   title="Chưa có công việc trong kế hoạch ngày {{ $dateFormatted }}"
                                   description="Thêm công việc mới ở trên hoặc chọn công việc từ Inbox / Dự án ở cột bên phải." />
                @else
                    @php
                        $topItems = $plan->items->where('is_top_priority', true);
                        $regularItems = $plan->items->where('is_top_priority', false);
                    @endphp

                    @if ($topItems->isNotEmpty())
                        <div class="overflow-hidden rounded-[6px] border border-blue-200 bg-white">
                            <div class="flex items-center justify-between border-b border-blue-200 bg-blue-50/60 px-3 py-2">
                                <span class="text-[12.5px] font-semibold text-[#2563EB]">Top 3 Công Việc Quan Trọng</span>
                                <span class="text-[11.5px] text-[#64748B]">{{ $topItems->count() }}/3</span>
                            </div>
                            @foreach ($topItems as $item)
                                @if ($item->task)
                                    <div class="flex items-center justify-between border-b border-[#E2E8F0] last:border-b-0">
                                        <div class="min-w-0 flex-1">
                                            <x-task-row :task="$item->task" :selectable="false" />
                                        </div>
                                        <div class="flex shrink-0 items-center gap-1 px-2">
                                            @if ($item->is_unplanned)
                                                <x-badge variant="primary">Phát sinh</x-badge>
                                            @endif
                                            <form method="POST" action="{{ route('daily-plan.tasks.top-priority', [$plan, $item->task]) }}">
                                                @csrf
                                                @method('PATCH')
                                                <x-button type="submit" variant="ghost" size="sm">Bỏ Top 3</x-button>
                                            </form>
                                            @if (! $plan->isClosed())
                                                <form method="POST" action="{{ route('daily-plan.tasks.remove', [$plan, $item->task]) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <x-icon-button type="submit" label="Gỡ khỏi kế hoạch" size="sm">
                                                        <x-icon name="x" class="h-4 w-4" />
                                                    </x-icon-button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endif

                    @if ($regularItems->isNotEmpty())
                        <div class="overflow-hidden rounded-[6px] border border-[#E2E8F0] bg-white">
                            <div class="flex items-center justify-between border-b border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2">
                                <span class="text-[12.5px] font-semibold text-[#0F172A]">Công việc trong kế hoạch</span>
                                <span class="text-[11.5px] text-[#64748B]">{{ $regularItems->count() }} việc</span>
                            </div>
                            @foreach ($regularItems as $item)
                                @if ($item->task)
                                    <div class="flex items-center justify-between border-b border-[#E2E8F0] last:border-b-0">
                                        <div class="min-w-0 flex-1">
                                            <x-task-row :task="$item->task" :selectable="false" />
                                        </div>
                                        <div class="flex shrink-0 items-center gap-1 px-2">
                                            @if ($item->is_unplanned)
                                                <x-badge variant="primary">Phát sinh</x-badge>
                                            @endif
                                            @if ($item->rolled_over_to_date)
                                                <x-badge variant="warning">Đã chuyển {{ \App\Support\DateTimeHelper::formatDate($item->rolled_over_to_date) }}</x-badge>
                                            @endif
                                            <form method="POST" action="{{ route('daily-plan.tasks.top-priority', [$plan, $item->task]) }}">
                                                @csrf
                                                @method('PATCH')
                                                <x-button type="submit" variant="ghost" size="sm">Đặt Top 3</x-button>
                                            </form>
                                            @if (! $plan->isClosed())
                                                <form method="POST" action="{{ route('daily-plan.tasks.remove', [$plan, $item->task]) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <x-icon-button type="submit" label="Gỡ khỏi kế hoạch" size="sm">
                                                        <x-icon name="x" class="h-4 w-4" />
                                                    </x-icon-button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endif
                @endif
            </div>

            {{-- Right Column: Pick from Weekly / Monthly / Inbox / Projects --}}
            <div class="space-y-4">
                @if ($weeklyCandidates->isNotEmpty())
                    <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-3.5">
                        <h3 class="mb-2.5 text-[13.5px] font-semibold text-[#0F172A]">Từ Kế hoạch tuần ({{ $weeklyCandidates->count() }})</h3>
                        <div class="max-h-48 space-y-1.5 overflow-y-auto">
                            @foreach ($weeklyCandidates as $candidate)
                                <form method="POST" action="{{ route('daily-plan.tasks.add') }}" class="flex items-center justify-between gap-2 rounded-[5px] border border-[#E2E8F0] px-2.5 py-1.5 text-[12.5px]">
                                    @csrf
                                    <input type="hidden" name="planned_date" value="{{ $dateStr }}">
                                    <input type="hidden" name="task_id" value="{{ $candidate->id }}">
                                    <input type="hidden" name="source" value="weekly">
                                    <span class="min-w-0 flex-1 truncate text-[#0F172A]">{{ $candidate->title }}</span>
                                    <x-button type="submit" variant="secondary" size="sm">Đưa vào</x-button>
                                </form>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if ($monthlyCandidates->isNotEmpty())
                    <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-3.5">
                        <h3 class="mb-2.5 text-[13.5px] font-semibold text-[#0F172A]">Từ Kế hoạch tháng ({{ $monthlyCandidates->count() }})</h3>
                        <div class="max-h-48 space-y-1.5 overflow-y-auto">
                            @foreach ($monthlyCandidates as $candidate)
                                <form method="POST" action="{{ route('daily-plan.tasks.add') }}" class="flex items-center justify-between gap-2 rounded-[5px] border border-[#E2E8F0] px-2.5 py-1.5 text-[12.5px]">
                                    @csrf
                                    <input type="hidden" name="planned_date" value="{{ $dateStr }}">
                                    <input type="hidden" name="task_id" value="{{ $candidate->id }}">
                                    <input type="hidden" name="source" value="monthly">
                                    <span class="min-w-0 flex-1 truncate text-[#0F172A]">{{ $candidate->title }}</span>
                                    <x-button type="submit" variant="secondary" size="sm">Đưa vào</x-button>
                                </form>
                            @endforeach
                        </div>
                    </section>
                @endif

                <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-3.5">
                    <h3 class="mb-2.5 text-[13.5px] font-semibold text-[#0F172A]">Chọn từ Inbox ({{ $inboxCandidates->count() }})</h3>
                    @if ($inboxCandidates->isEmpty())
                        <p class="text-[12.5px] text-[#64748B]">Inbox hiện không còn công việc nào chưa lên lịch.</p>
                    @else
                        <div class="max-h-64 space-y-1.5 overflow-y-auto">
                            @foreach ($inboxCandidates as $candidate)
                                <form method="POST" action="{{ route('daily-plan.tasks.add') }}" class="flex items-center justify-between gap-2 rounded-[5px] border border-[#E2E8F0] px-2.5 py-1.5 text-[12.5px]">
                                    @csrf
                                    <input type="hidden" name="planned_date" value="{{ $dateStr }}">
                                    <input type="hidden" name="task_id" value="{{ $candidate->id }}">
                                    <input type="hidden" name="source" value="inbox">
                                    <span class="min-w-0 flex-1 truncate text-[#0F172A]">{{ $candidate->title }}</span>
                                    <x-button type="submit" variant="secondary" size="sm">Đưa vào</x-button>
                                </form>
                            @endforeach
                        </div>
                    @endif
                </section>

                <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-3.5">
                    <h3 class="mb-2.5 text-[13.5px] font-semibold text-[#0F172A]">Chọn từ Dự án ({{ $projectCandidates->count() }})</h3>
                    @if ($projectCandidates->isEmpty())
                        <p class="text-[12.5px] text-[#64748B]">Không có công việc dự án khả dụng.</p>
                    @else
                        <div class="max-h-64 space-y-1.5 overflow-y-auto">
                            @foreach ($projectCandidates as $candidate)
                                <form method="POST" action="{{ route('daily-plan.tasks.add') }}" class="flex items-center justify-between gap-2 rounded-[5px] border border-[#E2E8F0] px-2.5 py-1.5 text-[12.5px]">
                                    @csrf
                                    <input type="hidden" name="planned_date" value="{{ $dateStr }}">
                                    <input type="hidden" name="task_id" value="{{ $candidate->id }}">
                                    <input type="hidden" name="source" value="project">
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-[#0F172A]">{{ $candidate->title }}</p>
                                        <p class="truncate text-[11px] text-[#64748B]">{{ $candidate->project?->name }}</p>
                                    </div>
                                    <x-button type="submit" variant="secondary" size="sm">Đưa vào</x-button>
                                </form>
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>
        </div>
    </div>

    {{-- Close Daily Plan Modal --}}
    <x-modal id="daily-plan-close-modal" title="Tổng kết kế hoạch ngày {{ $dateFormatted }}" maxWidth="max-w-lg">
        <form method="POST" action="{{ route('daily-plan.close') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="planned_date" value="{{ $dateStr }}">

            <p class="text-[13px] text-[#64748B]">
                Hệ thống sẽ chốt snapshot trạng thái công việc cuối ngày để lưu giữ lịch sử chính xác.
            </p>

            <x-textarea label="Ghi chú tổng kết cuối ngày"
                        name="closing_summary"
                        rows="3"
                        placeholder="Những việc làm tốt hôm nay, trở ngại và điểm cần cải thiện...">{{ $plan?->closing_summary }}</x-textarea>

            <x-select label="Tự đánh giá hiệu suất (1–5)" name="self_rating">
                <option value="">Không đánh giá</option>
                @for ($r = 5; $r >= 1; $r--)
                    <option value="{{ $r }}" @selected($plan?->self_rating === $r)>{{ $r }} / 5</option>
                @endfor
            </x-select>

            <div class="flex justify-end gap-2 pt-2">
                <x-button variant="secondary" data-close-overlay="daily-plan-close-modal">Hủy</x-button>
                <x-button type="submit">Chốt tổng kết ngày</x-button>
            </div>
        </form>
    </x-modal>

    @include('tasks._detail-drawer')
</x-app-layout>
