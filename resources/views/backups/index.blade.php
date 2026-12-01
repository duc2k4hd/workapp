<x-app-layout heading="Sao Lưu & Khôi Phục" title="Sao Lưu & Khôi Phục">
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] pb-4">
            <div>
                <h2 class="text-[18px] font-semibold text-[#0F172A]">Sao lưu & Khôi phục dữ liệu</h2>
                <p class="text-[12.5px] text-[#64748B]">
                    Tệp sao lưu được lưu an toàn trong thư mục riêng tư ngoài web root (<code>storage/app/private/backups</code>).
                    Thời hạn lưu giữ Thùng rác hiện tại: <strong>{{ $retentionDays }} ngày</strong>.
                </p>
            </div>

            <form method="POST" action="{{ route('backups.store') }}">
                @csrf
                <x-button type="submit">
                    <x-icon name="database" class="h-4 w-4" />
                    <span>Tạo bản sao lưu ngay</span>
                </x-button>
            </form>
        </div>

        @if ($errors->any())
            <div class="rounded-[6px] border border-red-200 bg-red-50 px-3.5 py-2.5 text-[13px] text-[#DC2626]">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- Danh sách bản sao lưu hiện có --}}
        <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-4">
            <h3 class="mb-3 text-[14.5px] font-semibold text-[#0F172A]">Các bản sao lưu hiện có ({{ count($backups) }})</h3>

            @if (empty($backups))
                <x-empty-state icon="database"
                               title="Chưa có bản sao lưu nào"
                               description="Nhấn 'Tạo bản sao lưu ngay' để đóng gói toàn bộ dữ liệu và tệp đính kèm của bạn." />
            @else
                <div class="divide-y divide-[#E2E8F0]">
                    @foreach ($backups as $backup)
                        <div class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                            <div class="min-w-0">
                                <p class="truncate text-[13.5px] font-medium text-[#0F172A]">{{ $backup['filename'] }}</p>
                                <p class="text-[12px] text-[#64748B]">
                                    Dung lượng: {{ $backup['size_formatted'] }} · Ngày tạo: {{ $backup['created_at_formatted'] }}
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('backups.download', $backup['filename']) }}"
                                   class="inline-flex h-8 items-center gap-1 rounded-[5px] border border-[#E2E8F0] bg-white px-2.5 text-[12px] font-medium text-[#0F172A] hover:bg-[#F8FAFC]">
                                    <x-icon name="download" class="h-3.5 w-3.5 text-[#64748B]" />
                                    <span>Tải xuống</span>
                                </a>

                                <button type="button"
                                        data-open-overlay="restore-modal-{{ $loop->index }}"
                                        class="inline-flex h-8 items-center rounded-[5px] border border-amber-200 bg-amber-50 px-2.5 text-[12px] font-medium text-[#D97706] hover:bg-amber-100 cursor-pointer">
                                    Khôi phục
                                </button>

                                <form method="POST"
                                      action="{{ route('backups.destroy', $backup['filename']) }}"
                                      data-confirm="Bạn có chắc chắn muốn xóa vĩnh viễn tệp sao lưu {{ $backup['filename'] }}?">
                                    @csrf
                                    @method('DELETE')
                                    <x-button type="submit" variant="danger" size="sm">Xóa</x-button>
                                </form>
                            </div>
                        </div>

                        <x-modal id="restore-modal-{{ $loop->index }}" title="Xác nhận khôi phục dữ liệu" maxWidth="max-w-md">
                            <form method="POST" action="{{ route('backups.restore', $backup['filename']) }}" class="space-y-3">
                                @csrf
                                <p class="rounded-[5px] border border-amber-200 bg-amber-50 p-2.5 text-[12.5px] text-[#D97706]">
                                    Cảnh báo: Thao tác này sẽ ghi đè dữ liệu công việc, dự án, kế hoạch, ghi chú hiện tại bằng trạng thái trong <strong>{{ $backup['filename'] }}</strong>.
                                </p>
                                <x-input label="Mật khẩu hiện tại của bạn" name="current_password" type="password" required />
                                <x-input label="Nhập chính xác cụm từ: KHOI PHUC" name="confirm_phrase" type="text" required placeholder="KHOI PHUC" />
                                <div class="flex justify-end gap-2 pt-2">
                                    <x-button variant="secondary" data-close-overlay="restore-modal-{{ $loop->index }}">Hủy</x-button>
                                    <x-button type="submit" variant="danger">Xác nhận khôi phục</x-button>
                                </div>
                            </form>
                        </x-modal>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Khôi phục từ tệp tải lên --}}
        <section class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-4">
            <h3 class="mb-2 text-[14.5px] font-semibold text-[#0F172A]">Khôi phục từ tệp sao lưu trên máy (.zip)</h3>
            <form method="POST" action="{{ route('backups.upload-restore') }}" enctype="multipart/form-data" class="grid gap-3 md:grid-cols-4 md:items-end">
                @csrf
                <div>
                    <label for="upload-backup-file" class="mb-1 block text-[12px] font-medium text-[#0F172A]">Tệp .zip</label>
                    <input id="upload-backup-file" type="file" name="backup_file" accept=".zip" required class="w-full text-[12.5px] text-[#64748B]">
                </div>
                <x-input label="Mật khẩu hiện tại" name="current_password" type="password" required />
                <x-input label="Nhập: KHOI PHUC" name="confirm_phrase" type="text" required placeholder="KHOI PHUC" />
                <x-button type="submit" variant="secondary">Tải lên & Khôi phục</x-button>
            </form>
        </section>
    </div>
</x-app-layout>
