# Module Context: BACKUP (Backup, Restore & Thùng Rác)

- **Trạng thái**: `[x] Đã triển khai và kiểm thử thành công` (Phase 2 Thùng Rác + Phase 10 Backup/Restore & Auto-cleanup)
- **Mục tiêu**: Sao lưu toàn vẹn dữ liệu và tệp đính kèm ra vùng private an toàn ngoài `public/`, hỗ trợ khôi phục có xác nhận bảo mật và tự động dọn thùng rác quá hạn.
- **Phạm vi đã triển khai**:
  - **Thùng Rác (`/trash`, `TrashController`)**: xem danh sách `tasks` và `projects` đã xóa mềm, khôi phục đơn & hàng loạt (`bulk-restore`), xóa vĩnh viễn có hộp thoại xác nhận, tôn trọng `user_settings.trash_retention_days`.
  - **Tự động dọn Thùng Rác (`workapp:cleanup-trash`, `CleanupTrashCommand`)**: chạy hàng ngày lúc `03:45` (`Asia/Ho_Chi_Minh`), xóa vĩnh viễn `Task`, `Project`, `Goal`, `Note`, `RecurringRule` đã xóa mềm quá `trash_retention_days` và dọn sạch file vật lý trong `TaskAttachment`.
  - **Backup & Restore (`/backups`, `BackupController`, `BackupService`, `workapp:backup`)**:
    - Đóng gói `manifest.json`, `data.json` (24 bảng dữ liệu người dùng theo thứ tự FK) và toàn bộ tệp vật lý trong `storage/app/public/` + `storage/app/private/` thành `.zip` lưu tại `storage/app/private/backups/` (ngoài web root), tự động chạy `04:00` hàng ngày và giữ tối đa 14 bản gần nhất.
    - Tải xuống qua `backups.download` kiểm tra `auth` và regex chặn path traversal.
    - Khôi phục (`backups.restore` hoặc tải file lên qua `backups.upload-restore`) trong `DB::transaction()`, chống Zip Slip, yêu cầu xác nhận mật khẩu hiện tại + cụm từ `KHOI PHUC`.
- **Test cases**: `BackupAndCleanupTest`, `SecurityAndPerformanceAuditTest` (72/72 tests toàn suite pass).
- **Đã hoàn thành**: Toàn bộ module Thùng Rác, Auto-cleanup & Backup/Restore. **Chưa hoàn thành**: Không.
- **Known issues**: Chưa có.
