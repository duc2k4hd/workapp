# Module Context: SETTINGS (Cài Đặt Hệ Thống)

- **Trạng thái**: `[x] Đã triển khai nền tảng` (Phase 1 — phần Export/Backup/Restore sẽ mở rộng ở Phase 10)
- **Mục tiêu**: Quản lý tập trung toàn bộ cấu hình tài khoản, bảo mật, công việc, thông báo và giao diện của Admin.
- **Phạm vi đã triển khai**:
  - Tab **Tài Khoản**: cập nhật họ tên, email đăng nhập, email nhận thông báo, upload/xóa ảnh đại diện (`storage/app/public/avatars/`).
  - Tab **Bảo Mật & Phiên**: đổi mật khẩu (yêu cầu mật khẩu hiện tại, tối thiểu 10 ký tự gồm chữ hoa/thường/số), xem danh sách phiên đang hoạt động từ bảng `sessions`, đăng xuất các thiết bị khác.
  - Tab **Công Việc**: cấu hình `default_task_status`, `default_task_priority`, `auto_rollover_enabled`, `rollover_on_weekends`, `working_days`, `auto_complete_parent`, `default_estimated_minutes`, `week_start_day`, `trash_retention_days`.
  - Tab **Thông Báo**: bật/tắt email, nhắc lập kế hoạch ngày + giờ (`HH:mm`), nhắc việc chưa hoàn thành + giờ (`HH:mm`).
  - Tab **Giao Diện**: `density_mode` (`comfortable`/`compact`), `default_view`, `sidebar_collapsed`, và endpoint JSON `PATCH /settings/sidebar`.
- **Data Model & Relationships**: `user_settings` (`belongsTo User`), `users`, `sessions`.
- **Files hiện có**:
  - `app/Models/UserSetting.php`, `app/Models/User.php`
  - `app/Http/Controllers/SettingsController.php`
  - `app/Http/Requests/Settings/{UpdateProfileRequest,UpdatePasswordRequest,UpdateWorkSettingsRequest,UpdateNotificationSettingsRequest,UpdateAppearanceSettingsRequest}.php`
  - `resources/views/settings/index.blade.php`
- **Test cases đã pass**: `tests/Feature/Settings/SettingsTest.php` (6 tests).
- **Chưa hoàn thành**: Tab Dữ liệu (Export/Backup/Restore ở Phase 8/10) và nút Gửi thử email (Phase 6).
- **Known issues**: Chưa có.
