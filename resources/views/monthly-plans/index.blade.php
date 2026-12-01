@php
    $monthItems = $plan?->items ?? collect();
    $rateDiff = ($stats['completion_rate'] !== null && $prevStats['completion_rate'] !== null)
        ? round($stats['completion_rate'] - $prevStats['completion_rate'], 1)
        : null;
@endphp

<x-app-layout pageTitle="Kế Hoạch Tháng" heading="Kế Hoạch Tháng">
    <div class="space-y-5">
        {{-- Month Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] pb-4">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('monthly-plan.index', ['year' => $prevYear, 'month' => $prevMonth]) }}"
                   class="inline-flex h-9 w-9 items-center justify-center rounded-[6px] border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC]"
                   aria-label="Tháng trước">
                    <x-icon name="chevron-left" class="h-4 w-4" />
                </a>

                <span class="text-[15px] font-semibold text-[#0F172A]">
                    Tháng {{ str_pad((string) $month, 2, '0', STR_PAD_LEFT) }}/{{ $year }}
                </span>

                <a href="{{ route('monthly-plan.index', ['year' => $nextYear, 'month' => $nextMonth]) }}"
                   class="inline-flex h-9 w-9 items-center justify-center rounded-[6px] border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC]"
                   aria-label="Tháng sau">
                    <x-icon name="chevron-right" class="h-4 w-4" />
                </a>

                @if ($plan === null)
                    <x-badge variant="neutral">Chưa lập kế hoạch tháng</x-badge>
                @else
                    <x-badge :variant="$plan->status->badgeVariant()">{{ $plan->status->label() }}</x-badge>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($plan === null)
                    <form method="POST" action="{{ route('monthly-plan.ensure') }}">
                        @csrf
                        <input type="hidden" name="year" value="{{ $year }}">
                        <input type="hidden" name="month" value="{{ $month }}">
                        <x-button type="submit" variant="secondary" size="sm">Tạo nháp tháng</x-button>
                    </form>
                @endif

                @if ($plan === null || $plan->status === \App\Enums\PlanStatus::Draft)
                    <form method="POST" action="{{ route('monthly-plan.confirm') }}">
                        @csrf
                        <input type="hidden" name="year" value="{{ $year }}">
                        <input type="hidden" name="month" value="{{ $month }}">
                        <x-button type="submit" size="sm">Xác nhận tháng</x-button>
                    </form>
                @endif

                @if ($plan !== null && $plan->status !== \App\Enums\PlanStatus::Closed)
                    <x-button variant="secondary" size="sm" data-open-overlay="monthly-close-modal">Tổng kết tháng</x-button>
                @endif
            </div>
        </div>

        {{-- Monthly Stats & Comparison --}}
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-3">
                <p class="text-[12px] text-[#64748B]">Công việc duy nhất trong tháng</p>
                <p class="mt-0.5 text-[16px] font-semibold text-[#0F172A]">{{ $stats['unique_total'] }}</p>
            </div>
            <div class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-3">
                <p class="text-[12px] text-[#64748B]">Đã hoàn thành / Chưa xong</p>
                <p class="mt-0.5 text-[16px] font-semibold text-[#0F172A]">
                    <span class="text-[#16A34A]">{{ $stats['completed_count'] }}</span> / {{ $stats['incomplete_count'] }}
                </p>
            </div>
            <div class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-3">
                <p class="text-[12px] text-[#64748B]">Tỷ lệ hoàn thành</p>
                <p class="mt-0.5 text-[16px] font-semibold text-[#0F172A]">
                    {{ $stats['completion_rate'] !== null ? $stats['completion_rate'].'%' : 'Chưa có dữ liệu' }}
                </p>
            </div>
            <div class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-3">
                <p class="text-[12px] text-[#64748B]">So với tháng {{ str_pad((string) $prevMonth, 2, '0', STR_PAD_LEFT) }}/{{ $prevYear }}</p>
                <p class="mt-0.5 text-[14px] font-semibold text-[#0F172A]">
                    @if ($prevStats['completion_rate'] === null)
                        Tháng trước chưa có dữ liệu
                    @elseif ($rateDiff !== null)
                        {{ $rateDiff >= 0 ? '+'.$rateDiff : $rateDiff }}% ({{ $prevStats['completion_rate'] }}%)
                    @else
                        Chưa có dữ liệu tháng này
                    @endif
                </p>
            </div>
        </div>

        <div class="grid gap-5 lg:grid-cols-3">
            <div class="space-y-4 lg:col-span-2">
                @if ($plan !== null)
                    <form method="POST" action="{{ route('monthly-plan.update', $plan) }}" class="space-y-3 rounded-[6px] border border-[#E2E8F0] bg-white p-4">
                        @csrf
                        @method('PUT')
                        <x-input label="Mục tiêu trọng tâm của tháng" name="main_goal" type="text" :value="$plan->main_goal" />
                        <x-textarea label="Ghi chú tháng" name="note" rows="2">{{ $plan->note }}</x-textarea>
                        <div class="flex justify-end">
                            <x-button type="submit" variant="secondary" size="sm">Lưu mục tiêu tháng</x-button>
                        </div>
                    </form>
                @endif

                <form method="POST" action="{{ route('monthly-plan.tasks.add') }}" class="flex flex-wrap items-end gap-2 rounded-[6px] border border-[#E2E8F0] bg-white p-3">
                    @csrf
                    <input type="hidden" name="year" value="{{ $year }}">
                    <input type="hidden" name="month" value="{{ $month }}">
                    <div class="min-w-[200px] flex-1">
                        <x-input label="Thêm công việc lớn trong tháng" name="title" type="text" required placeholder="Ví dụ: Hoàn tất quyết toán..." />
                    </div>
                    <div class="w-36">
                        <x-select label="Tuần dự kiến" name="target_week_number">
                            <option value="">Chưa chia tuần</option>
                            @for ($w = 1; $w <= 5; $w++)
                                <option value="{{ $w }}">Tuần {{ $w }}</option>
                            @endfor
                        </x-select>
                    </div>
                    <x-button type="submit" size="md">Thêm</x-button>
                </form>

                @if ($monthItems->isEmpty())
                    <x-empty-state icon="calendar" title="Chưa có công việc trong kế hoạch tháng" description="Thêm công việc mới ở trên hoặc chọn từ danh sách bên phải." />
                @else
                    <div class="overflow-hidden rounded-[6px] border border-[#E2E8F0] bg-white">
                        @foreach ($monthItems as $item)
                            @if ($item->task)
                                <div class="flex items-center justify-between border-b border-[#E2E8F0] last:border-b-0">
                                    <div class="min-w-0 flex-1">
                                        <x-task-row :task="$item->task" :selectable="false" />
                                    </div>
                                    <div class="flex shrink-0 items-center gap-2 px-2">
                                        @if ($item->target_week_number)
                                            <x-badge variant="neutral">Tuần {{ $item->target_week_number }}</x-badge>
                                        @endif
                                        <form method="POST" action="{{ route('monthly-plan.tasks.remove', [$plan, $item->task]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <x-icon-button type="submit" label="Gỡ khỏi kế hoạch tháng" size="sm">
                                                <x-icon name="x" class="h-4 w-4" />
                                            </x-icon-button>
                                        </form>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>

            <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-3.5">
                <h2 class="mb-2.5 text-[13.5px] font-semibold text-[#0F172A]">Chọn công việc có sẵn ({{ $candidates->count() }})</h2>
                @if ($candidates->isEmpty())
                    <p class="text-[12.5px] text-[#64748B]">Không còn công việc khả dụng.</p>
                @else
                    <div class="max-h-96 space-y-1.5 overflow-y-auto">
                        @foreach ($candidates as $candidate)
                            <form method="POST" action="{{ route('monthly-plan.tasks.add') }}" class="flex items-center justify-between gap-2 rounded-[5px] border border-[#E2E8F0] px-2.5 py-1.5 text-[12.5px]">
                                @csrf
                                <input type="hidden" name="year" value="{{ $year }}">
                                <input type="hidden" name="month" value="{{ $month }}">
                                <input type="hidden" name="task_id" value="{{ $candidate->id }}">
                                <span class="min-w-0 flex-1 truncate">{{ $candidate->title }}</span>
                                <x-button type="submit" variant="secondary" size="sm">Đưa vào</x-button>
                            </form>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>

    @if ($plan !== null)
        <x-modal id="monthly-close-modal" title="Tổng kết Tháng {{ str_pad((string) $month, 2, '0', STR_PAD_LEFT) }}/{{ $year }}" maxWidth="max-w-lg">
            <form method="POST" action="{{ route('monthly-plan.close', $plan) }}" class="space-y-4">
                @csrf
                <x-textarea label="Tổng kết & bài học trong tháng" name="closing_summary" rows="3">{{ $plan->closing_summary }}</x-textarea>
                <div class="flex justify-end gap-2">
                    <x-button variant="secondary" data-close-overlay="monthly-close-modal">Hủy</x-button>
                    <x-button type="submit">Chốt tổng kết tháng</x-button>
                </div>
            </form>
        </x-modal>
    @endif

    @include('tasks._detail-drawer')
</x-app-layout>
