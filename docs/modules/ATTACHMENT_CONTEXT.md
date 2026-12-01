# Module Context: ATTACHMENT (Ghi Chú & Đính Kèm Tài Liệu)

- **Trạng thái**: `[x] Đã triển khai và kiểm thử thành công` (Phase 7)
- **Mục tiêu**: Quản lý ghi chú (nhanh, theo ngày, theo task, theo dự án) và file đính kèm an toàn, tuân thủ phân tách public/private storage.
- **Phạm vi**: CRUD ghi chú, ghim, chuyển ghi chú thành task; upload file trong Task Detail Drawer, preview ảnh, tải tài liệu qua controller bảo vệ auth/ownership, xóa mềm & dọn orphan (`workapp:cleanup-temp-files`).
- **Business Rules**:
  - Hình ảnh (`jpeg/png/webp/gif`) lưu ở disk `public` (`storage/app/public/attachments/...`).
  - Tài liệu riêng tư (`pdf/doc/docx/xls/xlsx/txt/md/csv/zip`) lưu ở disk `local` (`storage/app/private/attachments/...`) và chỉ tải qua `AttachmentController::download` kiểm tra `auth` + `Gate::authorize('view', ...)`.
  - Validate MIME thực tế (`getMimeType()`) khớp whitelist extension, đổi tên file UUID an toàn, chặn file thực thi (`.php`, `.exe`...).
  - Soft-delete `TaskAttachment` giữ nguyên file vật lý; command `workapp:cleanup-temp-files` chạy hàng ngày `03:30` xóa vĩnh viễn bản ghi + file quá hạn `trash_retention_days`.
- **Data Model & Relationships**: `Note` (`notes`), `TaskAttachment` (`task_attachments`, polymorphic `attachable` với `Task` & `Project`).
- **Routes**: `notes.{index,store,update,pin,convert-task,destroy}`, `attachments.{store,download,destroy}`.
- **Controllers & Services**: `NoteController`, `NoteService`, `AttachmentController`, `AttachmentService`, `CleanupTempFilesCommand`.
- **Luồng Frontend**: `resources/views/notes/index.blade.php` và khu vực đính kèm + nhắc nhở trong `resources/views/tasks/_detail-drawer.blade.php`.
- **Validation**: Whitelist MIME & extension an toàn, max file size `config('workapp.upload.max_file_size_kb')`.
- **Module phụ thuộc**: `TASK`, `PROJECT`, `BACKUP` (trash retention).
- **Test cases**: `NoteAndAttachmentTest` (CRUD note, pin, convertToTask, upload ảnh public vs tài liệu private, tải xuống cần ownership 403, chặn file `.php`, soft-delete giữ file & cleanup sau retention).
- **Đã hoàn thành**: Toàn bộ module Notes & Attachments. **Chưa hoàn thành**: Không.
- **Known issues**: Chưa có.
