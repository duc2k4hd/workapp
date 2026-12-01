<x-app-layout pageTitle="Thùng Rác" heading="Thùng Rác">
    <div class="space-y-5">
        <div class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] px-3.5 py-2.5 text-[13px] text-[#64748B]">
            Dữ liệu đã xóa mềm được lưu giữ mặc định <strong class="text-[#0F172A]">{{ $retentionDays }} ngày</strong> trước khi dọn vĩnh viễn (có thể thay đổi trong Cài Đặt).
        </div>

        <section class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-[15px] font-semibold text-[#0F172A]">Công việc đã xóa ({{ $trashedTasks->total() }})</h2>

                @if ($trashedTasks->isNotEmpty())
                    <form method="POST" action="{{ route('trash.tasks.bulk-restore') }}" id="trash-bulk-restore-form">
                        @csrf
                        @foreach ($trashedTasks as $t)
                            <input type="hidden" name="task_ids[]" value="{{ $t->id }}">
                        @endforeach
                        <x-button type="submit" variant="secondary" size="sm">
                            <x-icon name="rotate-ccw" class="h-3.5 w-3.5" />
                            <span>Khôi phục trang này</span>
                        </x-button>
                    </form>
                @endif
            </div>

            @if ($trashedTasks->isEmpty())
                <x-empty-state icon="trash-2" title="Thùng rác công việc trống" description="Không có công việc nào đang chờ xóa." />
            @else
                <div class="divide-y divide-[#E2E8F0] rounded-[6px] border border-[#E2E8F0] bg-white">
                    @foreach ($trashedTasks as $task)
                        <div class="flex flex-wrap items-center justify-between gap-3 px-3.5 py-2.5">
                            <div class="min-w-0 space-y-0.5">
                                <p class="truncate text-[13.5px] font-medium text-[#0F172A]">{{ $task->title }}</p>
                                <p class="text-[12px] text-[#64748B]">
                                    Xóa lúc {{ \App\Support\DateTimeHelper::formatDateTime($task->deleted_at) }}
                                    @if ($task->project) · Dự án: {{ $task->project->name }} @endif
                                </p>
                            </div>

                            <div class="flex items-center gap-2">
                                <form method="POST" action="{{ route('trash.tasks.restore', $task->id) }}">
                                    @csrf
                                    <x-button type="submit" variant="secondary" size="sm">Khôi phục</x-button>
                                </form>

                                <form method="POST"
                                      action="{{ route('trash.tasks.force-delete', $task->id) }}"
                                      data-confirm="Công việc này sẽ bị xóa vĩnh viễn và không thể khôi phục."
                                      data-confirm-title="Xóa vĩnh viễn công việc">
                                    @csrf
                                    @method('DELETE')
                                    <x-button type="submit" variant="danger" size="sm">Xóa vĩnh viễn</x-button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($trashedTasks->hasPages())
                    <div>{{ $trashedTasks->links() }}</div>
                @endif
            @endif
        </section>

        @if ($trashedProjects->isNotEmpty())
            <section class="space-y-3">
                <h2 class="text-[15px] font-semibold text-[#0F172A]">Dự án đã xóa ({{ $trashedProjects->count() }})</h2>
                <div class="divide-y divide-[#E2E8F0] rounded-[6px] border border-[#E2E8F0] bg-white">
                    @foreach ($trashedProjects as $project)
                        <div class="flex flex-wrap items-center justify-between gap-3 px-3.5 py-2.5">
                            <div class="min-w-0">
                                <p class="truncate text-[13.5px] font-medium text-[#0F172A]">{{ $project->name }}</p>
                                <p class="text-[12px] text-[#64748B]">Xóa lúc {{ \App\Support\DateTimeHelper::formatDateTime($project->deleted_at) }}</p>
                            </div>

                            <div class="flex items-center gap-2">
                                <form method="POST" action="{{ route('trash.projects.restore', $project->id) }}">
                                    @csrf
                                    <x-button type="submit" variant="secondary" size="sm">Khôi phục</x-button>
                                </form>

                                <form method="POST"
                                      action="{{ route('trash.projects.force-delete', $project->id) }}"
                                      data-confirm="Dự án sẽ bị xóa vĩnh viễn. Các công việc liên kết vẫn được giữ lại."
                                      data-confirm-title="Xóa vĩnh viễn dự án">
                                    @csrf
                                    @method('DELETE')
                                    <x-button type="submit" variant="danger" size="sm">Xóa vĩnh viễn</x-button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-app-layout>
