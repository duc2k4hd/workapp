# Module Context: SETTINGS (Cài Đặt Hệ Thống)

- **Trạng thái**: `[x] Đã triển khai nền tảng` (Phase 1 — phần Export/Backup/Restore sẽ mở rộng ở Phase 10)
- **Mục tiêu**: Quản lý tập trung toàn bộ cấu hình tài khoản, bảo mật, công việc, thông báo và giao diện của Admin.
- **Phạm vi đã triển khai**:
  - Tab **Tài Khoản**: cập nhật họ tên, email đăng nhập, email nhận thông báo, upload/xóa ảnh đại diện (`storage/app/public/avatars/`).
  - Tab **Bảo Mật & Phiên**: đổi mật khẩu, xem danh sách phiên đang hoạt động, đăng xuất các thiết bị khác.
  - Tab **Công Việc**: cấu hình mặc định công việc, auto rollover, ngày làm việc, giữ thùng rác.
  - Tab **Thông Báo**: bật/tắt email, giờ nhắc lập kế hoạch & tổng kết cuối ngày, nhắc deadline/quá hạn/trì hoãn nhiều lần, báo cáo tuần/tháng (`notification_preferences`), và nút **Gửi email thử**.
  - Tab **Giao Diện**: `density_mode`, `default_view`, `sidebar_collapsed`, và endpoint JSON `PATCH /settings/sidebar`.
- **Chưa hoàn thành**: Tab Dữ liệu (Export/Backup/Restore ở Phase 8/10).
- **Known issues**: Chưa có.
