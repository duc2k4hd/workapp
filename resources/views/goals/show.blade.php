<x-app-layout :pageTitle="$goal->title" :heading="$goal->title">
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] pb-4">
            <div class="flex flex-wrap items-center gap-2">
                <x-badge variant="primary">{{ $goal->horizon->label() }}</x-badge>
                <x-badge :variant="$goal->status->badgeVariant()">{{ $goal->status->label() }}</x-badge>
                <span class="text-[13px] text-[#64748B]">Tiến độ: <strong class="text-[#0F172A]">{{ $progressPercent }}%</strong> ({{ $goal->progress_mode->label() }})</span>
            </div>

            <form method="POST"
                  action="{{ route('goals.destroy', $goal) }}"
                  data-confirm="Mục tiêu sẽ được chuyển vào thùng rác. Các công việc liên kết vẫn được giữ nguyên."
                  data-confirm-title="Xóa mục tiêu">
                @csrf
                @method('DELETE')
                <x-button type="submit" variant="danger" size="sm">Xóa mục tiêu</x-button>
            </form>
        </div>

        <x-progress-bar :value="$progressPercent" />

        <div class="grid gap-5 lg:grid-cols-3">
            {{-- Left: Edit Goal + Milestones --}}
            <div class="space-y-5 lg:col-span-2">
                <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-4">
                    <h2 class="mb-3 text-[14.5px] font-semibold text-[#0F172A]">Thông tin & cập nhật tiến độ</h2>
                    <form method="POST" action="{{ route('goals.update', $goal) }}" class="space-y-3.5">
                        @csrf
                        @method('PUT')

                        <x-input label="Tên mục tiêu" name="title" type="text" :value="$goal->title" required />

                        <div class="grid gap-3 sm:grid-cols-3">
                            <x-select label="Tầm nhìn" name="horizon">
                                @foreach ($horizons as $h)
                                    <option value="{{ $h->value }}" @selected($goal->horizon === $h)>{{ $h->label() }}</option>
                                @endforeach
                            </x-select>

                            <x-select label="Trạng thái" name="status">
                                @foreach ($goalStatuses as $st)
                                    <option value="{{ $st->value }}" @selected($goal->status === $st)>{{ $st->label() }}</option>
                                @endforeach
                            </x-select>

                            <x-select label="Phương pháp tiến độ" name="progress_mode">
                                @foreach ($progressModes as $pm)
                                    <option value="{{ $pm->value }}" @selected($goal->progress_mode === $pm)>{{ $pm->label() }}</option>
                                @endforeach
                            </x-select>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-4">
                            <x-input label="Giá trị hiện tại" name="current_value" type="number" step="0.01" :value="$goal->current_value" />
                            <x-input label="Giá trị mục tiêu" name="target_value" type="number" step="0.01" :value="$goal->target_value" />
                            <x-input label="Đơn vị" name="unit" type="text" :value="$goal->unit" />
                            <x-input label="Thủ công (%)" name="manual_progress" type="number" min="0" max="100" :value="$goal->manual_progress" />
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <x-input label="Ngày bắt đầu" name="start_date" type="date" :value="$goal->start_date?->toDateString()" />
                            <x-input label="Deadline" name="deadline" type="date" :value="$goal->deadline?->toDateString()" />
                        </div>

                        <x-textarea label="Lý do thực hiện" name="reason" rows="2">{{ $goal->reason }}</x-textarea>
                        <x-textarea label="Tiêu chí thành công" name="success_criteria" rows="2">{{ $goal->success_criteria }}</x-textarea>
                        <x-textarea label="Ghi chú đánh giá" name="evaluation_note" rows="2">{{ $goal->evaluation_note }}</x-textarea>

                        <div class="flex justify-end">
                            <x-button type="submit">Lưu mục tiêu</x-button>
                        </div>
                    </form>
                </section>

                {{-- Linked Tasks --}}
                <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-4">
                    <h2 class="mb-3 text-[14.5px] font-semibold text-[#0F172A]">Công việc liên kết ({{ $goal->tasks->count() }})</h2>
                    @if ($goal->tasks->isEmpty())
                        <p class="text-[13px] text-[#64748B]">Chưa có công việc nào gắn với mục tiêu này.</p>
                    @else
                        <div class="divide-y divide-[#E2E8F0] rounded-[6px] border border-[#E2E8F0]">
                            @foreach ($goal->tasks as $task)
                                <div class="flex items-center justify-between">
                                    <div class="min-w-0 flex-1">
                                        <x-task-row :task="$task" :selectable="false" />
                                    </div>
                                    <form method="POST" action="{{ route('goals.tasks.detach', [$goal, $task]) }}" class="px-2">
                                        @csrf
                                        @method('DELETE')
                                        <x-icon-button type="submit" label="Gỡ khỏi mục tiêu" size="sm">
                                            <x-icon name="x" class="h-4 w-4" />
                                        </x-icon-button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if ($availableTasks->isNotEmpty())
                        <form method="POST" action="{{ route('goals.tasks.attach', $goal) }}" class="mt-3 flex gap-2">
                            @csrf
                            <select name="task_id" class="h-9 flex-1 rounded-[6px] border border-[#E2E8F0] bg-white px-2.5 text-[13px]" required>
                                <option value="">Chọn công việc để gắn vào mục tiêu...</option>
                                @foreach ($availableTasks as $t)
                                    <option value="{{ $t->id }}">{{ $t->title }}</option>
                                @endforeach
                            </select>
                            <x-button type="submit" variant="secondary" size="md">Gắn việc</x-button>
                        </form>
                    @endif
                </section>
            </div>

            {{-- Right: Milestones --}}
            <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-4">
                <h2 class="mb-3 text-[14.5px] font-semibold text-[#0F172A]">Cột mốc ({{ $goal->milestones->count() }})</h2>

                <form method="POST" action="{{ route('goals.milestones.store', $goal) }}" class="mb-3 space-y-2">
                    @csrf
                    <input type="text" name="title" required placeholder="Thêm cột mốc mới..." class="h-9 w-full rounded-[6px] border border-[#E2E8F0] px-2.5 text-[13px]">
                    <div class="flex gap-2">
                        <input type="date" name="target_date" class="h-8 flex-1 rounded-[6px] border border-[#E2E8F0] px-2 text-[12.5px]">
                        <x-button type="submit" variant="secondary" size="sm">Thêm mốc</x-button>
                    </div>
                </form>

                @if ($goal->milestones->isEmpty())
                    <p class="text-[12.5px] text-[#64748B]">Chưa có cột mốc nào.</p>
                @else
                    <div class="space-y-1.5">
                        @foreach ($goal->milestones as $milestone)
                            <div class="flex items-center justify-between gap-2 rounded-[5px] border border-[#E2E8F0] bg-[#F8FAFC] px-2.5 py-2 text-[13px]">
                                <form method="POST" action="{{ route('goals.milestones.toggle', $milestone) }}" class="flex min-w-0 flex-1 items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="flex h-4 w-4 shrink-0 items-center justify-center rounded border {{ $milestone->is_completed ? 'border-[#16A34A] bg-[#16A34A] text-white' : 'border-[#CBD5E1] bg-white text-transparent' }} cursor-pointer">
                                        <x-icon name="check" class="h-3 w-3" />
                                    </button>
                                    <div class="min-w-0">
                                        <p class="truncate {{ $milestone->is_completed ? 'line-through text-[#64748B]' : 'text-[#0F172A]' }}">{{ $milestone->title }}</p>
                                        @if ($milestone->target_date)
                                            <p class="text-[11px] text-[#64748B]">{{ \App\Support\DateTimeHelper::formatDate($milestone->target_date) }}</p>
                                        @endif
                                    </div>
                                </form>

                                <form method="POST" action="{{ route('goals.milestones.destroy', $milestone) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[#94A3B8] hover:text-[#DC2626] cursor-pointer" aria-label="Xóa cột mốc">×</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>

    @include('tasks._detail-drawer')
</x-app-layout>
