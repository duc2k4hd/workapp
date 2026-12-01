@php
    $projectTabs = [
        'tasks' => ['label' => 'Danh sách công việc', 'icon' => 'list', 'href' => route('projects.show', ['project' => $project, 'tab' => 'tasks'])],
        'kanban' => ['label' => 'Kanban', 'icon' => 'columns-3', 'href' => route('projects.show', ['project' => $project, 'tab' => 'kanban'])],
        'overview' => ['label' => 'Thông tin & Chỉnh sửa', 'icon' => 'settings', 'href' => route('projects.show', ['project' => $project, 'tab' => 'overview'])],
    ];
    $statuses = $taskStatuses;
    $priorities = $taskPriorities;
@endphp

<x-app-layout :pageTitle="$project->name" :heading="$project->name">
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] pb-3">
            <div class="flex items-center gap-2.5">
                <span class="h-3.5 w-3.5 rounded-full" style="background-color: {{ $project->color }}"></span>
                <x-badge :variant="$project->status->badgeVariant()">{{ $project->status->label() }}</x-badge>
                <span class="text-[12.5px] text-[#64748B]">Tiến độ: {{ $completedCount }}/{{ $totalValid }} việc ({{ $progressPercent }}%)</span>
            </div>

            <div class="flex items-center gap-2">
                <form method="POST" action="{{ route('projects.archive', $project) }}">
                    @csrf
                    <x-button type="submit" variant="secondary" size="sm">
                        <x-icon name="archive" class="h-3.5 w-3.5" />
                        <span>Lưu trữ</span>
                    </x-button>
                </form>

                <form method="POST"
                      action="{{ route('projects.destroy', $project) }}"
                      data-confirm="Dự án sẽ được chuyển vào thùng rác. Các công việc liên kết vẫn được giữ nguyên."
                      data-confirm-title="Xóa mềm dự án">
                    @csrf
                    @method('DELETE')
                    <x-button type="submit" variant="danger" size="sm">
                        <x-icon name="trash-2" class="h-3.5 w-3.5" />
                        <span>Xóa dự án</span>
                    </x-button>
                </form>
            </div>
        </div>

        <x-tabs :items="$projectTabs" :active="$tab" />

        @if ($tab === 'overview')
            <section class="max-w-2xl rounded-[6px] border border-[#E2E8F0] bg-white p-4">
                <form method="POST" action="{{ route('projects.update', $project) }}" class="space-y-3.5">
                    @csrf
                    @method('PUT')
                    <x-input label="Tên dự án" name="name" type="text" :value="old('name', $project->name)" required />
                    <x-textarea label="Mô tả" name="description" rows="3">{{ old('description', $project->description) }}</x-textarea>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <x-select label="Trạng thái" name="status">
                            @foreach ($projectStatuses as $st)
                                <option value="{{ $st->value }}" @selected(old('status', $project->status->value) === $st->value)>{{ $st->label() }}</option>
                            @endforeach
                        </x-select>
                        <div class="space-y-1">
                            <label for="edit-project-color" class="block text-[13px] font-medium text-[#0F172A]">Màu đại diện</label>
                            <input id="edit-project-color" name="color" type="color" value="{{ old('color', $project->color) }}" class="h-9 w-full cursor-pointer rounded-[6px] border border-[#E2E8F0] bg-white p-1">
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <x-input label="Ngày bắt đầu" name="start_date" type="date" :value="old('start_date', $project->start_date?->toDateString())" />
                        <x-input label="Ngày kết thúc dự kiến" name="target_end_date" type="date" :value="old('target_end_date', $project->target_end_date?->toDateString())" />
                    </div>

                    <x-textarea label="Ghi chú dự án" name="notes" rows="3">{{ old('notes', $project->notes) }}</x-textarea>

                    <div class="flex justify-end">
                        <x-button type="submit">Lưu thay đổi</x-button>
                    </div>
                </form>
            </section>
        @elseif ($tab === 'kanban')
            <div class="grid gap-3 overflow-x-auto pb-2 md:grid-cols-2 xl:grid-cols-5">
                @foreach ($taskStatuses as $columnStatus)
                    @php
                        $columnTasks = $tasks->where('status', $columnStatus);
                    @endphp
                    <div data-kanban-column="{{ $columnStatus->value }}"
                         class="flex min-w-[240px] flex-col rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-2.5">
                        <div class="mb-2 flex items-center justify-between px-1">
                            <span class="text-[13px] font-semibold text-[#0F172A]">{{ $columnStatus->label() }}</span>
                            <x-badge variant="neutral">{{ $columnTasks->count() }}</x-badge>
                        </div>
                        <div class="flex-1 space-y-2">
                            @foreach ($columnTasks as $task)
                                <div data-kanban-card="{{ $task->id }}" draggable="true" class="rounded-[6px] border border-[#E2E8F0] bg-white p-2.5">
                                    <button type="button" data-open-task="{{ $task->id }}" class="w-full text-left cursor-pointer">
                                        <p class="text-[13px] font-medium text-[#0F172A]">{{ $task->title }}</p>
                                    </button>
                                    <div class="mt-2 flex items-center justify-between text-[11.5px] text-[#64748B]">
                                        <span>{{ $task->priority->value }}</span>
                                        <select data-kanban-status-select="{{ $task->id }}" class="rounded border border-[#E2E8F0] bg-[#F8FAFC] px-1.5 py-0.5 text-[11px]">
                                            @foreach ($taskStatuses as $opt)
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
            <form method="POST" action="{{ route('tasks.store') }}" class="flex items-center gap-2">
                @csrf
                <input type="hidden" name="project_id" value="{{ $project->id }}">
                <input type="text"
                       name="title"
                       required
                       placeholder="Thêm nhanh công việc vào dự án này..."
                       class="h-9 min-w-0 flex-1 rounded-[6px] border border-[#E2E8F0] bg-white px-3 text-[13.5px] focus:border-[#2563EB] focus:outline-none">
                <x-button type="submit">Thêm việc</x-button>
            </form>

            @if ($tasks->isEmpty())
                <x-empty-state icon="check-square" title="Dự án chưa có công việc nào" description="Thêm công việc mới ở ô phía trên." />
            @else
                <div class="overflow-hidden rounded-[6px] border border-[#E2E8F0] bg-white">
                    @foreach ($tasks as $task)
                        <x-task-row :task="$task" :selectable="false" />
                    @endforeach
                </div>
            @endif
        @endif
    </div>

    @include('tasks._detail-drawer')
</x-app-layout>
