@php
    $scopeTabs = [
        'all' => ['label' => 'Tất Cả', 'href' => route('tasks.index', ['scope' => 'all', 'view' => $viewMode])],
        'today' => ['label' => 'Hôm Nay', 'href' => route('tasks.index', ['scope' => 'today', 'view' => $viewMode])],
        'tomorrow' => ['label' => 'Ngày Mai', 'href' => route('tasks.index', ['scope' => 'tomorrow', 'view' => $viewMode])],
        'week' => ['label' => 'Tuần Này', 'href' => route('tasks.index', ['scope' => 'week', 'view' => $viewMode])],
        'inbox' => ['label' => 'Inbox', 'href' => route('tasks.index', ['scope' => 'inbox', 'view' => $viewMode])],
        'overdue' => ['label' => 'Quá Hạn', 'href' => route('tasks.index', ['scope' => 'overdue', 'view' => $viewMode])],
        'completed' => ['label' => 'Đã Xong', 'href' => route('tasks.index', ['scope' => 'completed', 'view' => $viewMode])],
        'archived' => ['label' => 'Lưu Trữ', 'href' => route('tasks.index', ['scope' => 'archived', 'view' => $viewMode])],
    ];

    $groupedTasks = match ($groupBy) {
        'status' => $tasks->getCollection()->groupBy(fn ($t) => $t->status->label()),
        'priority' => $tasks->getCollection()->groupBy(fn ($t) => $t->priority->value.' — '.$t->priority->label()),
        'project' => $tasks->getCollection()->groupBy(fn ($t) => $t->project?->name ?? 'Không thuộc dự án'),
        'date' => $tasks->getCollection()->groupBy(fn ($t) => $t->scheduled_date ? \App\Support\DateTimeHelper::formatDate($t->scheduled_date) : 'Chưa lên lịch (Inbox)'),
        default => collect(['all' => $tasks->getCollection()]),
    };
@endphp

