# Module Context: SETTINGS (Cài Đặt Hệ Thống)

- **Trạng thái**: `[ ] Chưa triển khai` (Phase 1 nền tảng, Phase 6/9/10 mở rộng)
- **Mục tiêu**: Quản lý tập trung toàn bộ cấu hình cá nhân hóa, nghiệp vụ công việc, thông báo, giao diện và dữ liệu của Admin.
- **Phạm vi**: 5 nhóm: Tài khoản, Công việc (trạng thái/ưu tiên mặc định, auto rollover, ngày làm việc/nghỉ, quy tắc checklist, thời lượng mặc định, ngày đầu tuần), Thông báo (bật/tắt, email nhận, giờ nhắc 08:00/22:00, gửi thử), Giao diện (Compact/Comfortable, sidebar thu gọn, view mặc định), Dữ liệu (export, backup/restore, thùng rác, dung lượng).
- **Business Rules**:
  - Không expose SMTP password hoặc secrets ra frontend.
  - Mọi cấu hình lưu trong `user_settings` và `notification_preferences`, có validation chặt chẽ.
- **Data Model & Relationships**: `user_settings`, `notification_preferences`, `users`.
- **Thành phần dự kiến**: `SettingsController`, `SettingsService`, `UpdateWorkSettingsRequest`, `UpdateNotificationSettingsRequest`, `UpdateUiSettingsRequest`.
- **Luồng Frontend**: `Cài Đặt Hệ Thống | Work App` với các tab/section rõ ràng, responsive trên mobile.
- **Validation**: Giờ `HH:mm`, `trash_retention_days >= 1`, enum hợp lệ.
- **Module phụ thuộc**: `AUTH`, `TASK`, `ROLLOVER`, `NOTIFICATION`, `BACKUP`.
- **Edge cases**: Đổi giờ nhắc 08:00/22:00 ngay trước/sau giờ chạy scheduler.
- **Test cases**: Cập nhật từng nhóm settings, validation lỗi, không lộ secrets.
- **Đã hoàn thành**: Chưa. **Chưa hoàn thành**: Toàn bộ module.
- **Known issues**: Chưa có.
