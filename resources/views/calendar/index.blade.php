@php
    $modeTabs = [
        'month' => ['label' => 'Tháng', 'href' => route('calendar.index', array_merge(request()->query(), ['mode' => 'month']))],
        'week' => ['label' => 'Tuần', 'href' => route('calendar.index', array_merge(request()->query(), ['mode' => 'week']))],
        'day' => ['label' => 'Ngày', 'href' => route('calendar.index', array_merge(request()->query(), ['mode' => 'day']))],
        'agenda' => ['label' => 'Agenda', 'href' => route('calendar.index', array_merge(request()->query(), ['mode' => 'agenda']))],
    ];

    $viWeekdays = ['Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7', 'Chủ nhật'];
@endphp

<x-app-layout pageTitle="Lịch Công Việc" heading="Lịch Công Việc">
    <div class="space-y-4">
        {{-- Calendar Toolbar --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] pb-3">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('calendar.index', array_merge(request()->query(), ['date' => $prevDate])) }}"
                   class="inline-flex h-9 w-9 items-center justify-center rounded-[6px] border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC]"
                   aria-label="Kỳ trước">
                    <x-icon name="chevron-left" class="h-4 w-4" />
                </a>
                <a href="{{ route('calendar.index', array_merge(request()->query(), ['date' => $todayDate])) }}"
                   class="inline-flex h-9 items-center rounded-[6px] border border-[#E2E8F0] bg-white px-3 text-[13px] font-medium hover:bg-[#F8FAFC]">
                    Hôm nay
                </a>
                <a href="{{ route('calendar.index', array_merge(request()->query(), ['date' => $nextDate])) }}"
                   class="inline-flex h-9 w-9 items-center justify-center rounded-[6px] border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC]"
                   aria-label="Kỳ sau">
                    <x-icon name="chevron-right" class="h-4 w-4" />
                </a>

                <span class="ml-1 text-[14.5px] font-semibold text-[#0F172A]">
                    @if ($mode === 'month')
                        Tháng {{ $anchor->format('m/Y') }}
                    @elseif ($mode === 'week')
                        {{ $rangeStart->format('d/m') }} – {{ $rangeEnd->format('d/m/Y') }}
                    @elseif ($mode === 'day')
                        {{ $anchor->format('d/m/Y') }}
                    @else
                        Agenda từ {{ $anchor->format('d/m/Y') }}
                    @endif
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('calendar.ics', ['from' => $rangeStart->toDateString(), 'to' => $rangeEnd->toDateString()]) }}"
                   class="inline-flex h-8 items-center rounded-[5px] border border-[#E2E8F0] bg-white px-2.5 text-[12.5px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                    Xuất ICS
                </a>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-tabs :items="$modeTabs" :active="$mode" />

            <form method="GET" action="{{ route('calendar.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="mode" value="{{ $mode }}">
                <input type="hidden" name="date" value="{{ $anchor->toDateString() }}">
                <select name="project_id" onchange="this.form.submit()" class="h-8 rounded-[5px] border border-[#E2E8F0] bg-white px-2 text-[12.5px]">
                    <option value="">Tất cả dự án</option>
                    @foreach ($projects as $proj)
                        <option value="{{ $proj->id }}" @selected((int) request('project_id') === $proj->id)>{{ $proj->name }}</option>
                    @endforeach
                </select>
                <select name="status" onchange="this.form.submit()" class="h-8 rounded-[5px] border border-[#E2E8F0] bg-white px-2 text-[12.5px]">
                    <option value="">Tất cả trạng thái</option>
                    @foreach ($statuses as $st)
                        <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        {{-- Calendar Content --}}
        @if ($mode === 'month')
            {{-- Desktop Month Grid --}}
            <div class="hidden overflow-hidden rounded-[6px] border border-[#E2E8F0] md:block">
                <div class="grid grid-cols-7 border-b border-[#E2E8F0] bg-[#F8FAFC]">
                    @foreach ($viWeekdays as $wd)
                        <div class="px-2 py-2 text-center text-[12px] font-semibold text-[#64748B]">{{ $wd }}</div>
                    @endforeach
                </div>

                <div class="grid grid-cols-7 divide-x divide-y divide-[#E2E8F0]">
                    @php
                        $cursor = $rangeStart;
                    @endphp
                    @while ($cursor->toDateString() <= $rangeEnd->toDateString())
                        @php
                            $dStr = $cursor->toDateString();
                            $isCurrentMonth = $cursor->month === $anchor->month;
                            $isToday = $dStr === $todayDate;
                            $scheduled = $eventsByDate[$dStr]['scheduled'] ?? [];
                            $deadlines = $eventsByDate[$dStr]['deadlines'] ?? [];
                            $projected = $projectedRecurring[$dStr] ?? [];
                        @endphp
                        <div data-calendar-cell="{{ $dStr }}"
                             class="min-h-[112px] p-1.5 {{ $isCurrentMonth ? 'bg-white' : 'bg-[#F8FAFC]/70' }}">
                            <div class="mb-1 flex items-center justify-between">
                                <a href="{{ route('daily-plan.index', ['date' => $dStr]) }}"
                                   class="inline-flex h-6 w-6 items-center justify-center rounded-full text-[12px] font-medium {{ $isToday ? 'bg-[#2563EB] text-white' : ($isCurrentMonth ? 'text-[#0F172A] hover:bg-[#F8FAFC]' : 'text-[#94A3B8]') }}">
                                    {{ $cursor->day }}
                                </a>
                            </div>

                            <div class="space-y-1">
                                @foreach ($scheduled as $t)
                                    <button type="button"
                                            data-open-task="{{ $t->id }}"
                                            data-calendar-task="{{ $t->id }}"
                                            draggable="true"
                                            class="block w-full truncate rounded-[4px] border border-[#E2E8F0] bg-[#F8FAFC] px-1.5 py-0.5 text-left text-[11px] hover:border-[#2563EB] cursor-pointer {{ $t->status === \App\Enums\TaskStatus::Completed ? 'line-through text-[#64748B]' : 'text-[#0F172A]' }}">
                                        @if ($t->scheduled_start_time)
                                            <span class="font-medium text-[#2563EB]">{{ substr($t->scheduled_start_time, 0, 5) }}</span>
                                        @endif
                                        {{ $t->title }}
                                    </button>
                                @endforeach

                                @foreach ($deadlines as $dl)
                                    <button type="button"
                                            data-open-task="{{ $dl->id }}"
                                            class="block w-full truncate rounded-[4px] border border-red-200 bg-red-50 px-1.5 py-0.5 text-left text-[11px] text-[#DC2626] cursor-pointer">
                                        Hạn: {{ $dl->title }}
                                    </button>
                                @endforeach

                                @foreach ($projected as $rule)
                                    <div class="truncate rounded-[4px] border border-dashed border-blue-200 bg-blue-50/40 px-1.5 py-0.5 text-[11px] text-[#2563EB]">
                                        ↻ {{ $rule->title }}
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        @php
                            $cursor = $cursor->addDay();
                        @endphp
                    @endwhile
                </div>
            </div>

            {{-- Mobile Month Agenda Fallback --}}
            <div class="space-y-2 md:hidden">
                @php
                    $cursor = $anchor->startOfMonth();
                    $monthEnd = $anchor->endOfMonth();
                @endphp
                @while ($cursor->toDateString() <= $monthEnd->toDateString())
                    @php
                        $dStr = $cursor->toDateString();
                        $scheduled = $eventsByDate[$dStr]['scheduled'] ?? [];
                        $deadlines = $eventsByDate[$dStr]['deadlines'] ?? [];
                    @endphp
                    @if ($scheduled !== [] || $deadlines !== [])
                        <div class="rounded-[6px] border border-[#E2E8F0] bg-white p-3">
                            <p class="mb-2 text-[13px] font-semibold text-[#0F172A]">{{ $cursor->format('d/m/Y') }}</p>
                            <div class="space-y-1.5">
                                @foreach ($scheduled as $t)
                                    <button type="button" data-open-task="{{ $t->id }}" class="block w-full rounded bg-[#F8FAFC] px-2.5 py-1.5 text-left text-[13px]">
                                        {{ $t->title }}
                                    </button>
                                @endforeach
                                @foreach ($deadlines as $dl)
                                    <button type="button" data-open-task="{{ $dl->id }}" class="block w-full rounded bg-red-50 px-2.5 py-1.5 text-left text-[13px] text-[#DC2626]">
                                        Hạn: {{ $dl->title }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    @php
                        $cursor = $cursor->addDay();
                    @endphp
                @endwhile
            </div>
        @else
            {{-- Day / Week / Agenda List --}}
            <div class="space-y-3">
                @php
                    $cursor = $rangeStart;
                @endphp
                @while ($cursor->toDateString() <= $rangeEnd->toDateString())
                    @php
                        $dStr = $cursor->toDateString();
                        $scheduled = $eventsByDate[$dStr]['scheduled'] ?? [];
                        $deadlines = $eventsByDate[$dStr]['deadlines'] ?? [];
                        $projected = $projectedRecurring[$dStr] ?? [];
                    @endphp
                    <section data-calendar-cell="{{ $dStr }}" class="rounded-[6px] border border-[#E2E8F0] bg-white p-3">
                        <div class="mb-2 flex items-center justify-between border-b border-[#E2E8F0] pb-1.5">
                            <a href="{{ route('daily-plan.index', ['date' => $dStr]) }}" class="text-[13.5px] font-semibold {{ $dStr === $todayDate ? 'text-[#2563EB]' : 'text-[#0F172A]' }}">
                                {{ ucfirst($cursor->locale('vi')->isoFormat('dddd')) }}, {{ $cursor->format('d/m/Y') }}
                            </a>
                            <span class="text-[12px] text-[#64748B]">{{ count($scheduled) }} việc</span>
                        </div>

                        @if ($scheduled === [] && $deadlines === [] && $projected === [])
                            <p class="text-[12.5px] text-[#94A3B8]">Không có công việc nào.</p>
                        @else
                            <div class="space-y-1.5">
                                @foreach ($scheduled as $t)
                                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-[5px] border border-[#E2E8F0] bg-[#F8FAFC] px-2.5 py-1.5">
                                        <button type="button" data-open-task="{{ $t->id }}" class="min-w-0 flex-1 text-left text-[13px] font-medium text-[#0F172A] cursor-pointer">
                                            @if ($t->scheduled_start_time)
                                                <span class="mr-1.5 text-[#2563EB]">{{ substr($t->scheduled_start_time, 0, 5) }}</span>
                                            @endif
                                            {{ $t->title }}
                                        </button>
                                        <form method="POST" action="{{ route('calendar.tasks.move', $t) }}" class="flex items-center gap-1">
                                            @csrf
                                            @method('PATCH')
                                            <input type="date" name="scheduled_date" value="{{ $dStr }}" onchange="this.form.submit()" class="h-7 rounded border border-[#E2E8F0] bg-white px-1.5 text-[11.5px]">
                                        </form>
                                    </div>
                                @endforeach

                                @foreach ($deadlines as $dl)
                                    <button type="button" data-open-task="{{ $dl->id }}" class="flex w-full items-center justify-between rounded-[5px] border border-red-200 bg-red-50 px-2.5 py-1.5 text-left text-[12.5px] text-[#DC2626] cursor-pointer">
                                        <span>Deadline: {{ $dl->title }}</span>
                                        <span>{{ \App\Support\DateTimeHelper::formatTime($dl->deadline) }}</span>
                                    </button>
                                @endforeach

                                @foreach ($projected as $rule)
                                    <div class="rounded-[5px] border border-dashed border-blue-200 bg-blue-50/40 px-2.5 py-1.5 text-[12.5px] text-[#2563EB]">
                                        ↻ Dự kiến định kỳ: {{ $rule->title }}
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </section>
                    @php
                        $cursor = $cursor->addDay();
                    @endphp
                @endwhile
            </div>
        @endif
    </div>

    @include('tasks._detail-drawer')
</x-app-layout>
