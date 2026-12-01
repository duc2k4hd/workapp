# Module Context: BACKUP (Backup, Restore & Thùng Rác)

- **Trạng thái**: `[ ] Chưa triển khai` (Phase 2 Thùng rác cơ bản, Phase 10 Backup/Restore đầy đủ)
- **Mục tiêu**: Đảm bảo an toàn dữ liệu lâu dài qua cơ chế Thùng rác (retention 30 ngày) và Backup/Restore DB + Files an toàn.
- **Phạm vi**: Thùng rác (xem, khôi phục đơn/hàng loạt, xóa vĩnh viễn có xác nhận, cấu hình retention); Backup thủ công & tự động (DB + `storage/app/public` + `storage/app/private` + metadata), kiểm tra tính toàn vẹn, tải về có auth, Restore có xác nhận & tự backup trước khi restore.
- **Business Rules**:
  - File backup **không** lưu trong `public/` hoặc `storage/app/public/`. Lưu tại `storage/app/private/backups/`.
  - Không cho tải backup qua URL không xác thực.
  - Không đưa secrets (`.env`, SMTP password) vào bản export JSON thông thường.
  - Giữ dữ liệu thùng rác tối thiểu 30 ngày theo mặc định trước khi dọn.
- **Data Model & Relationships**: Đọc `softDeletes` của `tasks`, `projects`, `goals`, `notes`, `task_attachments`; quản lý file backup trên `local` (`private`) disk.
- **Thành phần dự kiến**: `TrashController`, `BackupController`, `BackupService`, commands `workapp:backup`, `workapp:cleanup-trash`.
- **Luồng Frontend**: Trang `Thùng Rác | Work App` và mục Dữ liệu trong `Cài Đặt Hệ Thống | Work App` (có dialog xác nhận khi xóa vĩnh viễn hoặc restore).
- **Validation**: Kiểm tra checksum/cấu trúc file backup hợp lệ trước khi restore.
- **Module phụ thuộc**: `TASK`, `PROJECT`, `GOAL`, `ATTACHMENT`, `SETTINGS`.
- **Edge cases**: Restore thất bại giữa chừng (phải có pre-restore backup), xóa vĩnh viễn task đang có file đính kèm (dọn file vật lý an toàn nếu không còn tham chiếu).
- **Test cases**: Soft delete & restore, auto-cleanup chỉ xóa bản ghi quá hạn retention, tạo & kiểm tra file backup nằm ngoài `public/`, tải backup cần `auth`.
- **Đã hoàn thành**: Chưa. **Chưa hoàn thành**: Toàn bộ module.
- **Known issues**: Chưa có.
