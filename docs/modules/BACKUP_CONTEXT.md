# Module Context: BACKUP (Backup, Restore & Thùng Rác)

- **Trạng thái**: `[ ] Đang triển khai` — Đã xong Thùng Rác cơ bản (Phase 2); Backup & Restore đầy đủ sẽ triển khai ở Phase 10.
- **Phạm vi đã triển khai (Phase 2)**:
  - `TrashController` (`/trash`): xem danh sách `tasks` và `projects` đã xóa mềm, khôi phục đơn, khôi phục hàng loạt (`bulk-restore`), xóa vĩnh viễn có hộp thoại xác nhận, hiển thị chính sách giữ dữ liệu (`user_settings.trash_retention_days`, mặc định 30 ngày).
  - Giao diện: `resources/views/trash/index.blade.php`.
- **Chưa hoàn thành**:
  - Tự động dọn thùng rác quá hạn retention (`workapp:cleanup-trash`).
  - Backup thủ công/tự động DB + Files ra `storage/app/private/backups/` và Restore có xác nhận (Phase 10).
- **Known issues**: Chưa có.
