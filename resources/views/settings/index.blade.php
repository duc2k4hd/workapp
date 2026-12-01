@php
    $tabs = [
        'account' => ['label' => 'Tài Khoản', 'icon' => 'user', 'href' => route('settings.index', ['tab' => 'account'])],
        'security' => ['label' => 'Bảo Mật & Phiên', 'icon' => 'shield', 'href' => route('settings.index', ['tab' => 'security'])],
        'work' => ['label' => 'Công Việc', 'icon' => 'sliders', 'href' => route('settings.index', ['tab' => 'work'])],
        'notifications' => ['label' => 'Thông Báo', 'icon' => 'bell', 'href' => route('settings.index', ['tab' => 'notifications'])],
        'appearance' => ['label' => 'Giao Diện', 'icon' => 'monitor', 'href' => route('settings.index', ['tab' => 'appearance'])],
    ];

    $weekdays = [
        1 => 'Thứ 2',
        2 => 'Thứ 3',
        3 => 'Thứ 4',
        4 => 'Thứ 5',
        5 => 'Thứ 6',
        6 => 'Thứ 7',
        7 => 'Chủ nhật',
    ];
    $effectiveWorkingDays = $setting->effectiveWorkingDays();
@endphp

<x-app-layout pageTitle="Cài Đặt Hệ Thống" heading="Cài Đặt Hệ Thống">
    <div class="mx-auto max-w-4xl space-y-5">
        <x-tabs :items="$tabs" :active="$activeTab" />

        @if ($activeTab === 'account')
            <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-4 md:p-5">
                <div class="mb-4 border-b border-[#E2E8F0] pb-3">
                    <h2 class="text-[15px] font-semibold text-[#0F172A]">Thông tin tài khoản Admin</h2>
                    <p class="text-[12.5px] text-[#64748B]">Cập nhật tên hiển thị, email đăng nhập, email nhận thông báo và ảnh đại diện.</p>
                </div>

                <form method="POST" action="{{ route('settings.profile.update') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="flex flex-wrap items-center gap-4">
                        @if ($user->avatarUrl())
                            <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" class="h-14 w-14 rounded-full border border-[#E2E8F0] object-cover">
                        @else
                            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-[#2563EB] text-[16px] font-semibold text-white">
                                {{ $user->initials() }}
                            </div>
                        @endif

                        <div class="space-y-1.5">
                            <label for="avatar" class="block text-[13px] font-medium text-[#0F172A]">Ảnh đại diện (JPG, PNG, WebP tối đa 2MB)</label>
                            <input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" class="block text-[12.5px] text-[#64748B]">
                            @error('avatar')
                                <p class="text-[12px] text-[#DC2626]">{{ $message }}</p>
                            @enderror
                            @if ($user->avatar_path)
                                <x-checkbox label="Xóa ảnh đại diện hiện tại" name="remove_avatar" value="1" />
                            @endif
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-input label="Họ và tên" name="name" type="text" :value="old('name', $user->name)" required />
                        <x-input label="Email đăng nhập" name="email" type="email" :value="old('email', $user->email)" required />
                    </div>

                    <x-input label="Email nhận thông báo (tùy chọn)"
                             name="notification_email"
                             type="email"
                             :value="old('notification_email', $user->notification_email)"
                             hint="Nếu bỏ trống, hệ thống gửi thông báo về email đăng nhập chính." />

                    <div class="flex justify-end pt-2">
                        <x-button type="submit">Lưu thông tin</x-button>
                    </div>
                </form>
            </section>
        @elseif ($activeTab === 'security')
            <div class="space-y-5">
                <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-4 md:p-5">
                    <div class="mb-4 border-b border-[#E2E8F0] pb-3">
                        <h2 class="text-[15px] font-semibold text-[#0F172A]">Đổi mật khẩu</h2>
                        <p class="text-[12.5px] text-[#64748B]">Mật khẩu mới tối thiểu {{ config('workapp.auth.min_password_length', 10) }} ký tự, gồm chữ hoa, chữ thường và số.</p>
                    </div>

                    <form method="POST" action="{{ route('settings.password.update') }}" class="max-w-md space-y-4">
                        @csrf
                        @method('PUT')

                        <x-input label="Mật khẩu hiện tại" name="current_password" type="password" required autocomplete="current-password" />
                        <x-input label="Mật khẩu mới" name="password" type="password" required autocomplete="new-password" />
                        <x-input label="Xác nhận mật khẩu mới" name="password_confirmation" type="password" required autocomplete="new-password" />

                        <div class="pt-1">
                            <x-button type="submit">Cập nhật mật khẩu</x-button>
                        </div>
                    </form>
                </section>

                <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-4 md:p-5">
                    <div class="mb-4 border-b border-[#E2E8F0] pb-3">
                        <h2 class="text-[15px] font-semibold text-[#0F172A]">Phiên đăng nhập</h2>
                        <p class="text-[12.5px] text-[#64748B]">Quản lý và đăng xuất các thiết bị khác đang đăng nhập tài khoản này.</p>
                    </div>

                    @if ($sessions->isEmpty())
                        <p class="text-[13px] text-[#64748B]">Driver phiên hiện tại ({{ config('session.driver') }}) không lưu danh sách phiên trong cơ sở dữ liệu.</p>
                    @else
                        <div class="divide-y divide-[#E2E8F0] rounded-[6px] border border-[#E2E8F0]">
                            @foreach ($sessions as $session)
                                <div class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5 text-[13px]">
                                    <div class="min-w-0 space-y-0.5">
                                        <p class="truncate font-medium text-[#0F172A]">{{ $session->user_agent }}</p>
                                        <p class="text-[12px] text-[#64748B]">IP: {{ $session->ip_address }} · Hoạt động: {{ $session->last_active }}</p>
                                    </div>
                                    @if ($session->is_current)
                                        <x-badge variant="success">Thiết bị này</x-badge>
                                    @else
                                        <x-badge variant="neutral">Thiết bị khác</x-badge>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <form method="POST"
                          action="{{ route('settings.sessions.destroy') }}"
                          data-confirm="Toàn bộ phiên đăng nhập trên các thiết bị khác sẽ bị đăng xuất ngay lập tức."
                          data-confirm-title="Đăng xuất thiết bị khác"
                          class="mt-4 flex flex-wrap items-end gap-3">
                        @csrf
                        @method('DELETE')
                        <div class="w-full max-w-xs">
                            <x-input label="Nhập mật khẩu để xác nhận" name="current_password" type="password" required />
                        </div>
                        <x-button type="submit" variant="danger">Đăng xuất các thiết bị khác</x-button>
                    </form>
                </section>
            </div>
        @elseif ($activeTab === 'work')
            <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-4 md:p-5">
                <div class="mb-4 border-b border-[#E2E8F0] pb-3">
                    <h2 class="text-[15px] font-semibold text-[#0F172A]">Cài đặt quy tắc công việc</h2>
                    <p class="text-[12.5px] text-[#64748B]">Thiết lập giá trị mặc định khi tạo công việc và quy tắc chuyển tiếp.</p>
                </div>

                <form method="POST" action="{{ route('settings.work.update') }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-select label="Trạng thái mặc định" name="default_task_status">
                            @foreach ($taskStatuses as $status)
                                <option value="{{ $status->value }}" @selected(old('default_task_status', $setting->default_task_status->value) === $status->value)>
                                    {{ $status->label() }}
                                </option>
                            @endforeach
                        </x-select>

                        <x-select label="Mức độ ưu tiên mặc định" name="default_task_priority">
                            @foreach ($taskPriorities as $priority)
                                <option value="{{ $priority->value }}" @selected(old('default_task_priority', $setting->default_task_priority->value) === $priority->value)>
                                    {{ $priority->value }} — {{ $priority->label() }}
                                </option>
                            @endforeach
                        </x-select>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <x-input label="Thời lượng dự kiến mặc định (phút)"
                                 name="default_estimated_minutes"
                                 type="number"
                                 min="5"
                                 max="1440"
                                 :value="old('default_estimated_minutes', $setting->default_estimated_minutes)" />

                        <x-select label="Ngày đầu tuần" name="week_start_day">
                            <option value="1" @selected((int) old('week_start_day', $setting->week_start_day) === 1)>Thứ Hai</option>
                            <option value="7" @selected((int) old('week_start_day', $setting->week_start_day) === 7)>Chủ Nhật</option>
                        </x-select>

                        <x-input label="Giữ dữ liệu thùng rác (ngày)"
                                 name="trash_retention_days"
                                 type="number"
                                 min="7"
                                 max="365"
                                 :value="old('trash_retention_days', $setting->trash_retention_days)" />
                    </div>

                    <div class="space-y-1.5">
                        <p class="text-[13px] font-medium text-[#0F172A]">Ngày làm việc trong tuần</p>
                        <div class="flex flex-wrap gap-3">
                            @foreach ($weekdays as $dayNum => $dayLabel)
                                <x-checkbox :label="$dayLabel"
                                            name="working_days[]"
                                            value="{{ $dayNum }}"
                                            :checked="in_array($dayNum, old('working_days', $effectiveWorkingDays))" />
                            @endforeach
                        </div>
                        @error('working_days')
                            <p class="text-[12px] text-[#DC2626]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="divide-y divide-[#E2E8F0] rounded-[6px] border border-[#E2E8F0] px-3.5">
                        <x-switch label="Tự động chuyển công việc sang ngày mới (00:00)"
                                  description="Các công việc chưa hoàn thành sẽ tự động chuyển tiếp khi sang ngày mới."
                                  name="auto_rollover_enabled"
                                  :checked="old('auto_rollover_enabled', $setting->auto_rollover_enabled)" />

                        <x-switch label="Chuyển tiếp cả vào cuối tuần"
                                  description="Nếu tắt, công việc ngày Thứ Sáu sẽ chuyển sang ngày làm việc tiếp theo."
                                  name="rollover_on_weekends"
                                  :checked="old('rollover_on_weekends', $setting->rollover_on_weekends)" />

                        <x-switch label="Tự động hoàn thành công việc cha khi xong hết checklist"
                                  description="Mặc định tắt để tránh đóng nhầm công việc cha."
                                  name="auto_complete_parent"
                                  :checked="old('auto_complete_parent', $setting->auto_complete_parent)" />
                    </div>

                    <div class="flex justify-end pt-2">
                        <x-button type="submit">Lưu cài đặt công việc</x-button>
                    </div>
                </form>
            </section>
        @elseif ($activeTab === 'notifications')
            <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-4 md:p-5">
                <div class="mb-4 border-b border-[#E2E8F0] pb-3">
                    <h2 class="text-[15px] font-semibold text-[#0F172A]">Cài đặt thông báo & nhắc nhở</h2>
                    <p class="text-[12.5px] text-[#64748B]">Cấu hình khung giờ nhắc lập kế hoạch và tổng kết công việc chưa hoàn thành theo múi giờ {{ config('workapp.timezone') }}.</p>
                </div>

                <form method="POST" action="{{ route('settings.notifications.update') }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="divide-y divide-[#E2E8F0] rounded-[6px] border border-[#E2E8F0] px-3.5">
                        <x-switch label="Bật thông báo qua Email"
                                  description="Gửi email về {{ $user->effectiveNotificationEmail() }}."
                                  name="email_notifications_enabled"
                                  :checked="old('email_notifications_enabled', $setting->email_notifications_enabled)" />

                        <x-switch label="Nhắc khi chưa xác nhận kế hoạch ngày"
                                  description="Chỉ gửi nếu ngày hiện tại chưa có kế hoạch hoặc vẫn ở trạng thái nháp."
                                  name="daily_plan_reminder_enabled"
                                  :checked="old('daily_plan_reminder_enabled', $setting->daily_plan_reminder_enabled)" />

                        <x-switch label="Nhắc công việc chưa hoàn thành cuối ngày"
                                  description="Chỉ gửi 1 email tổng hợp nếu vẫn còn công việc chưa hoàn thành."
                                  name="daily_incomplete_report_enabled"
                                  :checked="old('daily_incomplete_report_enabled', $setting->daily_incomplete_report_enabled)" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-input label="Giờ nhắc lập kế hoạch ngày (HH:mm)"
                                 name="daily_plan_reminder_time"
                                 type="time"
                                 :value="old('daily_plan_reminder_time', $setting->daily_plan_reminder_time)"
                                 required />

                        <x-input label="Giờ nhắc việc chưa hoàn thành (HH:mm)"
                                 name="daily_incomplete_report_time"
                                 type="time"
                                 :value="old('daily_incomplete_report_time', $setting->daily_incomplete_report_time)"
                                 required />
                    </div>

                    <div class="divide-y divide-[#E2E8F0] rounded-[6px] border border-[#E2E8F0] px-3.5">
                        <x-switch label="Nhắc deadline sắp đến"
                                  description="Gửi thông báo trước khi công việc đến hạn chót."
                                  name="deadline_reminder_enabled"
                                  :checked="old('deadline_reminder_enabled', $notificationPref->deadline_reminder_enabled)" />

                        <x-switch label="Nhắc công việc quá hạn"
                                  description="Tổng hợp các công việc đã vượt quá deadline."
                                  name="overdue_reminder_enabled"
                                  :checked="old('overdue_reminder_enabled', $notificationPref->overdue_reminder_enabled)" />

                        <x-switch label="Cảnh báo công việc bị trì hoãn nhiều lần"
                                  description="Nhắc nhở khi một công việc chuyển ngày từ 3 lần trở lên."
                                  name="repeated_rollover_alert_enabled"
                                  :checked="old('repeated_rollover_alert_enabled', $notificationPref->repeated_rollover_alert_enabled)" />

                        <x-switch label="Gửi báo cáo tổng kết tuần (Chủ nhật)"
                                  name="weekly_report_enabled"
                                  :checked="old('weekly_report_enabled', $notificationPref->weekly_report_enabled)" />

                        <x-switch label="Gửi báo cáo tổng kết tháng (Ngày 01)"
                                  name="monthly_report_enabled"
                                  :checked="old('monthly_report_enabled', $notificationPref->monthly_report_enabled)" />
                    </div>

                    <div class="max-w-xs">
                        <x-input label="Nhắc trước deadline (phút)"
                                 name="deadline_reminder_minutes_before"
                                 type="number"
                                 min="5"
                                 max="1440"
                                 :value="old('deadline_reminder_minutes_before', $notificationPref->deadline_reminder_minutes_before)" />
                    </div>

                    <div class="flex justify-end pt-2">
                        <x-button type="submit">Lưu cài đặt thông báo</x-button>
                    </div>
                </form>

                <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-[#E2E8F0] pt-4">
                    <div>
                        <p class="text-[13.5px] font-medium text-[#0F172A]">Kiểm tra gửi Email</p>
                        <p class="text-[12.5px] text-[#64748B]">Đưa một email thử nghiệm vào hàng đợi gửi tới {{ $user->effectiveNotificationEmail() }}.</p>
                    </div>
                    <form method="POST" action="{{ route('settings.notifications.test-email') }}">
                        @csrf
                        <x-button type="submit" variant="secondary" size="sm">Gửi email thử</x-button>
                    </form>
                </div>
            </section>
        @elseif ($activeTab === 'appearance')
            <div class="space-y-5">
                <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-4 md:p-5">
                    <div class="mb-4 border-b border-[#E2E8F0] pb-3">
                        <h2 class="text-[15px] font-semibold text-[#0F172A]">Giao diện & Hiển thị</h2>
                        <p class="text-[12.5px] text-[#64748B]">Tùy chỉnh mật độ hiển thị, bố cục mặc định và trang mở đầu sau khi đăng nhập.</p>
                    </div>

                    <form method="POST" action="{{ route('settings.appearance.update') }}" class="space-y-4">
                        @csrf
                        @method('PUT')

                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-select label="Mật độ hiển thị" name="density_mode">
                                <option value="comfortable" @selected(old('density_mode', $setting->density_mode) === 'comfortable')>Thoải mái (Comfortable)</option>
                                <option value="compact" @selected(old('density_mode', $setting->density_mode) === 'compact')>Gọn (Compact)</option>
                            </x-select>

                            <x-select label="Chế độ xem danh sách mặc định" name="default_view">
                                <option value="list" @selected(old('default_view', $setting->default_view) === 'list')>Danh sách (List View)</option>
                                <option value="kanban" @selected(old('default_view', $setting->default_view) === 'kanban')>Bảng Kanban</option>
                                <option value="compact" @selected(old('default_view', $setting->default_view) === 'compact')>Thu gọn (Compact View)</option>
                            </x-select>
                        </div>

                        <x-select label="Trang mở đầu sau khi đăng nhập" name="default_landing_route">
                            @foreach ($landingRoutes as $routeKey => $routeLabel)
                                <option value="{{ $routeKey }}" @selected(old('default_landing_route', $setting->default_landing_route ?? 'dashboard') === $routeKey)>
                                    {{ $routeLabel }}
                                </option>
                            @endforeach
                        </x-select>

                        <div class="rounded-[6px] border border-[#E2E8F0] px-3.5">
                            <x-switch label="Thu gọn thanh điều hướng bên trái mặc định"
                                      description="Áp dụng trên màn hình desktop để mở rộng không gian nội dung."
                                      name="sidebar_collapsed"
                                      :checked="old('sidebar_collapsed', $setting->sidebar_collapsed)" />
                        </div>

                        <div class="flex justify-end pt-2">
                            <x-button type="submit">Lưu cài đặt giao diện</x-button>
                        </div>
                    </form>
                </section>

                {{-- Thương hiệu & Favicon --}}
                <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-4 md:p-5">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-[#E2E8F0] pb-3">
                        <div>
                            <h2 class="text-[15px] font-semibold text-[#0F172A]">Thương hiệu & Favicon</h2>
                            <p class="text-[12.5px] text-[#64748B]">Thay đổi biểu tượng tab trình duyệt (Favicon), bộ icon PWA, tên ứng dụng và màu chủ đạo.</p>
                        </div>

                        <form method="POST"
                              action="{{ route('settings.branding.reset') }}"
                              data-confirm="Khôi phục tên thương hiệu, màu chủ đạo và favicon về mặc định ban đầu?">
                            @csrf
                            @method('DELETE')
                            <x-button type="submit" variant="secondary" size="sm">Khôi phục mặc định</x-button>
                        </form>
                    </div>

                    <form method="POST" action="{{ route('settings.branding.update') }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        @method('PUT')

                        <div class="flex flex-wrap items-center gap-4">
                            <div class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-[8px] border border-[#E2E8F0] bg-[#F8FAFC] p-1">
                                <img src="/storage/pwa/favicon-32x32.png?v={{ $branding['favicon_version'] }}"
                                     alt="Favicon hiện tại"
                                     class="h-10 w-10 rounded object-contain">
                            </div>
                            <div class="space-y-1">
                                <label for="branding-favicon" class="block text-[13px] font-medium text-[#0F172A]">
                                    Tải lên Favicon mới (PNG, JPG, WebP tối đa 2MB — khuyên dùng ảnh vuông >= 180×180px)
                                </label>
                                <input id="branding-favicon"
                                       name="favicon"
                                       type="file"
                                       accept="image/png,image/jpeg,image/webp"
                                       class="block text-[12.5px] text-[#64748B]">
                                <p class="text-[11.5px] text-[#64748B]">Hệ thống tự động tạo <code>/favicon.ico</code> và bộ icon PWA đa kích thước ngay khi lưu.</p>
                                @error('favicon')
                                    <p class="text-[12px] text-[#DC2626]">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-input label="Tên ứng dụng (Sidebar & PWA)" name="brand_name" type="text" :value="old('brand_name', $branding['brand_name'])" required />
                            <x-input label="Màu chủ đạo (Theme Color)" name="theme_color" type="color" :value="old('theme_color', $branding['theme_color'])" class="h-9 p-1" required />
                        </div>

                        <x-input label="Tiêu đề mặc định trên tab trình duyệt" name="site_title" type="text" :value="old('site_title', $branding['site_title'])" required />

                        <div class="flex justify-end pt-2">
                            <x-button type="submit">Lưu thương hiệu & Favicon</x-button>
                        </div>
                    </form>
                </section>

                {{-- Tiện ích bảo trì nhanh --}}
                <section class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-4 md:p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-[14.5px] font-semibold text-[#0F172A]">Làm mới bộ nhớ đệm cá nhân</h2>
                            <p class="text-[12.5px] text-[#64748B]">Xóa cache danh sách dự án trên thanh bên, số thông báo chưa đọc và cache thương hiệu để đồng bộ tức thì.</p>
                        </div>
                        <form method="POST" action="{{ route('settings.cache.clear') }}">
                            @csrf
                            <x-button type="submit" variant="secondary" size="sm">Làm mới ngay</x-button>
                        </form>
                    </div>
                </section>
            </div>
        @endif
    </div>
</x-app-layout>
