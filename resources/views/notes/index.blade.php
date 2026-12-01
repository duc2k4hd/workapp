<x-app-layout pageTitle="Ghi Chú" heading="Ghi Chú Cá Nhân">
    <div class="mx-auto max-w-4xl space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <form method="GET" action="{{ route('notes.index') }}" class="flex flex-1 gap-2">
                <input type="search" name="q" value="{{ $keyword }}" placeholder="Tìm ghi chú..." class="h-9 max-w-xs flex-1 rounded-[6px] border border-[#E2E8F0] px-3 text-[13.5px]">
                <x-button type="submit" variant="secondary" size="sm">Tìm</x-button>
            </form>
        </div>

        {{-- Quick Note Create --}}
        <form method="POST" action="{{ route('notes.store') }}" class="space-y-3 rounded-[6px] border border-[#E2E8F0] bg-white p-4">
            @csrf
            <div class="grid gap-3 sm:grid-cols-3">
                <x-input label="Tiêu đề (tùy chọn)" name="title" type="text" placeholder="Ý tưởng, ghi chú cuộc họp..." />
                <x-input label="Ngày ghi chú" name="note_date" type="date" :value="\App\Support\DateTimeHelper::todayInApp()" />
                <x-select label="Dự án (tùy chọn)" name="project_id">
                    <option value="">Không thuộc dự án</option>
                    @foreach ($projects as $proj)
                        <option value="{{ $proj->id }}">{{ $proj->name }}</option>
                    @endforeach
                </x-select>
            </div>
            <x-textarea label="Nội dung ghi chú" name="content" rows="3" required placeholder="Ghi nhanh suy nghĩ hoặc thông tin cần lưu..." />
            <div class="flex justify-end">
                <x-button type="submit" size="sm">Lưu ghi chú</x-button>
            </div>
        </form>

        @if ($notes->isEmpty())
            <x-empty-state icon="inbox" title="Chưa có ghi chú nào" description="Lưu ghi chú nhanh ở trên và chuyển thành công việc bất kỳ lúc nào." />
        @else
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ($notes as $note)
                    <article class="flex flex-col justify-between rounded-[6px] border {{ $note->is_pinned ? 'border-amber-200 bg-amber-50/20' : 'border-[#E2E8F0] bg-white' }} p-4">
                        <div class="space-y-1.5">
                            <div class="flex items-start justify-between gap-2">
                                <h2 class="text-[14px] font-semibold text-[#0F172A]">
                                    {{ $note->title ?: 'Ghi chú '.(\App\Support\DateTimeHelper::formatDate($note->note_date) ?? '#'.$note->id) }}
                                </h2>
                                <form method="POST" action="{{ route('notes.pin', $note) }}">
                                    @csrf
                                    @method('PATCH')
                                    <x-icon-button type="submit" label="Ghim ghi chú" size="sm" class="{{ $note->is_pinned ? 'text-[#D97706]' : '' }}">
                                        <x-icon name="pin" class="h-4 w-4" />
                                    </x-icon-button>
                                </form>
                            </div>
                            <p class="whitespace-pre-line text-[13px] text-[#0F172A]">{{ $note->content }}</p>
                            <div class="flex flex-wrap gap-2 text-[11.5px] text-[#64748B]">
                                @if ($note->note_date)
                                    <span>{{ \App\Support\DateTimeHelper::formatDate($note->note_date) }}</span>
                                @endif
                                @if ($note->project)
                                    <span>· {{ $note->project->name }}</span>
                                @endif
                                @if ($note->task)
                                    <span>· Đã gắn việc: {{ $note->task->title }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="mt-3 flex items-center justify-between border-t border-[#E2E8F0] pt-2.5">
                            <form method="POST" action="{{ route('notes.convert-task', $note) }}">
                                @csrf
                                <x-button type="submit" variant="secondary" size="sm">Chuyển thành công việc</x-button>
                            </form>

                            <form method="POST" action="{{ route('notes.destroy', $note) }}">
                                @csrf
                                @method('DELETE')
                                <x-button type="submit" variant="ghost" size="sm" class="text-[#DC2626]">Xóa</x-button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($notes->hasPages())
                <div>{{ $notes->links() }}</div>
            @endif
        @endif
    </div>
</x-app-layout>
