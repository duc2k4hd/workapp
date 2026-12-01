<div id="app-task-drawer"
     data-overlay-backdrop
     data-drawer-backdrop
     class="fixed inset-0 z-40 hidden flex justify-end bg-slate-900/30"
     role="dialog"
     aria-modal="true"
     aria-labelledby="drawer-task-heading">
    <aside class="flex h-full w-full flex-col bg-white shadow-xl md:max-w-[520px] md:border-l md:border-[#E2E8F0]">
        {{-- Drawer Header --}}
        <div class="flex h-12 shrink-0 items-center justify-between border-b border-[#E2E8F0] px-4">
            <div class="flex min-w-0 items-center gap-2">
                <button type="button"
                        id="drawer-complete-btn"
                        class="inline-flex h-8 items-center gap-1.5 rounded-[5px] border border-[#E2E8F0] bg-white px-2.5 text-[12.5px] font-medium text-[#0F172A] hover:bg-[#F8FAFC] cursor-pointer">
                    <x-icon name="check" class="h-3.5 w-3.5" />
                    <span id="drawer-complete-label">Hoàn thành</span>
                </button>
                <span id="drawer-overdue-badge" class="hidden rounded-[4px] border border-red-200 bg-red-50 px-2 py-0.5 text-[11.5px] font-medium text-[#DC2626]">
                    Quá hạn
                </span>
            </div>

            <div class="flex items-center gap-1">
                <button type="button"
                        id="drawer-start-timer-btn"
                        class="inline-flex h-8 items-center gap-1 rounded-[5px] border border-[#E2E8F0] bg-white px-2 text-[12px] font-medium text-[#2563EB] hover:bg-blue-50 cursor-pointer">
                    <x-icon name="play" class="h-3.5 w-3.5" />
                    <span class="hidden sm:inline">Tính giờ</span>
                </button>
                <x-icon-button id="drawer-pin-btn" label="Ghim hoặc bỏ ghim" size="sm">
                    <x-icon name="pin" class="h-4 w-4" />
                </x-icon-button>
                <x-icon-button id="drawer-duplicate-btn" label="Nhân bản công việc" size="sm">
                    <x-icon name="copy" class="h-4 w-4" />
                </x-icon-button>
                <x-icon-button id="drawer-archive-btn" label="Lưu trữ công việc" size="sm">
                    <x-icon name="archive" class="h-4 w-4" />
                </x-icon-button>
                <x-icon-button id="drawer-delete-btn" label="Chuyển vào thùng rác" size="sm" class="hover:text-[#DC2626]">
                    <x-icon name="trash-2" class="h-4 w-4" />
                </x-icon-button>
                <x-icon-button label="Đóng" size="sm" data-close-overlay="app-task-drawer">
                    <x-icon name="x" class="h-4 w-4" />
                </x-icon-button>
            </div>
        </div>

        {{-- Drawer Body --}}
        <div id="drawer-loading" class="hidden p-4">
            <x-skeleton :lines="6" />
        </div>

        <div id="drawer-content" class="flex-1 space-y-5 overflow-y-auto p-4 pb-safe">
            <h2 id="drawer-task-heading" class="sr-only">Chi tiết công việc</h2>

            <form id="drawer-task-form" class="space-y-3.5">
                <input type="hidden" id="drawer-task-id">
                <input type="hidden" id="drawer-expected-updated-at">

                <div>
                    <label for="drawer-title" class="sr-only">Tiêu đề</label>
                    <input id="drawer-title"
                           name="title"
                           type="text"
                           required
                           class="w-full rounded-[6px] border border-transparent px-1.5 py-1 text-[16px] font-semibold text-[#0F172A] hover:border-[#E2E8F0] focus:border-[#2563EB] focus:outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <x-select id="drawer-status" label="Trạng thái" name="status">
                        @foreach ($statuses as $st)
                            <option value="{{ $st->value }}">{{ $st->label() }}</option>
                        @endforeach
                    </x-select>

                    <x-select id="drawer-priority" label="Ưu tiên" name="priority">
                        @foreach ($priorities as $pr)
                            <option value="{{ $pr->value }}">{{ $pr->value }} — {{ $pr->label() }}</option>
                        @endforeach
                    </x-select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <x-input id="drawer-scheduled-date" label="Ngày thực hiện" name="scheduled_date" type="date" />
                    <x-input id="drawer-deadline" label="Hạn chót (Deadline)" name="deadline" type="datetime-local" />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <x-select id="drawer-project-id" label="Dự án" name="project_id">
                        <option value="">Không thuộc dự án</option>
                        @foreach ($projects as $proj)
                            <option value="{{ $proj->id }}">{{ $proj->name }}</option>
                        @endforeach
                    </x-select>

                    <x-input id="drawer-estimated-minutes" label="Dự kiến (phút)" name="estimated_minutes" type="number" min="1" max="10080" />
                </div>

                @if ($tags->isNotEmpty())
                    <div class="space-y-1.5">
                        <p class="text-[12.5px] font-medium text-[#0F172A]">Nhãn (Tags)</p>
                        <div id="drawer-tags-list" class="flex flex-wrap gap-2">
                            @foreach ($tags as $tag)
                                <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-[4px] border border-[#E2E8F0] bg-[#F8FAFC] px-2 py-1 text-[12px]">
                                    <input type="checkbox" name="tag_ids[]" value="{{ $tag->id }}" class="drawer-tag-checkbox h-3.5 w-3.5 rounded border-[#CBD5E1] text-[#2563EB]">
                                    <span style="color: {{ $tag->color }}">#{{ $tag->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                <x-textarea id="drawer-description" label="Mô tả" name="description" rows="3" placeholder="Mô tả chi tiết công việc..." />
                <x-textarea id="drawer-note" label="Ghi chú" name="note" rows="2" placeholder="Ghi chú nhanh..." />

                <div class="flex flex-wrap items-center justify-between gap-2 rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2 text-[12px] text-[#64748B]">
                    <label class="inline-flex cursor-pointer items-center gap-2 text-[#0F172A]">
                        <input id="drawer-auto-rollover" name="auto_rollover" type="checkbox" class="h-4 w-4 rounded border-[#CBD5E1] text-[#2563EB]">
                        <span>Tự động chuyển ngày nếu chưa xong</span>
                    </label>
                    <span id="drawer-rollover-meta"></span>
                </div>

                <div class="flex justify-end">
                    <x-button type="submit" size="sm">Lưu thay đổi</x-button>
                </div>
            </form>

            {{-- Checklist Section --}}
            <section class="border-t border-[#E2E8F0] pt-4">
                <div class="mb-2 flex items-center justify-between">
                    <h3 class="text-[13.5px] font-semibold text-[#0F172A]">
                        Checklist <span id="drawer-checklist-progress" class="font-normal text-[#64748B]"></span>
                    </h3>
                    <label class="inline-flex cursor-pointer items-center gap-1.5 text-[12px] text-[#64748B]">
                        <input id="drawer-hide-completed-checklists" type="checkbox" class="h-3.5 w-3.5 rounded border-[#CBD5E1]">
                        <span>Ẩn mục đã xong</span>
                    </label>
                </div>

                <div id="drawer-checklist-items" class="space-y-1.5"></div>

                <form id="drawer-checklist-add-form" class="mt-2.5 flex gap-2">
                    <input id="drawer-checklist-new-input"
                           type="text"
                           placeholder="Thêm bước kiểm tra mới (nhấn Enter)..."
                           class="flex-1 rounded-[6px] border border-[#E2E8F0] px-2.5 py-1.5 text-[13px] focus:border-[#2563EB] focus:outline-none">
                    <x-button type="submit" variant="secondary" size="sm">Thêm</x-button>
                </form>
            </section>

            {{-- Subtasks Section --}}
            <section class="border-t border-[#E2E8F0] pt-4">
                <h3 class="mb-2 text-[13.5px] font-semibold text-[#0F172A]">Công việc con (Subtasks)</h3>
                <div id="drawer-subtasks-list" class="space-y-1.5"></div>

                <form id="drawer-subtask-add-form" class="mt-2.5 flex gap-2">
                    <input id="drawer-subtask-new-input"
                           type="text"
                           placeholder="Thêm công việc con mới..."
                           class="flex-1 rounded-[6px] border border-[#E2E8F0] px-2.5 py-1.5 text-[13px] focus:border-[#2563EB] focus:outline-none">
                    <x-button type="submit" variant="secondary" size="sm">Thêm</x-button>
                </form>
            </section>

            {{-- Attachments Section --}}
            <section class="border-t border-[#E2E8F0] pt-4">
                <h3 class="mb-2 text-[13.5px] font-semibold text-[#0F172A]">Tài liệu & Hình ảnh đính kèm</h3>
                <div id="drawer-attachments-list" class="space-y-1.5"></div>

                <form id="drawer-attachment-form" class="mt-2.5 flex items-center gap-2">
                    <input id="drawer-attachment-file"
                           type="file"
                           class="flex-1 text-[12px] text-[#64748B] file:mr-2 file:rounded-[5px] file:border file:border-[#E2E8F0] file:bg-white file:px-2.5 file:py-1 file:text-[12px] file:font-medium file:text-[#0F172A]">
                    <x-button type="submit" variant="secondary" size="sm">Tải lên</x-button>
                </form>
            </section>

            {{-- Reminders Section --}}
            <section class="border-t border-[#E2E8F0] pt-4">
                <h3 class="mb-2 text-[13.5px] font-semibold text-[#0F172A]">Nhắc nhở</h3>
                <div id="drawer-reminders-list" class="space-y-1.5"></div>

                <form id="drawer-reminder-form" class="mt-2.5 flex flex-wrap items-center gap-2">
                    <input id="drawer-reminder-at"
                           type="datetime-local"
                           required
                           class="h-8 flex-1 rounded-[5px] border border-[#E2E8F0] px-2 text-[12.5px] focus:border-[#2563EB] focus:outline-none">
                    <select id="drawer-reminder-channel" class="h-8 rounded-[5px] border border-[#E2E8F0] bg-white px-2 text-[12.5px]">
                        <option value="both">App + Email</option>
                        <option value="app">Trong ứng dụng</option>
                        <option value="email">Chỉ Email</option>
                    </select>
                    <x-button type="submit" variant="secondary" size="sm">Đặt nhắc</x-button>
                </form>
            </section>

            {{-- Rollover History Section --}}
            <section id="drawer-rollovers-section" class="hidden border-t border-[#E2E8F0] pt-4">
                <h3 class="mb-2 text-[13.5px] font-semibold text-[#0F172A]">Lịch sử chuyển ngày</h3>
                <div id="drawer-rollovers-list" class="space-y-1.5 text-[12px] text-[#64748B]"></div>
            </section>

            {{-- Activity History Section --}}
            <section class="border-t border-[#E2E8F0] pt-4">
                <h3 class="mb-2 text-[13.5px] font-semibold text-[#0F172A]">Lịch sử hoạt động</h3>
                <div id="drawer-activities-list" class="space-y-1.5 text-[12px] text-[#64748B]"></div>
            </section>
        </div>
    </aside>
</div>