<x-app-layout :pageTitle="$pageHeading" :heading="$pageHeading">
    <div class="space-y-4">
        {{-- Scope Tabs --}}
        <x-tabs :items="$scopeTabs" :active="$scope" />

        {{-- Toolbar: Inline Quick Add + Filters + View Switcher --}}
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <form method="POST" action="{{ route('tasks.store') }}" class="flex flex-1 items-center gap-2">
                @csrf
                @if ($scope === 'today')
                    <input type="hidden" name="scheduled_date" value="{{ $todayDate }}">
                @elseif ($scope === 'tomorrow')
                    <input type="hidden" name="scheduled_date" value="{{ $tomorrowDate }}">
                @endif
                <input type="text"
                       name="title"
                       required
                       placeholder="Thêm nhanh công việc mới rồi nhấn Enter..."
                       class="h-9 min-w-0 flex-1 rounded-[6px] border border-[#E2E8F0] bg-white px-3 text-[13.5px] focus:border-[#2563EB] focus:outline-none">
                <x-button type="submit" size="md">
                    <x-icon name="plus" class="h-4 w-4" />
                    <span>Thêm</span>
                </x-button>
            </form>

            {{-- View Mode Switcher --}}
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach (['list' => ['label' => 'Danh sách', 'icon' => 'list'], 'compact' => ['label' => 'Gọn', 'icon' => 'menu'], 'kanban' => ['label' => 'Kanban', 'icon' => 'columns-3']] as $mode => $meta)
                    <a href="{{ route('tasks.index', array_merge(request()->query(), ['view' => $mode])) }}"
                       class="inline-flex h-8 items-center gap-1.5 rounded-[5px] border px-2.5 text-[12.5px] font-medium {{ $viewMode === $mode ? 'border-[#2563EB] bg-blue-50 text-[#2563EB]' : 'border-[#E2E8F0] bg-white text-[#64748B] hover:text-[#0F172A]' }}">
                        <x-icon :name="$meta['icon']" class="h-3.5 w-3.5" />
                        <span>{{ $meta['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('tasks.index') }}" class="flex flex-wrap items-center gap-2 rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-2.5">
            <input type="hidden" name="scope" value="{{ $scope }}">
            <input type="hidden" name="view" value="{{ $viewMode }}">

            <input type="search"
                   name="q"
                   value="{{ request('q') }}"
                   placeholder="Tìm tiêu đề, mô tả..."
                   class="h-8 w-full rounded-[5px] border border-[#E2E8F0] bg-white px-2.5 text-[13px] sm:w-48">

            <select name="priority" class="h-8 rounded-[5px] border border-[#E2E8F0] bg-white px-2 text-[12.5px]">
                <option value="">Tất cả ưu tiên</option>
                @foreach ($priorities as $pr)
                    <option value="{{ $pr->value }}" @selected(request('priority') === $pr->value)>{{ $pr->value }} — {{ $pr->label() }}</option>
                @endforeach
            </select>

            <select name="project_id" class="h-8 rounded-[5px] border border-[#E2E8F0] bg-white px-2 text-[12.5px]">
                <option value="">Tất cả dự án</option>
                @foreach ($projects as $proj)
                    <option value="{{ $proj->id }}" @selected((int) request('project_id') === $proj->id)>{{ $proj->name }}</option>
                @endforeach
            </select>

            <select name="tag_id" class="h-8 rounded-[5px] border border-[#E2E8F0] bg-white px-2 text-[12.5px]">
                <option value="">Tất cả nhãn</option>
                @foreach ($tags as $tag)
                    <option value="{{ $tag->id }}" @selected((int) request('tag_id') === $tag->id)>#{{ $tag->name }}</option>
                @endforeach
            </select>

            <select name="group" class="h-8 rounded-[5px] border border-[#E2E8F0] bg-white px-2 text-[12.5px]">
                <option value="none" @selected($groupBy === 'none')>Không nhóm</option>
                <option value="date" @selected($groupBy === 'date')>Nhóm theo ngày</option>
                <option value="status" @selected($groupBy === 'status')>Nhóm theo trạng thái</option>
                <option value="priority" @selected($groupBy === 'priority')>Nhóm theo ưu tiên</option>
                <option value="project" @selected($groupBy === 'project')>Nhóm theo dự án</option>
            </select>

            <x-button type="submit" variant="secondary" size="sm">Lọc</x-button>

            @if (request()->hasAny(['q', 'priority', 'project_id', 'tag_id', 'status', 'date_from', 'date_to']) || $groupBy !== 'none')
                <a href="{{ route('tasks.index', ['scope' => $scope, 'view' => $viewMode]) }}"
                   class="text-[12.5px] font-medium text-[#64748B] hover:text-[#0F172A]">
                    Xóa lọc
                </a>
            @endif
        </form>

        {{-- Saved Filters --}}
        <div class="flex flex-wrap items-center justify-between gap-2 text-[12px]">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="font-medium text-[#64748B]">Bộ lọc đã lưu:</span>
                @forelse ($savedFilters ?? [] as $savedFilter)
                    <div class="inline-flex items-center overflow-hidden rounded-full border border-[#E2E8F0] bg-white">
                        <a href="{{ route('tasks.index', $savedFilter->criteria ?? []) }}"
                           class="px-2.5 py-0.5 font-medium text-[#0F172A] hover:bg-[#F8FAFC] hover:text-[#2563EB]">
                            {{ $savedFilter->name }}
                        </a>
                        <form method="POST" action="{{ route('saved-filters.destroy', $savedFilter) }}" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    aria-label="Xóa bộ lọc {{ $savedFilter->name }}"
                                    class="border-l border-[#E2E8F0] px-1.5 py-0.5 text-[#94A3B8] hover:text-[#DC2626] cursor-pointer">
                                ×
                            </button>
                        </form>
                    </div>
                @empty
                    <span class="text-[#94A3B8]">Chưa có bộ lọc nào</span>
                @endforelse
            </div>

            <form method="POST" action="{{ route('saved-filters.store') }}" class="flex items-center gap-1.5">
                @csrf
                @foreach (['scope' => $scope, 'view' => $viewMode, 'q' => request('q'), 'priority' => request('priority'), 'project_id' => request('project_id'), 'tag_id' => request('tag_id'), 'group' => $groupBy] as $cKey => $cVal)
                    @if ($cVal !== null && $cVal !== '')
                        <input type="hidden" name="criteria[{{ $cKey }}]" value="{{ $cVal }}">
                    @endif
                @endforeach
                <input type="text"
                       name="name"
                       required
                       placeholder="Lưu bộ lọc hiện tại..."
                       class="h-7 w-40 rounded-[5px] border border-[#E2E8F0] bg-white px-2 text-[12px] focus:border-[#2563EB] focus:outline-none">
                <x-button type="submit" variant="secondary" size="sm">Lưu</x-button>
            </form>
        </div>

        {{-- Bulk Action Bar (hiện khi chọn >= 1 task) --}}
        <form id="bulk-actions-bar"
              method="POST"
              action="{{ route('tasks.bulk') }}"
              class="hidden flex-wrap items-center justify-between gap-2 rounded-[6px] border border-blue-200 bg-blue-50/70 px-3 py-2 text-[13px]">
            @csrf
            <div id="bulk-hidden-ids"></div>
            <span class="font-medium text-[#0F172A]">Đã chọn <span id="bulk-selected-count">0</span> công việc</span>

            <div class="flex flex-wrap items-center gap-2">
                <select name="action" id="bulk-action-select" class="h-8 rounded-[5px] border border-[#E2E8F0] bg-white px-2 text-[12.5px]" required>
                    <option value="">Chọn thao tác...</option>
                    <option value="complete">Đánh dấu hoàn thành</option>
                    <option value="reopen">Mở lại</option>
                    <option value="move_date">Chuyển ngày thực hiện</option>
                    <option value="set_priority">Đổi mức độ ưu tiên</option>
                    <option value="move_project">Chuyển sang dự án</option>
                    <option value="archive">Lưu trữ</option>
                    <option value="delete">Xóa mềm</option>
                </select>

                <input type="date" name="scheduled_date" id="bulk-scheduled-date" class="hidden h-8 rounded-[5px] border border-[#E2E8F0] bg-white px-2 text-[12.5px]">

                <select name="priority" id="bulk-priority" class="hidden h-8 rounded-[5px] border border-[#E2E8F0] bg-white px-2 text-[12.5px]">
                    @foreach ($priorities as $pr)
                        <option value="{{ $pr->value }}">{{ $pr->value }} — {{ $pr->label() }}</option>
                    @endforeach
                </select>

                <select name="project_id" id="bulk-project-id" class="hidden h-8 rounded-[5px] border border-[#E2E8F0] bg-white px-2 text-[12.5px]">
                    <option value="">Không thuộc dự án</option>
                    @foreach ($projects as $proj)
                        <option value="{{ $proj->id }}">{{ $proj->name }}</option>
                    @endforeach
                </select>

                <x-button type="submit" size="sm">Áp dụng</x-button>
            </div>
        </form>

        {{-- Task Views --}}
        @if ($tasks->isEmpty())
            <x-empty-state icon="check-square"
                           title="Chưa có công việc nào trong mục này"
                           description="Hãy thêm công việc mới ở ô phía trên hoặc thay đổi bộ lọc." />
        @elseif ($viewMode === 'kanban')
            <div class="grid gap-3 overflow-x-auto pb-2 md:grid-cols-2 xl:grid-cols-5">
                @foreach ($statuses as $columnStatus)
                    @php
                        $columnTasks = $tasks->getCollection()->where('status', $columnStatus);
                    @endphp
                    <div data-kanban-column="{{ $columnStatus->value }}"
                         class="flex min-w-[240px] flex-col rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-2.5">
                        <div class="mb-2 flex items-center justify-between px-1">
                            <span class="text-[13px] font-semibold text-[#0F172A]">{{ $columnStatus->label() }}</span>
                            <x-badge variant="neutral">{{ $columnTasks->count() }}</x-badge>
                        </div>

                        <div class="flex-1 space-y-2">
                            @foreach ($columnTasks as $task)
                                <div data-kanban-card="{{ $task->id }}"
                                     draggable="true"
                                     class="rounded-[6px] border border-[#E2E8F0] bg-white p-2.5 shadow-2xs">
                                    <button type="button" data-open-task="{{ $task->id }}" class="w-full text-left cursor-pointer">
                                        <p class="text-[13px] font-medium text-[#0F172A] {{ $task->status === \App\Enums\TaskStatus::Completed ? 'line-through text-[#64748B]' : '' }}">
                                            {{ $task->title }}
                                        </p>
                                    </button>
                                    <div class="mt-2 flex items-center justify-between gap-2 text-[11.5px] text-[#64748B]">
                                        <span>{{ $task->priority->value }}</span>
                                        <select data-kanban-status-select="{{ $task->id }}"
                                                aria-label="Đổi trạng thái"
                                                class="rounded border border-[#E2E8F0] bg-[#F8FAFC] px-1.5 py-0.5 text-[11px] text-[#0F172A]">
                                            @foreach ($statuses as $opt)
                                                <option value="{{ $opt->value }}" @selected($task->status === $opt)>{{ $opt->label() }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="space-y-4">
                @foreach ($groupedTasks as $groupLabel => $items)
                    <div class="overflow-hidden rounded-[6px] border border-[#E2E8F0] bg-white">
                        @if ($groupBy !== 'none')
                            <div class="flex items-center justify-between border-b border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2">
                                <span class="text-[12.5px] font-semibold text-[#0F172A]">{{ $groupLabel }}</span>
                                <span class="text-[12px] text-[#64748B]">{{ $items->count() }} việc</span>
                            </div>
                        @endif

                        <div data-task-list>
                            @foreach ($items as $task)
                                <x-task-row :task="$task" :compact="$viewMode === 'compact'" />
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($tasks->hasPages())
                <div class="pt-2">
                    {{ $tasks->links() }}
                </div>
            @endif
        @endif

        {{-- Quick Tag Management --}}
        <section class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="text-[12.5px] font-medium text-[#64748B]">Nhãn hiện có:</span>
                    @forelse ($tags as $tag)
                        <span class="inline-flex items-center gap-1 rounded-[4px] border border-[#E2E8F0] bg-white px-2 py-0.5 text-[12px]" style="color: {{ $tag->color }}">
                            <span>#{{ $tag->name }}</span>
                            <form method="POST" action="{{ route('tags.destroy', $tag) }}" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" aria-label="Xóa nhãn {{ $tag->name }}" class="ml-0.5 text-[#94A3B8] hover:text-[#DC2626] cursor-pointer">×</button>
                            </form>
                        </span>
                    @empty
                        <span class="text-[12px] text-[#64748B]">Chưa có nhãn nào.</span>
                    @endforelse
                </div>

                <form method="POST" action="{{ route('tags.store') }}" class="flex items-center gap-1.5">
                    @csrf
                    <input type="text" name="name" required placeholder="Tên nhãn mới..." class="h-8 w-36 rounded-[5px] border border-[#E2E8F0] bg-white px-2 text-[12.5px]">
                    <input type="color" name="color" value="#2563EB" aria-label="Màu nhãn" class="h-8 w-8 cursor-pointer rounded border border-[#E2E8F0] bg-white p-0.5">
                    <x-button type="submit" variant="secondary" size="sm">Tạo nhãn</x-button>
                </form>
            </div>
        </section>
    </div>

    @include('tasks._detail-drawer')
</x-app-layout>
