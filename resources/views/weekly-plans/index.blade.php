@php
    $allItems = $plan?->items ?? collect();
    $unassignedItems = $allItems->whereNull('assigned_date');
@endphp

<x-app-layout pageTitle="Kế Hoạch Tuần" heading="Kế Hoạch Tuần">
    <div class="space-y-5">
        {{-- Week Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] pb-4">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('weekly-plan.index', ['date' => $prevWeekDate]) }}"
                   class="inline-flex h-9 w-9 items-center justify-center rounded-[6px] border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC]"
                   aria-label="Tuần trước">
                    <x-icon name="chevron-left" class="h-4 w-4" />
                </a>

                <span class="text-[14.5px] font-semibold text-[#0F172A]">
                    Tuần {{ $weekStart->isoWeek() }}: {{ $weekStart->format('d/m/Y') }} – {{ $weekEnd->format('d/m/Y') }}
                </span>

                <a href="{{ route('weekly-plan.index', ['date' => $nextWeekDate]) }}"
                   class="inline-flex h-9 w-9 items-center justify-center rounded-[6px] border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC]"
                   aria-label="Tuần tiếp theo">
                    <x-icon name="chevron-right" class="h-4 w-4" />
                </a>

                @if ($plan === null)
                    <x-badge variant="neutral">Chưa lập kế hoạch tuần</x-badge>
                @else
                    <x-badge :variant="$plan->status->badgeVariant()">{{ $plan->status->label() }}</x-badge>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($plan === null)
                    <form method="POST" action="{{ route('weekly-plan.ensure') }}">
                        @csrf
                        <input type="hidden" name="week_date" value="{{ $weekStartStr }}">
                        <x-button type="submit" variant="secondary" size="sm">Tạo nháp tuần</x-button>
                    </form>
                @endif

                @if ($plan === null || $plan->status === \App\Enums\PlanStatus::Draft)
                    <form method="POST" action="{{ route('weekly-plan.confirm') }}">
                        @csrf
                        <input type="hidden" name="week_date" value="{{ $weekStartStr }}">
                        <x-button type="submit" size="sm">Xác nhận tuần</x-button>
                    </form>
                @endif

                @if ($plan !== null && $plan->status !== \App\Enums\PlanStatus::Closed)
                    <x-button variant="secondary" size="sm" data-open-overlay="weekly-close-modal">Tổng kết tuần</x-button>
                @endif
            </div>
        </div>

        {{-- Stats Row (Distinct Tasks) --}}
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-3">
                <p class="text-[12px] text-[#64748B]">Tổng công việc duy nhất</p>
                <p class="mt-0.5 text-[16px] font-semibold text-[#0F172A]">{{ $stats['unique_total'] }}</p>
            </div>
            <div class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-3">
                <p class="text-[12px] text-[#64748B]">Đã hoàn thành</p>
                <p class="mt-0.5 text-[16px] font-semibold text-[#16A34A]">{{ $stats['completed_count'] }}</p>
            </div>
            <div class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-3">
                <p class="text-[12px] text-[#64748B]">Chưa hoàn thành / Hủy</p>
                <p class="mt-0.5 text-[16px] font-semibold text-[#0F172A]">{{ $stats['incomplete_count'] }} / {{ $stats['cancelled_count'] }}</p>
            </div>
            <div class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-3">
                <p class="text-[12px] text-[#64748B]">Tỷ lệ hoàn thành</p>
                <p class="mt-0.5 text-[16px] font-semibold text-[#0F172A]">
                    {{ $stats['completion_rate'] !== null ? $stats['completion_rate'].'%' : 'Chưa có dữ liệu' }}
                </p>
            </div>
        </div>

        {{-- Weekly Goal & Quick Add --}}
        <div class="grid gap-4 lg:grid-cols-2">
            @if ($plan !== null)
                <form method="POST" action="{{ route('weekly-plan.update', $plan) }}" class="flex flex-wrap items-end gap-2 rounded-[6px] border border-[#E2E8F0] bg-white p-3">
                    @csrf
                    @method('PUT')
                    <div class="min-w-[200px] flex-1">
                        <x-input label="Mục tiêu tuần" name="main_goal" type="text" :value="$plan->main_goal" placeholder="Trọng tâm cần đạt trong tuần này..." />
                    </div>
                    <x-button type="submit" variant="secondary" size="md">Lưu mục tiêu</x-button>
                </form>
            @endif

            <form method="POST" action="{{ route('weekly-plan.tasks.add') }}" class="flex flex-wrap items-end gap-2 rounded-[6px] border border-[#E2E8F0] bg-white p-3">
                @csrf
                <input type="hidden" name="week_date" value="{{ $weekStartStr }}">
                <div class="min-w-[180px] flex-1">
                    <x-input label="Thêm công việc vào tuần" name="title" type="text" required placeholder="Tên công việc mới..." />
                </div>
                <div class="w-36">
                    <x-select label="Phân bổ ngày" name="assigned_date">
                        <option value="">Chưa phân bổ</option>
                        @foreach ($days as $day)
                            <option value="{{ $day['date'] }}">{{ $day['label'] }} ({{ $day['formatted'] }})</option>
                        @endforeach
                    </x-select>
                </div>
                <x-button type="submit" size="md">Thêm</x-button>
            </form>
        </div>

        {{-- Unassigned Pool + Pick from Inbox --}}
        <div class="grid gap-4 lg:grid-cols-3">
            <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-3.5 lg:col-span-2">
                <h2 class="mb-2.5 text-[13.5px] font-semibold text-[#0F172A]">Công việc tuần chưa phân bổ ngày ({{ $unassignedItems->count() }})</h2>
                @if ($unassignedItems->isEmpty())
                    <p class="text-[12.5px] text-[#64748B]">Không có công việc nào đang chờ phân bổ ngày trong tuần.</p>
                @else
                    <div class="space-y-2">
                        @foreach ($unassignedItems as $item)
                            @if ($item->task)
                                <div class="flex flex-wrap items-center justify-between gap-2 rounded-[5px] border border-[#E2E8F0] px-3 py-2 text-[13px]">
                                    <button type="button" data-open-task="{{ $item->task->id }}" class="min-w-0 flex-1 truncate text-left font-medium text-[#0F172A] cursor-pointer">
                                        {{ $item->task->title }}
                                    </button>
                                    <div class="flex items-center gap-1.5">
                                        <form method="POST" action="{{ route('weekly-plan.tasks.assign-date', [$plan, $item->task]) }}" class="flex items-center gap-1">
                                            @csrf
                                            @method('PATCH')
                                            <select name="assigned_date" onchange="this.form.submit()" class="h-7 rounded border border-[#E2E8F0] bg-[#F8FAFC] px-1.5 text-[12px]">
                                                <option value="">Chuyển vào ngày...</option>
                                                @foreach ($days as $day)
                                                    <option value="{{ $day['date'] }}">{{ $day['label'] }} ({{ $day['formatted'] }})</option>
                                                @endforeach
                                            </select>
                                        </form>
                                        <form method="POST" action="{{ route('weekly-plan.tasks.remove', [$plan, $item->task]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <x-icon-button type="submit" label="Gỡ khỏi tuần" size="sm">
                                                <x-icon name="x" class="h-3.5 w-3.5" />
                                            </x-icon-button>
                                        </form>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-3.5">
                <h2 class="mb-2.5 text-[13.5px] font-semibold text-[#0F172A]">Đưa từ Inbox vào tuần</h2>
                @if ($inboxCandidates->isEmpty())
                    <p class="text-[12.5px] text-[#64748B]">Inbox trống.</p>
                @else
                    <div class="max-h-48 space-y-1.5 overflow-y-auto">
                        @foreach ($inboxCandidates as $candidate)
                            <form method="POST" action="{{ route('weekly-plan.tasks.add') }}" class="flex items-center justify-between gap-2 rounded-[5px] border border-[#E2E8F0] px-2.5 py-1.5 text-[12.5px]">
                                @csrf
                                <input type="hidden" name="week_date" value="{{ $weekStartStr }}">
                                <input type="hidden" name="task_id" value="{{ $candidate->id }}">
                                <span class="min-w-0 flex-1 truncate">{{ $candidate->title }}</span>
                                <x-button type="submit" variant="secondary" size="sm">Thêm</x-button>
                            </form>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        {{-- 7 Days Grid (Desktop 7 columns, Mobile stacked agenda) --}}
        <div class="grid gap-3 md:grid-cols-2 lg:grid-cols-4 xl:grid-cols-7">
            @foreach ($days as $day)
                @php
                    $dayItems = $allItems->filter(fn ($i) => $i->assigned_date?->toDateString() === $day['date']);
                @endphp
                <div class="flex flex-col rounded-[6px] border {{ $day['is_today'] ? 'border-[#2563EB] bg-blue-50/20' : 'border-[#E2E8F0] bg-[#F8FAFC]' }} p-2.5">
                    <div class="mb-2 flex items-center justify-between border-b border-[#E2E8F0] pb-1.5">
                        <div>
                            <p class="text-[12.5px] font-semibold {{ $day['is_today'] ? 'text-[#2563EB]' : 'text-[#0F172A]' }}">{{ $day['label'] }}</p>
                            <a href="{{ route('daily-plan.index', ['date' => $day['date']]) }}" class="text-[11.5px] text-[#64748B] hover:text-[#2563EB] hover:underline">
                                {{ $day['formatted'] }}
                            </a>
                        </div>
                        <x-badge variant="neutral">{{ $day['load'] }}</x-badge>
                    </div>

                    <div class="flex-1 space-y-1.5">
                        @forelse ($dayItems as $item)
                            @if ($item->task)
                                <div class="rounded-[5px] border border-[#E2E8F0] bg-white p-2 text-[12px]">
                                    <button type="button" data-open-task="{{ $item->task->id }}" class="w-full text-left font-medium text-[#0F172A] {{ $item->task->status === \App\Enums\TaskStatus::Completed ? 'line-through text-[#64748B]' : '' }} cursor-pointer">
                                        {{ $item->task->title }}
                                    </button>
                                    <div class="mt-1.5 flex items-center justify-between gap-1">
                                        <span class="text-[11px] text-[#64748B]">{{ $item->task->priority->value }}</span>
                                        <form method="POST" action="{{ route('weekly-plan.tasks.assign-date', [$plan, $item->task]) }}">
                                            @csrf
                                            @method('PATCH')
                                            <select name="assigned_date" onchange="this.form.submit()" aria-label="Chuyển ngày" class="rounded border border-[#E2E8F0] bg-[#F8FAFC] px-1 py-0.5 text-[10.5px]">
                                                <option value="">Bỏ ngày</option>
                                                @foreach ($days as $opt)
                                                    <option value="{{ $opt['date'] }}" @selected($opt['date'] === $day['date'])>{{ $opt['label'] }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    </div>
                                </div>
                            @endif
                        @empty
                            <p class="py-2 text-center text-[11.5px] text-[#94A3B8]">Trống</p>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    @if ($plan !== null)
        <x-modal id="weekly-close-modal" title="Tổng kết Tuần {{ $weekStart->isoWeek() }}" maxWidth="max-w-lg">
            <form method="POST" action="{{ route('weekly-plan.close', $plan) }}" class="space-y-4">
                @csrf
                <x-textarea label="Nhận xét & tổng kết tuần" name="closing_summary" rows="3">{{ $plan->closing_summary }}</x-textarea>
                <div class="flex justify-end gap-2">
                    <x-button variant="secondary" data-close-overlay="weekly-close-modal">Hủy</x-button>
                    <x-button type="submit">Chốt tổng kết tuần</x-button>
                </div>
            </form>
        </x-modal>
    @endif

    @include('tasks._detail-drawer')
</x-app-layout>
