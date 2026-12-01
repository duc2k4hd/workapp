# Module Context: PROJECT (Quản Lý Dự Án)

- **Trạng thái**: `[x] Đã triển khai cơ bản` (Phase 2 — mở rộng Timeline/Calendar/Attachments/Notes ở Phase 4 & 7)
- **Mục tiêu**: Tổ chức công việc theo dự án với trạng thái, tiến độ và các chế độ xem thống nhất.
- **Phạm vi đã triển khai**:
  - CRUD dự án (tên, mô tả, màu đại diện, ngày bắt đầu/kết thúc, trạng thái, ghi chú), lọc theo trạng thái (`planning`, `in_progress`, `paused`, `completed`, `archived`).
  - Chi tiết dự án với tabs: Danh sách công việc, Kanban, Thông tin & Chỉnh sửa.
  - Lưu trữ & Xóa mềm + Khôi phục qua Thùng Rác.
- **Business Rules**:
  - Hoàn thành dự án KHÔNG tự động đánh dấu hoàn thành các task bên trong.
  - Lưu trữ hoặc xóa mềm dự án KHÔNG làm mất dữ liệu các công việc liên kết.
- **Files hiện có**:
  - `app/Enums/ProjectStatus.php`, `app/Models/Project.php`, `app/Policies/ProjectPolicy.php`
  - `app/Services/ProjectService.php`, `app/Http/Controllers/ProjectController.php`
  - `app/Http/Requests/Projects/{StoreProjectRequest,UpdateProjectRequest}.php`
  - `resources/views/projects/{index,show}.blade.php`
- **Test cases đã pass**: `tests/Feature/Projects/ProjectTest.php` (2 tests).
- **Chưa hoàn thành**: Tab Timeline, Lịch, Ghi chú dự án và File đính kèm (Phase 7).
- **Known issues**: Chưa có.
