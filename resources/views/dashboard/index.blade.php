<x-app-layout heading="Tổng Quan">
    <div class="space-y-5">
        {{-- Header Bar --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] pb-4">
            <div>
                <p class="text-[12.5px] text-[#64748B]">{{ $weekdayLabel }}, {{ $todayFormatted }} ({{ config('workapp.timezone') }})</p>
                <div class="mt-1 flex flex-wrap items-center gap-2">
                    <h2 class="text-[18px] font-semibold text-[#0F172A]">Công việc & Kế hoạch hôm nay</h2>
                    @if ($todayPlan === null)
                        <x-badge variant="warning">Chưa lập kế hoạch</x-badge>
                    @else
                        <x-badge :variant="$todayPlan->status->badgeVariant()">{{ $todayPlan->status->label() }}</x-badge>
                    @endif
                </div>
                @if ($todayPlan?->main_goal)
                    <p class="mt-1 text-[13px] text-[#64748B]">Mục tiêu ngày: <strong class="text-[#0F172A]">{{ $todayPlan->main_goal }}</strong></p>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        data-open-overlay="dashboard-widgets-modal"
                        class="inline-flex h-9 items-center gap-1.5 rounded-[6px] border border-[#E2E8F0] bg-white px-3 text-[13px] font-medium text-[#64748B] hover:bg-[#F8FAFC] hover:text-[#0F172A] cursor-pointer">
                    <x-icon name="sliders" class="h-4 w-4" />
                    <span>Tùy chỉnh widget</span>
                </button>

                <a href="{{ route('reports.index') }}"
                   class="inline-flex h-9 items-center gap-1.5 rounded-[6px] border border-[#E2E8F0] bg-white px-3 text-[13px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                    <x-icon name="bar-chart-2" class="h-4 w-4 text-[#64748B]" />
                    <span>Báo cáo</span>
                </a>

                <a href="{{ route('daily-plan.index') }}"
                   class="inline-flex h-9 items-center gap-1.5 rounded-[6px] border border-[#E2E8F0] bg-white px-3 text-[13px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                    <x-icon name="calendar" class="h-4 w-4 text-[#2563EB]" />
                    <span>{{ $todayPlan === null ? 'Lập kế hoạch hôm nay' : 'Mở kế hoạch ngày' }}</span>
                </a>

                @if ($todayPlan === null || $todayPlan->status === \App\Enums\PlanStatus::Draft)
                    <form method="POST" action="{{ route('daily-plan.confirm') }}">
                        @csrf
                        <input type="hidden" name="planned_date" value="{{ $todayDate }}">
                        <x-button type="submit" size="md">
                            <x-icon name="check" class="h-4 w-4" />
                            <span>Xác nhận kế hoạch</span>
                        </x-button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Metrics Grid --}}
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
            <div class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-3">
                <p class="text-[12px] text-[#64748B]">Việc hôm nay</p>
                <p class="mt-1 text-[18px] font-semibold text-[#0F172A]">{{ $todayStats['total'] }}</p>
                <p class="text-[11.5px] text-[#64748B]">{{ $todayStats['in_progress'] }} đang làm</p>
            </div>

            <div class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-3">
                <p class="text-[12px] text-[#64748B]">Đã hoàn thành</p>
                <p class="mt-1 text-[18px] font-semibold text-[#16A34A]">{{ $todayStats['completed'] }}</p>
                <p class="text-[11.5px] text-[#64748B]">{{ $todayStats['incomplete'] }} chưa xong</p>
            </div>

            <div class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-3">
                <p class="text-[12px] text-[#64748B]">Tiến độ hôm nay</p>
                <p class="mt-1 text-[18px] font-semibold text-[#0F172A]">
                    {{ $todayStats['completion_rate'] !== null ? $todayStats['completion_rate'].'%' : 'Chưa có dữ liệu' }}
                </p>
                <x-progress-bar :value="$todayStats['completion_rate'] ?? 0" class="mt-1.5" />
            </div>

            <div class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-3">
                <p class="text-[12px] text-[#64748B]">Quá hạn</p>
                <p class="mt-1 text-[18px] font-semibold {{ $overdueTasks->count() > 0 ? 'text-[#DC2626]' : 'text-[#0F172A]' }}">
                    {{ $overdueTasks->count() }}
                </p>
                <a href="{{ route('tasks.index', ['scope' => 'overdue']) }}" class="text-[11.5px] text-[#2563EB] hover:underline">Xem tất cả</a>
            </div>

            <div class="col-span-2 rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-3 lg:col-span-1">
                <p class="text-[12px] text-[#64748B]">Chuyển tiếp & Inbox</p>
                <p class="mt-1 text-[18px] font-semibold text-[#0F172A]">{{ $rolledOverCount }} / {{ $inboxCount }}</p>
                <a href="{{ route('tasks.index', ['scope' => 'inbox']) }}" class="text-[11.5px] text-[#2563EB] hover:underline">Mở Inbox</a>
            </div>
        </div>

        {{-- Customizable Productivity Widgets --}}
        @if (($visibleWidgets['weekly_progress'] ?? true) || ($visibleWidgets['monthly_progress'] ?? true) || ($visibleWidgets['time_tracking'] ?? true))
            <div class="grid gap-3 md:grid-cols-3">
                @if ($visibleWidgets['weekly_progress'] ?? true)
                    <a href="{{ route('weekly-plan.index') }}" class="block rounded-[6px] border border-[#E2E8F0] bg-white p-3.5 transition-colors hover:border-[#CBD5E1]">
                        <div class="flex items-center justify-between text-[12.5px]">
                            <span class="font-medium text-[#64748B]">Tiến độ tuần này</span>
                            <span class="font-semibold text-[#0F172A]">
                                {{ $weeklyStats['completion_rate'] !== null ? $weeklyStats['completion_rate'].'%' : 'Chưa có dữ liệu' }}
                            </span>
                        </div>
                        <x-progress-bar :value="$weeklyStats['completion_rate'] ?? 0" class="mt-2" />
                        <p class="mt-2 text-[11.5px] text-[#64748B]">
                            {{ $weeklyStats['completed_count'] }} / {{ $weeklyStats['valid_total'] }} việc duy nhất hoàn thành
                        </p>
                    </a>
                @endif

                @if ($visibleWidgets['monthly_progress'] ?? true)
                    <a href="{{ route('monthly-plan.index') }}" class="block rounded-[6px] border border-[#E2E8F0] bg-white p-3.5 transition-colors hover:border-[#CBD5E1]">
                        <div class="flex items-center justify-between text-[12.5px]">
                            <span class="font-medium text-[#64748B]">Tiến độ tháng này</span>
                            <span class="font-semibold text-[#0F172A]">
                                {{ $monthlyStats['completion_rate'] !== null ? $monthlyStats['completion_rate'].'%' : 'Chưa có dữ liệu' }}
                            </span>
                        </div>
                        <x-progress-bar :value="$monthlyStats['completion_rate'] ?? 0" class="mt-2" />
                        <p class="mt-2 text-[11.5px] text-[#64748B]">
                            {{ $monthlyStats['completed_count'] }} / {{ $monthlyStats['valid_total'] }} việc duy nhất hoàn thành
                        </p>
                    </a>
                @endif

                @if ($visibleWidgets['time_tracking'] ?? true)
                    <a href="{{ route('focus.index') }}" class="block rounded-[6px] border border-[#E2E8F0] bg-white p-3.5 transition-colors hover:border-[#CBD5E1]">
                        <div class="flex items-center justify-between text-[12.5px]">
                            <span class="font-medium text-[#64748B]">Thời gian tập trung</span>
                            <span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $activeTimeEntry ? 'bg-blue-50 text-[#2563EB]' : 'bg-[#F8FAFC] text-[#64748B]' }}">
                                {{ $activeTimeEntry ? 'Đang chạy' : 'Sẵn sàng' }}
                            </span>
                        </div>
                        <p class="mt-1.5 text-[18px] font-semibold tabular-nums text-[#0F172A]">
                            {{ (int) floor($todayWorkedSeconds / 3600) }}g {{ (int) floor(($todayWorkedSeconds % 3600) / 60) }}p hôm nay
                        </p>
                        <p class="mt-1 text-[11.5px] text-[#64748B]">
                            Tổng tuần: {{ (int) floor($weekWorkedSeconds / 3600) }}g {{ (int) floor(($weekWorkedSeconds % 3600) / 60) }}p
                        </p>
                    </a>
                @endif
            </div>
        @endif

        <div class="grid gap-5 lg:grid-cols-3">
            {{-- Main Column: Today's Tasks --}}
            <div class="space-y-3 lg:col-span-2">
                <div class="flex items-center justify-between">
                    <h3 class="text-[14.5px] font-semibold text-[#0F172A]">Danh sách công việc hôm nay</h3>
                    <a href="{{ route('tasks.index', ['scope' => 'today']) }}" class="text-[12.5px] font-medium text-[#2563EB] hover:underline">
                        Mở chế độ xem đầy đủ
                    </a>
                </div>

                <form method="POST" action="{{ route('tasks.store') }}" class="flex items-center gap-2">
                    @csrf
                    <input type="hidden" name="scheduled_date" value="{{ $todayDate }}">
                    <input type="text"
                           name="title"
                           required
                           placeholder="Thêm nhanh công việc cho hôm nay..."
                           class="h-9 min-w-0 flex-1 rounded-[6px] border border-[#E2E8F0] bg-white px-3 text-[13.5px] focus:border-[#2563EB] focus:outline-none">
                    <x-button type="submit" size="md">Thêm</x-button>
                </form>

                @if ($todayTasks->isEmpty())
                    <x-empty-state icon="sun"
                                   title="Hôm nay chưa có công việc nào"
                                   description="Bạn có thể thêm việc mới ở trên hoặc chọn việc từ Inbox trong Kế Hoạch Ngày.">
                        <a href="{{ route('daily-plan.index') }}" class="inline-flex h-8 items-center rounded-[5px] border border-[#E2E8F0] bg-white px-3 text-[12.5px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                            Lập kế hoạch ngày
                        </a>
                    </x-empty-state>
                @else
                    <div class="overflow-hidden rounded-[6px] border border-[#E2E8F0] bg-white">
                        @foreach ($todayTasks as $task)
                            <x-task-row :task="$task" :selectable="false" />
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Right Column: Overdue, High Priority, Goals & Repeated Delay --}}
            <div class="space-y-4">
                @if ($visibleWidgets['high_priority'] ?? true)
                    <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-3.5">
                        <div class="mb-2.5 flex items-center justify-between">
                            <h3 class="text-[13.5px] font-semibold text-[#0F172A]">Ưu tiên cao (P1 / P2)</h3>
                            <x-badge variant="warning">{{ $highPriorityTasks->count() }}</x-badge>
                        </div>
                        @if ($highPriorityTasks->isEmpty())
                            <p class="text-[12.5px] text-[#64748B]">Không có công việc P1/P2 tồn đọng.</p>
                        @else
                            <div class="space-y-1.5">
                                @foreach ($highPriorityTasks as $task)
                                    <button type="button"
                                            data-open-task="{{ $task->id }}"
                                            class="flex w-full items-center justify-between gap-2 rounded-[5px] border border-[#E2E8F0] px-2.5 py-1.5 text-left text-[12.5px] hover:bg-[#F8FAFC] cursor-pointer">
                                        <span class="truncate font-medium text-[#0F172A]">{{ $task->title }}</span>
                                        <span class="shrink-0 font-semibold {{ $task->priority === \App\Enums\TaskPriority::P1 ? 'text-[#DC2626]' : 'text-[#D97706]' }}">
                                            {{ $task->priority->value }}
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </section>
                @endif

                @if (($visibleWidgets['goals'] ?? true) && $activeGoals->isNotEmpty())
                    <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-3.5">
                        <div class="mb-2.5 flex items-center justify-between">
                            <h3 class="text-[13.5px] font-semibold text-[#0F172A]">Mục tiêu đang theo đuổi</h3>
                            <a href="{{ route('goals.index') }}" class="text-[12px] font-medium text-[#2563EB] hover:underline">Tất cả</a>
                        </div>
                        <div class="space-y-2.5">
                            @foreach ($activeGoals as $goal)
                                @php
                                    $goalProgress = $goal->progressPercent();
                                @endphp
                                <a href="{{ route('goals.show', $goal) }}" class="block rounded-[5px] border border-[#E2E8F0] p-2 hover:bg-[#F8FAFC]">
                                    <div class="flex items-center justify-between gap-2 text-[12.5px]">
                                        <span class="truncate font-medium text-[#0F172A]">{{ $goal->title }}</span>
                                        <span class="shrink-0 font-semibold text-[#2563EB]">{{ $goalProgress }}%</span>
                                    </div>
                                    <x-progress-bar :value="$goalProgress" class="mt-1.5" />
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if (($visibleWidgets['overdue'] ?? true) && $overdueTasks->isNotEmpty())
                    <section class="rounded-[6px] border border-red-200 bg-red-50/40 p-3.5">
                        <div class="mb-2.5 flex items-center justify-between">
                            <h3 class="text-[13.5px] font-semibold text-[#DC2626]">Quá hạn cần xử lý</h3>
                            <x-badge variant="danger">{{ $overdueTasks->count() }}</x-badge>
                        </div>
                        <div class="space-y-1.5">
                            @foreach ($overdueTasks as $task)
                                <button type="button"
                                        data-open-task="{{ $task->id }}"
                                        class="flex w-full items-center justify-between gap-2 rounded-[5px] border border-red-200 bg-white px-2.5 py-1.5 text-left text-[12.5px] hover:bg-red-50/50 cursor-pointer">
                                    <span class="truncate font-medium text-[#0F172A]">{{ $task->title }}</span>
                                    <span class="shrink-0 text-[11.5px] text-[#DC2626]">
                                        {{ \App\Support\DateTimeHelper::formatDateTime($task->deadline) }}
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if (($visibleWidgets['repeated_delayed'] ?? true) && $repeatedDelayedTasks->isNotEmpty())
                    <section class="rounded-[6px] border border-amber-200 bg-amber-50/40 p-3.5">
                        <h3 class="mb-2 text-[13.5px] font-semibold text-[#D97706]">Trì hoãn nhiều lần</h3>
                        <div class="space-y-1.5">
                            @foreach ($repeatedDelayedTasks as $task)
                                <button type="button"
                                        data-open-task="{{ $task->id }}"
                                        class="flex w-full items-center justify-between gap-2 rounded-[5px] border border-amber-200 bg-white px-2.5 py-1.5 text-left text-[12.5px] hover:bg-amber-50/50 cursor-pointer">
                                    <span class="truncate text-[#0F172A]">{{ $task->title }}</span>
                                    <span class="shrink-0 text-[11.5px] font-medium text-[#D97706]">{{ $task->rollover_count }}x</span>
                                </button>
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>
        </div>
    </div>

    <x-modal id="dashboard-widgets-modal" title="Tùy chỉnh widget Dashboard" maxWidth="max-w-md">
        @php
            $widgetLabels = [
                'weekly_progress' => 'Tiến độ tuần này',
                'monthly_progress' => 'Tiến độ tháng này',
                'time_tracking' => 'Thời gian tập trung (Timer / Pomodoro)',
                'high_priority' => 'Công việc ưu tiên cao (P1 / P2)',
                'goals' => 'Mục tiêu đang theo đuổi',
                'overdue' => 'Công việc quá hạn',
                'repeated_delayed' => 'Cảnh báo công việc trì hoãn nhiều lần',
            ];
        @endphp
        <form method="POST" action="{{ route('dashboard.widgets') }}" class="space-y-3">
            @csrf
            <div class="space-y-2">
                @foreach ($widgetLabels as $wKey => $wLabel)
                    <label class="flex cursor-pointer items-center justify-between rounded-[6px] border border-[#E2E8F0] px-3 py-2 text-[13px] hover:bg-[#F8FAFC]">
                        <span class="text-[#0F172A]">{{ $wLabel }}</span>
                        <input type="checkbox"
                               name="widgets[{{ $wKey }}]"
                               value="1"
                               @checked($visibleWidgets[$wKey] ?? true)
                               class="h-4 w-4 rounded border-[#CBD5E1] text-[#2563EB]">
                    </label>
                @endforeach
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <x-button variant="secondary" data-close-overlay="dashboard-widgets-modal">Hủy</x-button>
                <x-button type="submit">Lưu hiển thị</x-button>
            </div>
        </form>
    </x-modal>

    @include('tasks._detail-drawer')
</x-app-layout>
