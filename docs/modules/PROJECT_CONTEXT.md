# Module Context: PROJECT (Quản Lý Dự Án)

- **Trạng thái**: `[ ] Chưa triển khai` (Phase 2 cơ bản, Phase 4/7 mở rộng)
- **Mục tiêu**: Tổ chức công việc theo dự án với trạng thái, tiến độ và các chế độ xem thống nhất.
- **Phạm vi**: CRUD dự án (tên, mô tả, màu, icon, ngày bắt đầu/kết thúc, trạng thái, ghi chú, file đính kèm), xem List/Kanban/Timeline/Lịch/Tổng quan, lưu trữ & xóa mềm.
- **Business Rules**:
  - Trạng thái: `planning`, `in_progress`, `paused`, `completed`, `archived`.
  - Hoàn thành dự án **KHÔNG** tự động đánh dấu hoàn thành toàn bộ task bên trong.
  - Lưu trữ hoặc xóa mềm dự án **KHÔNG** làm mất dữ liệu task liên kết (task giữ nguyên hoặc cho người dùng chọn xử lý rõ ràng).
- **Data Model & Relationships**: `projects` hasMany `tasks`, `notes`, `task_attachments` (morphMany).
- **Thành phần dự kiến**: `ProjectStatus` Enum, `ProjectController`, `ProjectService`, `ProjectPolicy`, `ProjectRequest`.
- **Luồng Frontend**: Danh sách dự án ở Sidebar & trang `Quản Lý Dự Án | Work App`, chi tiết dự án có tab Tổng quan / Công việc / Kanban / Ghi chú / Tài liệu.
- **Validation**: `name` required max 150, `color` hex hợp lệ, `target_end_date >= start_date`.
- **Module phụ thuộc**: `TASK`, `ATTACHMENT`, `REPORT`.
- **Edge cases**: Xóa mềm dự án đang có task chưa hoàn thành, dự án 0 task (tiến độ hiển thị 0% hoặc chưa có việc).
- **Test cases**: CRUD dự án, hoàn thành dự án không đóng task, lưu trữ/xóa mềm không mất task, ownership check.
- **Đã hoàn thành**: Chưa. **Chưa hoàn thành**: Toàn bộ module.
- **Known issues**: Chưa có.
