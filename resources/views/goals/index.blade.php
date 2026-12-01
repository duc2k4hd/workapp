@php
    $horizonTabs = [
        '' => ['label' => 'Tất Cả', 'href' => route('goals.index')],
    ];
    foreach ($horizons as $h) {
        $horizonTabs[$h->value] = ['label' => $h->label(), 'href' => route('goals.index', ['horizon' => $h->value])];
    }
@endphp

<x-app-layout pageTitle="Quản Lý Mục Tiêu" heading="Quản Lý Mục Tiêu">
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-tabs :items="$horizonTabs" :active="$horizonFilter ?? ''" class="flex-1" />
            <x-button size="sm" data-open-overlay="goal-create-modal">
                <x-icon name="plus" class="h-4 w-4" />
                <span>Tạo mục tiêu</span>
            </x-button>
        </div>

        @if ($goals->isEmpty())
            <x-empty-state icon="flag"
                           title="Chưa có mục tiêu nào"
                           description="Thiết lập mục tiêu ngày, tuần, tháng, quý, năm hoặc dài hạn và gắn công việc thực tế.">
                <x-button size="sm" data-open-overlay="goal-create-modal">Tạo mục tiêu đầu tiên</x-button>
            </x-empty-state>
        @else
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($goals as $goal)
                    @php
                        $pct = $goal->progressPercent();
                    @endphp
                    <a href="{{ route('goals.show', $goal) }}"
                       class="flex flex-col justify-between rounded-[6px] border border-[#E2E8F0] bg-white p-4 transition-colors hover:border-[#CBD5E1] hover:bg-[#F8FAFC]">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <span class="text-[11.5px] font-medium text-[#2563EB]">{{ $goal->horizon->label() }}</span>
                                <x-badge :variant="$goal->status->badgeVariant()">{{ $goal->status->label() }}</x-badge>
                            </div>
                            <h2 class="mt-1 text-[14.5px] font-semibold text-[#0F172A]">{{ $goal->title }}</h2>
                            @if ($goal->deadline)
                                <p class="mt-1 text-[12px] text-[#64748B]">Hạn: {{ \App\Support\DateTimeHelper::formatDate($goal->deadline) }}</p>
                            @endif
                        </div>

                        <div class="mt-4 space-y-1.5">
                            <div class="flex items-center justify-between text-[12px]">
                                <span class="text-[#64748B]">{{ $goal->progress_mode->label() }}</span>
                                <span class="font-semibold text-[#0F172A]">{{ $pct }}%</span>
                            </div>
                            <x-progress-bar :value="$pct" />
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    <x-modal id="goal-create-modal" title="Tạo mục tiêu mới" maxWidth="max-w-lg">
        <form method="POST" action="{{ route('goals.store') }}" class="space-y-3.5">
            @csrf
            <x-input label="Tên mục tiêu" name="title" type="text" required placeholder="Ví dụ: Đọc xong 12 cuốn sách chuyên môn" />

            <div class="grid gap-3 sm:grid-cols-2">
                <x-select label="Tầm nhìn" name="horizon">
                    @foreach ($horizons as $h)
                        <option value="{{ $h->value }}" @selected($h === \App\Enums\GoalHorizon::Monthly)>{{ $h->label() }}</option>
                    @endforeach
                </x-select>

                <x-select label="Phương pháp tính tiến độ" name="progress_mode">
                    @foreach ($progressModes as $pm)
                        <option value="{{ $pm->value }}">{{ $pm->label() }}</option>
                    @endforeach
                </x-select>
            </div>

            <div class="grid gap-3 sm:grid-cols-3">
                <x-input label="Mục tiêu định lượng" name="target_value" type="number" step="0.01" placeholder="Ví dụ: 12" />
                <x-input label="Hiện tại" name="current_value" type="number" step="0.01" value="0" />
                <x-input label="Đơn vị" name="unit" type="text" placeholder="cuốn, giờ, km..." />
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <x-input label="Ngày bắt đầu" name="start_date" type="date" />
                <x-input label="Deadline" name="deadline" type="date" />
            </div>

            <x-textarea label="Lý do & tiêu chí thành công" name="reason" rows="2" />

            <div class="flex justify-end gap-2 pt-2">
                <x-button variant="secondary" data-close-overlay="goal-create-modal">Hủy</x-button>
                <x-button type="submit">Tạo mục tiêu</x-button>
            </div>
        </form>
    </x-modal>
</x-app-layout>
