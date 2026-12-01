# Module Context: ATTACHMENT (Ghi Chú & Đính Kèm Tài Liệu)

- **Trạng thái**: `[ ] Chưa triển khai` (Phase 7)
- **Mục tiêu**: Quản lý ghi chú (nhanh, theo ngày, theo task, theo dự án) và file đính kèm an toàn, tuân thủ phân tách public/private storage.
- **Phạm vi**: CRUD ghi chú, ghim, chuyển ghi chú thành task; upload 1/nhiều file, drag & drop, preview ảnh/PDF, tải xuống, xóa file, dọn orphan files (`workapp:cleanup-temp-files`).
- **Business Rules**:
  - Hình ảnh công khai lưu ở `storage/app/public/{avatars,tasks,projects,attachments,thumbnails,...}`.
  - Tài liệu riêng tư lưu ở `storage/app/private/attachments/` và tải qua controller kiểm tra `auth` + ownership.
  - Validate MIME type thực tế, giới hạn dung lượng, đổi tên file UUID an toàn, chặn file thực thi, chống path traversal.
  - Không xóa file vật lý ngay khi task/note bị soft-delete.
- **Data Model & Relationships**: `notes` (`user_id`, `project_id`, `task_id`, `note_date`), `task_attachments` (polymorphic `attachable`).
- **Thành phần dự kiến**: `NoteController`, `AttachmentController`, `AttachmentService`, `UploadAttachmentRequest`, `workapp:cleanup-temp-files`.
- **Luồng Frontend**: Widget ghi chú nhanh trên Dashboard/Sidebar, khu vực đính kèm trong Task Detail Drawer & Project.
- **Validation**: Whitelist MIME & extension an toàn, max file size theo `config/workapp.php`.
- **Module phụ thuộc**: `TASK`, `PROJECT`, `BACKUP` (trash retention).
- **Edge cases**: Upload file giả mạo extension (`.php` đổi thành `.jpg`), tải file của user khác, khôi phục task đã xóa vẫn còn file đính kèm.
- **Test cases**: Upload ảnh/tài liệu hợp lệ, chặn file thực thi, private download cần `auth` + ownership, convert note thành task.
- **Đã hoàn thành**: Chưa. **Chưa hoàn thành**: Toàn bộ module.
- **Known issues**: Chưa có.
