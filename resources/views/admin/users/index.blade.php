<x-app-layout heading="Quản Lý Tài Khoản" title="Quản Lý Tài Khoản">
    <div class="space-y-5">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E8F0] pb-4">
            <div>
                <h2 class="text-[18px] font-semibold text-[#0F172A]">Quản lý toàn bộ tài khoản người dùng</h2>
                <p class="text-[12.5px] text-[#64748B]">
                    Khu vực đặc quyền chỉ dành riêng cho tài khoản quản trị cấp cao (<code>{{ config('workapp.auth.super_admin_email') }}</code>).
                </p>
            </div>

            <x-button type="button" data-open-overlay="admin-create-user-modal">
                <x-icon name="plus" class="h-4 w-4" />
                <span>Tạo tài khoản mới</span>
            </x-button>
        </div>

        @if ($errors->any())
            <div class="rounded-[6px] border border-red-200 bg-red-50 px-3.5 py-2.5 text-[13px] text-[#DC2626]">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- KPI Cards --}}
        <div class="grid grid-cols-3 gap-3">
            <div class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-3">
                <p class="text-[12px] text-[#64748B]">Tổng tài khoản</p>
                <p class="mt-1 text-[18px] font-semibold text-[#0F172A]">{{ $totalUsers }}</p>
            </div>
            <div class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-3">
                <p class="text-[12px] text-[#64748B]">Đang hoạt động</p>
                <p class="mt-1 text-[18px] font-semibold text-[#16A34A]">{{ $activeUsers }}</p>
            </div>
            <div class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-3">
                <p class="text-[12px] text-[#64748B]">Đã khóa</p>
                <p class="mt-1 text-[18px] font-semibold {{ $lockedUsers > 0 ? 'text-[#DC2626]' : 'text-[#0F172A]' }}">{{ $lockedUsers }}</p>
            </div>
        </div>

        {{-- Filter & Search --}}
        <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap items-center gap-2 rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-2.5">
            <input type="search"
                   name="q"
                   value="{{ $keyword }}"
                   placeholder="Tìm theo tên, email, email thông báo..."
                   class="h-8 w-full rounded-[5px] border border-[#E2E8F0] bg-white px-2.5 text-[13px] sm:w-72">

            <select name="status" class="h-8 rounded-[5px] border border-[#E2E8F0] bg-white px-2 text-[12.5px]">
                <option value="all" @selected($status === 'all')>Tất cả trạng thái</option>
                <option value="active" @selected($status === 'active')>Đang hoạt động</option>
                <option value="locked" @selected($status === 'locked')>Đã khóa</option>
            </select>

            <x-button type="submit" variant="secondary" size="sm">Lọc</x-button>

            @if ($keyword !== '' || $status !== 'all')
                <a href="{{ route('admin.users.index') }}" class="text-[12.5px] font-medium text-[#64748B] hover:text-[#0F172A]">Xóa lọc</a>
            @endif
        </form>

        {{-- Users Table --}}
        <div class="overflow-hidden rounded-[6px] border border-[#E2E8F0] bg-white">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-[13px]">
                    <thead>
                        <tr class="border-b border-[#E2E8F0] bg-[#F8FAFC] text-[12px] text-[#64748B]">
                            <th class="px-3.5 py-2.5 font-medium">Tài khoản</th>
                            <th class="px-3.5 py-2.5 font-medium">Trạng thái</th>
                            <th class="px-3.5 py-2.5 font-medium">Dữ liệu</th>
                            <th class="px-3.5 py-2.5 font-medium">Đăng nhập cuối</th>
                            <th class="px-3.5 py-2.5 text-right font-medium">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @forelse ($users as $managedUser)
                            @php
                                $isSelf = $managedUser->id === auth()->id();
                            @endphp
                            <tr class="hover:bg-[#F8FAFC]/60">
                                <td class="px-3.5 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#2563EB] text-[11px] font-semibold text-white">
                                            {{ $managedUser->initials() }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate font-medium text-[#0F172A]">
                                                {{ $managedUser->name }}
                                                @if ($managedUser->isSuperAdmin())
                                                    <x-badge variant="primary" class="ml-1">Super Admin</x-badge>
                                                @endif
                                                @if ($isSelf)
                                                    <x-badge variant="neutral" class="ml-1">Bạn</x-badge>
                                                @endif
                                            </p>
                                            <p class="truncate text-[12px] text-[#64748B]">{{ $managedUser->email }}</p>
                                            @if ($managedUser->notification_email && $managedUser->notification_email !== $managedUser->email)
                                                <p class="truncate text-[11.5px] text-[#94A3B8]">Email TB: {{ $managedUser->notification_email }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3.5 py-3">
                                    @if ($managedUser->is_active)
                                        <x-badge variant="success">Hoạt động</x-badge>
                                    @else
                                        <x-badge variant="danger">Đã khóa</x-badge>
                                    @endif
                                </td>
                                <td class="px-3.5 py-3 text-[12px] text-[#64748B]">
                                    <span>{{ $managedUser->tasks_count }} việc</span>
                                    <span class="mx-1">·</span>
                                    <span>{{ $managedUser->projects_count }} dự án</span>
                                </td>
                                <td class="px-3.5 py-3 text-[12px] text-[#64748B]">
                                    {{ \App\Support\DateTimeHelper::formatDateTime($managedUser->last_login_at) ?? 'Chưa đăng nhập' }}
                                </td>
                                <td class="px-3.5 py-3">
                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        <button type="button"
                                                data-open-overlay="edit-user-modal-{{ $managedUser->id }}"
                                                class="inline-flex h-7 items-center rounded-[5px] border border-[#E2E8F0] bg-white px-2 text-[12px] font-medium text-[#0F172A] hover:bg-[#F8FAFC] cursor-pointer">
                                            Sửa
                                        </button>

                                        <button type="button"
                                                data-open-overlay="password-user-modal-{{ $managedUser->id }}"
                                                class="inline-flex h-7 items-center rounded-[5px] border border-[#E2E8F0] bg-white px-2 text-[12px] font-medium text-[#2563EB] hover:bg-blue-50 cursor-pointer">
                                            Đổi MK
                                        </button>

                                        @if (! $isSelf)
                                            <form method="POST" action="{{ route('admin.users.toggle-active', $managedUser) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                        class="inline-flex h-7 items-center rounded-[5px] border border-[#E2E8F0] bg-white px-2 text-[12px] font-medium {{ $managedUser->is_active ? 'text-[#D97706] hover:bg-amber-50' : 'text-[#16A34A] hover:bg-green-50' }} cursor-pointer">
                                                    {{ $managedUser->is_active ? 'Khóa' : 'Mở khóa' }}
                                                </button>
                                            </form>

                                            <form method="POST"
                                                  action="{{ route('admin.users.sessions.destroy', $managedUser) }}"
                                                  data-confirm="Thu hồi toàn bộ phiên đăng nhập của {{ $managedUser->email }}?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="inline-flex h-7 items-center rounded-[5px] border border-[#E2E8F0] bg-white px-2 text-[12px] font-medium text-[#64748B] hover:bg-[#F8FAFC] cursor-pointer">
                                                    Hủy phiên
                                                </button>
                                            </form>

                                            <form method="POST"
                                                  action="{{ route('admin.users.destroy', $managedUser) }}"
                                                  data-confirm="CẢNH BÁO: Xóa vĩnh viễn tài khoản {{ $managedUser->email }} cùng toàn bộ công việc, dự án và tệp đính kèm?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="inline-flex h-7 items-center rounded-[5px] border border-red-200 bg-red-50 px-2 text-[12px] font-medium text-[#DC2626] hover:bg-red-100 cursor-pointer">
                                                    Xóa
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-[13px] text-[#64748B]">
                                    Không tìm thấy tài khoản nào phù hợp.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{ $users->links() }}
    </div>

    {{-- Modals Sửa & Đổi mật khẩu cho từng User --}}
    @foreach ($users as $managedUser)
        <x-modal id="edit-user-modal-{{ $managedUser->id }}" title="Chỉnh sửa tài khoản" maxWidth="max-w-md">
            <form method="POST" action="{{ route('admin.users.update', $managedUser) }}" class="space-y-3">
                @csrf
                @method('PUT')
                <x-input label="Họ tên" name="name" type="text" :value="$managedUser->name" required />
                <x-input label="Email đăng nhập" name="email" type="email" :value="$managedUser->email" required />
                <x-input label="Email nhận thông báo (tùy chọn)" name="notification_email" type="email" :value="$managedUser->notification_email" />
                @if ($managedUser->id !== auth()->id())
                    <label class="flex items-center gap-2 text-[13px] text-[#0F172A]">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked($managedUser->is_active) class="h-4 w-4 rounded border-[#CBD5E1] text-[#2563EB]">
                        <span>Cho phép tài khoản hoạt động</span>
                    </label>
                @endif
                <div class="flex justify-end gap-2 pt-2">
                    <x-button variant="secondary" data-close-overlay="edit-user-modal-{{ $managedUser->id }}">Hủy</x-button>
                    <x-button type="submit">Lưu thay đổi</x-button>
                </div>
            </form>
        </x-modal>

        <x-modal id="password-user-modal-{{ $managedUser->id }}" title="Đặt lại mật khẩu" maxWidth="max-w-md">
            <form method="POST" action="{{ route('admin.users.password', $managedUser) }}" class="space-y-3">
                @csrf
                @method('PATCH')
                <p class="text-[12.5px] text-[#64748B]">Đặt mật khẩu mới cho <strong>{{ $managedUser->email }}</strong> (tối thiểu {{ config('workapp.auth.min_password_length', 10) }} ký tự).</p>
                <x-input label="Mật khẩu mới" name="password" type="password" required />
                <x-input label="Xác nhận mật khẩu mới" name="password_confirmation" type="password" required />
                <div class="flex justify-end gap-2 pt-2">
                    <x-button variant="secondary" data-close-overlay="password-user-modal-{{ $managedUser->id }}">Hủy</x-button>
                    <x-button type="submit">Cập nhật mật khẩu</x-button>
                </div>
            </form>
        </x-modal>
    @endforeach

    {{-- Modal Tạo User Mới --}}
    <x-modal id="admin-create-user-modal" title="Tạo tài khoản mới" maxWidth="max-w-md">
        <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-3">
            @csrf
            <x-input label="Họ tên" name="name" type="text" required placeholder="Nguyễn Văn A" />
            <x-input label="Email đăng nhập" name="email" type="email" required placeholder="user@workapp.id.vn" />
            <x-input label="Email nhận thông báo (tùy chọn)" name="notification_email" type="email" />
            <x-input label="Mật khẩu (tối thiểu {{ config('workapp.auth.min_password_length', 10) }} ký tự)" name="password" type="password" required />
            <x-input label="Xác nhận mật khẩu" name="password_confirmation" type="password" required />
            <label class="flex items-center gap-2 text-[13px] text-[#0F172A]">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 rounded border-[#CBD5E1] text-[#2563EB]">
                <span>Kích hoạt tài khoản ngay</span>
            </label>
            <div class="flex justify-end gap-2 pt-2">
                <x-button variant="secondary" data-close-overlay="admin-create-user-modal">Hủy</x-button>
                <x-button type="submit">Tạo tài khoản</x-button>
            </div>
        </form>
    </x-modal>
</x-app-layout>
