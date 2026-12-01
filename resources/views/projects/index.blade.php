@php
    $filterTabs = [
        '' => ['label' => 'Đang Hoạt Động', 'href' => route('projects.index')],
        'planning' => ['label' => 'Đang Lên Kế Hoạch', 'href' => route('projects.index', ['status' => 'planning'])],
        'in_progress' => ['label' => 'Đang Thực Hiện', 'href' => route('projects.index', ['status' => 'in_progress'])],
        'paused' => ['label' => 'Tạm Dừng', 'href' => route('projects.index', ['status' => 'paused'])],
        'completed' => ['label' => 'Hoàn Thành', 'href' => route('projects.index', ['status' => 'completed'])],
        'archived' => ['label' => 'Đã Lưu Trữ', 'href' => route('projects.index', ['status' => 'archived'])],
    ];
@endphp

<x-app-layout pageTitle="Quản Lý Dự Án" heading="Quản Lý Dự Án">
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-tabs :items="$filterTabs" :active="$statusFilter ?? ''" class="flex-1" />
            <x-button size="sm" data-open-overlay="project-create-modal">
                <x-icon name="plus" class="h-4 w-4" />
                <span>Tạo dự án</span>
            </x-button>
        </div>

        @if ($projects->isEmpty())
            <x-empty-state icon="folder"
                           title="Chưa có dự án nào"
                           description="Tạo dự án để gom nhóm các công việc và theo dõi tiến độ tổng thể.">
                <x-button size="sm" data-open-overlay="project-create-modal">Tạo dự án đầu tiên</x-button>
            </x-empty-state>
        @else
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($projects as $project)
                    @php
                        $total = (int) $project->tasks_count;
                        $done = (int) $project->completed_tasks_count;
                        $pct = $total > 0 ? (int) round(($done / $total) * 100) : 0;
                    @endphp
                    <a href="{{ route('projects.show', $project) }}"
                       class="flex flex-col justify-between rounded-[6px] border border-[#E2E8F0] bg-white p-4 transition-colors hover:border-[#CBD5E1] hover:bg-[#F8FAFC]">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex min-w-0 items-center gap-2">
                                    <span class="h-3 w-3 shrink-0 rounded-full" style="background-color: {{ $project->color }}"></span>
                                    <h2 class="truncate text-[14.5px] font-semibold text-[#0F172A]">{{ $project->name }}</h2>
                                </div>
                                <x-badge :variant="$project->status->badgeVariant()">{{ $project->status->label() }}</x-badge>
                            </div>

                            @if ($project->description)
                                <p class="mt-2 line-clamp-2 text-[12.5px] text-[#64748B]">{{ $project->description }}</p>
                            @endif
                        </div>

                        <div class="mt-4 space-y-1.5">
                            <div class="flex items-center justify-between text-[12px] text-[#64748B]">
                                <span>{{ $done }}/{{ $total }} công việc</span>
                                <span class="font-medium text-[#0F172A]">{{ $pct }}%</span>
                            </div>
                            <x-progress-bar :value="$pct" />
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    <x-modal id="project-create-modal" title="Tạo dự án mới" maxWidth="max-w-lg">
        <form method="POST" action="{{ route('projects.store') }}" class="space-y-3.5">
            @csrf
            <x-input label="Tên dự án" name="name" type="text" required placeholder="Ví dụ: Nâng cấp hệ thống..." />
            <x-textarea label="Mô tả" name="description" rows="2" />

            <div class="grid gap-3 sm:grid-cols-2">
                <x-select label="Trạng thái" name="status">
                    @foreach ($statuses as $st)
                        <option value="{{ $st->value }}" @selected($st === \App\Enums\ProjectStatus::InProgress)>{{ $st->label() }}</option>
                    @endforeach
                </x-select>

                <div class="space-y-1">
                    <label for="project-color" class="block text-[13px] font-medium text-[#0F172A]">Màu đại diện</label>
                    <input id="project-color" name="color" type="color" value="#2563EB" class="h-9 w-full cursor-pointer rounded-[6px] border border-[#E2E8F0] bg-white p-1">
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <x-input label="Ngày bắt đầu" name="start_date" type="date" />
                <x-input label="Ngày kết thúc dự kiến" name="target_end_date" type="date" />
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <x-button variant="secondary" data-close-overlay="project-create-modal">Hủy</x-button>
                <x-button type="submit">Tạo dự án</x-button>
            </div>
        </form>
    </x-modal>
</x-app-layout>
