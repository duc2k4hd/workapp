@props([
    'task',
    'compact' => false,
    'selectable' => true,
])

@php
    $isCompleted = $task->status === \App\Enums\TaskStatus::Completed;
    $isCancelled = $task->status === \App\Enums\TaskStatus::Cancelled;
    $isOverdue = $task->isOverdue();

    $priorityStyles = [
        'P1' => 'text-[#DC2626] bg-red-50 border-red-200',
        'P2' => 'text-[#D97706] bg-amber-50 border-amber-200',
        'P3' => 'text-[#2563EB] bg-blue-50 border-blue-200',
        'P4' => 'text-[#64748B] bg-[#F8FAFC] border-[#E2E8F0]',
    ];
@endphp

<div data-task-row="{{ $task->id }}"
     data-task-status="{{ $task->status->value }}"
     draggable="true"
     class="group flex items-center gap-2.5 border-b border-[#E2E8F0] bg-white px-3 transition-colors hover:bg-[#F8FAFC] {{ $compact ? 'min-h-[36px] py-1.5' : 'min-h-[42px] py-2' }}">
    @if ($selectable)
        <input type="checkbox"
               value="{{ $task->id }}"
               data-bulk-checkbox
               aria-label="Chọn công việc {{ $task->title }}"
               class="h-4 w-4 shrink-0 rounded-[4px] border-[#CBD5E1] text-[#2563EB] focus:ring-[#3B82F6]">
    @endif

    <button type="button"
            data-task-toggle="{{ $task->id }}"
            data-completed="{{ $isCompleted ? '1' : '0' }}"
            aria-label="{{ $isCompleted ? 'Mở lại công việc' : 'Hoàn thành công việc' }}"
            class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full border transition-colors cursor-pointer {{ $isCompleted ? 'border-[#16A34A] bg-[#16A34A] text-white' : 'border-[#CBD5E1] bg-white text-transparent hover:border-[#2563EB]' }}">
        <x-icon name="check" class="h-3 w-3" />
    </button>

    <button type="button"
            data-open-task="{{ $task->id }}"
            class="min-w-0 flex-1 text-left cursor-pointer">
        <div class="flex flex-wrap items-center gap-1.5">
            @if ($task->is_pinned)
                <x-icon name="pin" class="h-3.5 w-3.5 shrink-0 text-[#D97706]" />
            @endif
            <span data-task-title class="truncate text-[13.5px] font-medium {{ $isCompleted || $isCancelled ? 'line-through text-[#64748B]' : 'text-[#0F172A]' }}">
                {{ $task->title }}
            </span>

            @if ($task->rollover_count > 0)
                <span class="rounded-[4px] bg-amber-50 px-1.5 py-0.5 text-[11px] font-medium text-[#D97706]">
                    Chuyển {{ $task->rollover_count }}x
                </span>
            @endif
        </div>

        @if (! $compact)
            <div class="mt-0.5 flex flex-wrap items-center gap-2 text-[11.5px] text-[#64748B]">
                @if ($task->project)
                    <span class="inline-flex items-center gap-1">
                        <span class="h-2 w-2 rounded-full" style="background-color: {{ $task->project->color }}"></span>
                        <span>{{ $task->project->name }}</span>
                    </span>
                @endif

                @if ($task->scheduled_date)
                    <span class="inline-flex items-center gap-1">
                        <x-icon name="calendar" class="h-3 w-3" />
                        <span>{{ \App\Support\DateTimeHelper::formatDate($task->scheduled_date) }}</span>
                    </span>
                @else
                    <span>Inbox</span>
                @endif

                @if ($task->deadline)
                    <span class="inline-flex items-center gap-1 {{ $isOverdue ? 'font-medium text-[#DC2626]' : '' }}">
                        <x-icon name="clock" class="h-3 w-3" />
                        <span>Hạn {{ \App\Support\DateTimeHelper::formatDateTime($task->deadline) }}</span>
                    </span>
                @endif

                @if (($task->checklists_count ?? 0) > 0)
                    <span>Checklist {{ $task->completed_checklists_count ?? 0 }}/{{ $task->checklists_count }}</span>
                @endif

                @if (($task->subtasks_count ?? 0) > 0)
                    <span>Con {{ $task->completed_subtasks_count ?? 0 }}/{{ $task->subtasks_count }}</span>
                @endif

                @foreach ($task->tags as $tag)
                    <span class="rounded-[4px] border border-[#E2E8F0] bg-[#F8FAFC] px-1.5 py-0 text-[11px]" style="color: {{ $tag->color }}">
                        #{{ $tag->name }}
                    </span>
                @endforeach
            </div>
        @endif
    </button>

    <div class="flex shrink-0 items-center gap-1.5">
        <span class="rounded-[4px] border px-1.5 py-0.5 text-[11px] font-medium {{ $priorityStyles[$task->priority->value] ?? $priorityStyles['P3'] }}">
            {{ $task->priority->value }}
        </span>

        @if ($task->status !== \App\Enums\TaskStatus::Pending && $task->status !== \App\Enums\TaskStatus::Completed)
            <x-badge :variant="$task->status->colorToken()">
                {{ $task->status->label() }}
            </x-badge>
        @endif
    </div>
</div>
