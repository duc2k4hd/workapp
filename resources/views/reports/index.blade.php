<x-app-layout heading="Báo Cáo Hiệu Suất" title="Báo Cáo Hiệu Suất">
    @php
        $u = $report['current']['unique_tasks'];
        $snap = $report['current']['daily_plan_snapshot'];
        $cmp = $report['comparison'];
        $workedMinutesTotal = (int) round($report['current']['total_worked_seconds'] / 60);
        $exportBaseParams = array_filter([
            'period' => $report['period'],
            'date' => request('date'),
            'start_date' => $report['period'] === 'custom' ? $report['start_date'] : null,
            'end_date' => $report['period'] === 'custom' ? $report['end_date'] : null,
            'project_id' => $report['filters']['project_id'],
            'goal_id' => $report['filters']['goal_id'],
            'tag_id' => $report['filters']['tag_id'],
        ], static fn ($v): bool => $v !== null && $v !== '');
    @endphp

    <div class="space-y-5">
        {{-- Header & Export Toolbar --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] pb-4">
            <div>
                <h2 class="text-[18px] font-semibold text-[#0F172A]">{{ $report['period_label'] }}</h2>
                <p class="text-[12.5px] text-[#64748B]">
                    Khoảng dữ liệu: {{ $report['start_formatted'] }} – {{ $report['end_formatted'] }}
                    (So sánh với kỳ trước: {{ $report['previous_start_formatted'] }} – {{ $report['previous_end_formatted'] }})
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('reports.export', array_merge($exportBaseParams, ['format' => 'csv'])) }}"
                   class="inline-flex h-8 items-center gap-1.5 rounded-[5px] border border-[#E2E8F0] bg-white px-2.5 text-[12.5px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                    <x-icon name="download" class="h-3.5 w-3.5 text-[#64748B]" />
                    <span>Xuất CSV</span>
                </a>
                <a href="{{ route('reports.export', array_merge($exportBaseParams, ['format' => 'xlsx'])) }}"
                   class="inline-flex h-8 items-center gap-1.5 rounded-[5px] border border-[#E2E8F0] bg-white px-2.5 text-[12.5px] font-medium text-[#16A34A] hover:bg-green-50">
                    <x-icon name="download" class="h-3.5 w-3.5" />
                    <span>Xuất Excel (.xlsx)</span>
                </a>
                <a href="{{ route('reports.export', array_merge($exportBaseParams, ['format' => 'json'])) }}"
                   class="inline-flex h-8 items-center gap-1.5 rounded-[5px] border border-[#E2E8F0] bg-white px-2.5 text-[12.5px] font-medium text-[#2563EB] hover:bg-blue-50">
                    <x-icon name="download" class="h-3.5 w-3.5" />
                    <span>Xuất JSON</span>
                </a>
            </div>
        </div>

        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap items-end gap-2.5 rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-3">
            <div>
                <label for="rep-period" class="mb-1 block text-[11.5px] font-medium text-[#64748B]">Kỳ báo cáo</label>
                <select id="rep-period" name="period" class="h-8 rounded-[5px] border border-[#E2E8F0] bg-white px-2.5 text-[12.5px]">
                    <option value="day" @selected($report['period'] === 'day')>Theo Ngày</option>
                    <option value="week" @selected($report['period'] === 'week')>Theo Tuần</option>
                    <option value="month" @selected($report['period'] === 'month')>Theo Tháng</option>
                    <option value="quarter" @selected($report['period'] === 'quarter')>Theo Quý</option>
                    <option value="year" @selected($report['period'] === 'year')>Theo Năm</option>
                    <option value="custom" @selected($report['period'] === 'custom')>Khoảng tùy chọn</option>
                </select>
            </div>

            <div>
                <label for="rep-date" class="mb-1 block text-[11.5px] font-medium text-[#64748B]">Ngày mốc</label>
                <input id="rep-date" type="date" name="date" value="{{ request('date', $report['start_date']) }}" class="h-8 rounded-[5px] border border-[#E2E8F0] bg-white px-2 text-[12.5px]">
            </div>

            <div>
                <label for="rep-start" class="mb-1 block text-[11.5px] font-medium text-[#64748B]">Từ ngày (tùy chọn)</label>
                <input id="rep-start" type="date" name="start_date" value="{{ request('start_date', $report['start_date']) }}" class="h-8 rounded-[5px] border border-[#E2E8F0] bg-white px-2 text-[12.5px]">
            </div>

            <div>
                <label for="rep-end" class="mb-1 block text-[11.5px] font-medium text-[#64748B]">Đến ngày (tùy chọn)</label>
                <input id="rep-end" type="date" name="end_date" value="{{ request('end_date', $report['end_date']) }}" class="h-8 rounded-[5px] border border-[#E2E8F0] bg-white px-2 text-[12.5px]">
            </div>

            <div>
                <label for="rep-proj" class="mb-1 block text-[11.5px] font-medium text-[#64748B]">Dự án</label>
                <select id="rep-proj" name="project_id" class="h-8 rounded-[5px] border border-[#E2E8F0] bg-white px-2 text-[12.5px]">
                    <option value="">Tất cả dự án</option>
                    @foreach ($projects as $proj)
                        <option value="{{ $proj->id }}" @selected($report['filters']['project_id'] === $proj->id)>{{ $proj->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="rep-goal" class="mb-1 block text-[11.5px] font-medium text-[#64748B]">Mục tiêu</label>
                <select id="rep-goal" name="goal_id" class="h-8 rounded-[5px] border border-[#E2E8F0] bg-white px-2 text-[12.5px]">
                    <option value="">Tất cả mục tiêu</option>
                    @foreach ($goals as $goal)
                        <option value="{{ $goal->id }}" @selected($report['filters']['goal_id'] === $goal->id)>{{ $goal->title }}</option>
                    @endforeach
                </select>
            </div>

            <x-button type="submit" size="sm">Xem báo cáo</x-button>
        </form>

        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="rounded-[6px] border border-[#E2E8F0] bg-white p-3.5">
                <p class="text-[12px] text-[#64748B]">Tỷ lệ hoàn thành (Unique)</p>
                <p class="mt-1 text-[20px] font-semibold text-[#0F172A]">
                    {{ $u['completion_rate'] !== null ? $u['completion_rate'].'%' : 'Chưa có dữ liệu' }}
                </p>
                <p class="mt-1 text-[11.5px] {{ ($cmp['completion_rate_delta'] ?? 0) >= 0 ? 'text-[#16A34A]' : 'text-[#DC2626]' }}">
                    @if ($cmp['completion_rate_delta'] !== null)
                        {{ $cmp['completion_rate_delta'] >= 0 ? '+' : '' }}{{ $cmp['completion_rate_delta'] }}% so với kỳ trước
                    @else
                        Chưa đủ dữ liệu so sánh
                    @endif
                </p>
            </div>

            <div class="rounded-[6px] border border-[#E2E8F0] bg-white p-3.5">
                <p class="text-[12px] text-[#64748B]">Công việc duy nhất</p>
                <p class="mt-1 text-[20px] font-semibold text-[#0F172A]">{{ $u['completed'] }} / {{ $u['valid_total'] }}</p>
                <p class="mt-1 text-[11.5px] text-[#64748B]">
                    {{ $u['cancelled'] }} đã hủy (loại khỏi mẫu số) · {{ $cmp['completed_delta'] >= 0 ? '+' : '' }}{{ $cmp['completed_delta'] }} vs kỳ trước
                </p>
            </div>

            <div class="rounded-[6px] border border-[#E2E8F0] bg-white p-3.5">
                <p class="text-[12px] text-[#64748B]">Lượt kế hoạch & Rollover</p>
                <p class="mt-1 text-[20px] font-semibold text-[#0F172A]">{{ $snap['appearances'] }} / {{ $report['current']['rollover_events'] }}</p>
                <p class="mt-1 text-[11.5px] text-[#64748B]">
                    Snapshot ngày: {{ $snap['completion_rate'] !== null ? $snap['completion_rate'].'%' : 'Chưa có dữ liệu' }}
                </p>
            </div>

            <div class="rounded-[6px] border border-[#E2E8F0] bg-white p-3.5">
                <p class="text-[12px] text-[#64748B]">Thời gian tập trung</p>
                <p class="mt-1 text-[20px] font-semibold tabular-nums text-[#2563EB]">
                    {{ (int) floor($workedMinutesTotal / 60) }}g {{ $workedMinutesTotal % 60 }}p
                </p>
                <p class="mt-1 text-[11.5px] text-[#64748B]">
                    Ước tính: {{ $u['estimated_minutes_total'] }}p · Thực tế task: {{ $u['actual_minutes_total'] }}p
                </p>
            </div>
        </div>

        {{-- Time Series Breakdown --}}
        <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-4">
            <h3 class="mb-3 text-[14.5px] font-semibold text-[#0F172A]">Diễn biến theo thời gian trong kỳ</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-[12.5px]">
                    <thead>
                        <tr class="border-b border-[#E2E8F0] text-[#64748B]">
                            <th class="py-2 pr-3 font-medium">Mốc</th>
                            <th class="py-2 pr-3 font-medium">Hoàn thành / Hợp lệ</th>
                            <th class="py-2 pr-3 font-medium">Hủy</th>
                            <th class="py-2 pr-3 font-medium w-44">Tiến độ kế hoạch</th>
                            <th class="py-2 pr-3 font-medium">Tập trung</th>
                            <th class="py-2 font-medium">Rollover</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @foreach ($report['series'] as $point)
                            <tr>
                                <td class="py-2 pr-3 font-medium text-[#0F172A]">{{ $point['label'] }}</td>
                                <td class="py-2 pr-3 tabular-nums text-[#0F172A]">{{ $point['completed'] }} / {{ $point['valid_total'] }}</td>
                                <td class="py-2 pr-3 tabular-nums text-[#64748B]">{{ $point['cancelled'] }}</td>
                                <td class="py-2 pr-3">
                                    @if ($point['completion_rate'] !== null)
                                        <div class="flex items-center gap-2">
                                            <x-progress-bar :value="$point['completion_rate']" class="flex-1" />
                                            <span class="w-11 text-right text-[11.5px] font-medium text-[#0F172A]">{{ $point['completion_rate'] }}%</span>
                                        </div>
                                    @else
                                        <span class="text-[#94A3B8]">Chưa có dữ liệu</span>
                                    @endif
                                </td>
                                <td class="py-2 pr-3 tabular-nums text-[#0F172A]">{{ $point['worked_minutes'] }} phút</td>
                                <td class="py-2 tabular-nums {{ $point['rollover_count'] > 0 ? 'font-medium text-[#D97706]' : 'text-[#64748B]' }}">{{ $point['rollover_count'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Project & Goal Breakdown --}}
        <div class="grid gap-5 lg:grid-cols-2">
            <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-4">
                <h3 class="mb-3 text-[14.5px] font-semibold text-[#0F172A]">Hiệu suất theo Dự án</h3>
                @if (empty($report['projects']))
                    <p class="text-[13px] text-[#64748B]">Chưa có dữ liệu dự án trong kỳ này.</p>
                @else
                    <div class="space-y-2.5">
                        @foreach ($report['projects'] as $proj)
                            <div class="rounded-[5px] border border-[#E2E8F0] p-2.5">
                                <div class="flex items-center justify-between text-[13px]">
                                    <span class="flex items-center gap-2 font-medium text-[#0F172A]">
                                        <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $proj['color'] }}"></span>
                                        <span>{{ $proj['name'] }}</span>
                                    </span>
                                    <span class="font-semibold text-[#0F172A]">
                                        {{ $proj['completion_rate'] !== null ? $proj['completion_rate'].'%' : 'Chưa có dữ liệu' }}
                                    </span>
                                </div>
                                <x-progress-bar :value="$proj['completion_rate'] ?? 0" class="mt-1.5" />
                                <p class="mt-1.5 text-[11.5px] text-[#64748B]">
                                    {{ $proj['completed'] }} / {{ $proj['valid_total'] }} việc hoàn thành · {{ $proj['cancelled'] }} hủy · {{ $proj['actual_minutes'] }} phút ghi nhận
                                </p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-4">
                <h3 class="mb-3 text-[14.5px] font-semibold text-[#0F172A]">Hiệu suất theo Mục tiêu</h3>
                @if (empty($report['goals']))
                    <p class="text-[13px] text-[#64748B]">Chưa có mục tiêu nào được tạo.</p>
                @else
                    <div class="space-y-2.5">
                        @foreach ($report['goals'] as $goal)
                            <div class="rounded-[5px] border border-[#E2E8F0] p-2.5">
                                <div class="flex items-center justify-between text-[13px]">
                                    <span class="font-medium text-[#0F172A]">{{ $goal['title'] }}</span>
                                    <span class="text-[12px] font-semibold text-[#2563EB]">{{ $goal['progress_percent'] }}%</span>
                                </div>
                                <x-progress-bar :value="$goal['progress_percent']" class="mt-1.5" />
                                <p class="mt-1.5 text-[11.5px] text-[#64748B]">
                                    {{ $goal['horizon_label'] }} · Trong kỳ: {{ $goal['tasks_completed'] }} / {{ $goal['tasks_total'] }} việc liên kết
                                </p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        {{-- Repeated Delayed Tasks Detection --}}
        <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-4">
            <div class="mb-3 flex items-center justify-between">
                <div>
                    <h3 class="text-[14.5px] font-semibold text-[#0F172A]">Phát hiện công việc bị trì hoãn nhiều lần</h3>
                    <p class="text-[12px] text-[#64748B]">Phân biệt rõ số lần chuyển tiếp (rollover) và số ngày lịch bị dời kể từ ngày dự kiến ban đầu.</p>
                </div>
            </div>

            @if (empty($report['delayed_tasks']))
                <p class="text-[13px] text-[#64748B]">Không phát hiện công việc bị trì hoãn nhiều lần trong kỳ này.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-[12.5px]">
                        <thead>
                            <tr class="border-b border-[#E2E8F0] text-[#64748B]">
                                <th class="py-2 pr-3 font-medium">Công việc</th>
                                <th class="py-2 pr-3 font-medium">Trạng thái</th>
                                <th class="py-2 pr-3 font-medium">Ngày gốc</th>
                                <th class="py-2 pr-3 font-medium">Ngày hiện tại</th>
                                <th class="py-2 pr-3 font-medium">Số lần chuyển (rollover)</th>
                                <th class="py-2 font-medium">Số ngày trì hoãn (delayed days)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0]">
                            @foreach ($report['delayed_tasks'] as $dt)
                                <tr>
                                    <td class="py-2 pr-3 font-medium text-[#0F172A]">
                                        <button type="button" data-open-task="{{ $dt['id'] }}" class="text-left hover:text-[#2563EB] hover:underline cursor-pointer">
                                            {{ $dt['title'] }}
                                        </button>
                                    </td>
                                    <td class="py-2 pr-3 text-[#64748B]">{{ $dt['status_label'] }}</td>
                                    <td class="py-2 pr-3 text-[#64748B]">{{ $dt['original_date_formatted'] ?? '—' }}</td>
                                    <td class="py-2 pr-3 text-[#64748B]">{{ $dt['scheduled_date_formatted'] ?? '—' }}</td>
                                    <td class="py-2 pr-3 font-semibold text-[#D97706]">{{ $dt['rollover_count'] }} lần</td>
                                    <td class="py-2 font-semibold text-[#DC2626]">{{ $dt['delayed_days'] }} ngày</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    @include('tasks._detail-drawer')
</x-app-layout>
