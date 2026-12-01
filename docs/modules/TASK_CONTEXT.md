# Module Context: TASK (Quản Lý Công Việc & Inbox)

- **Trạng thái**: `[ ] Chưa triển khai` (Phase 2)
- **Mục tiêu**: Là trung tâm dữ liệu công việc duy nhất (`tasks`); mọi module khác (Daily/Weekly/Monthly/Calendar/Project/Goal) đều tham chiếu về cùng `task_id`.
- **Phạm vi**: Tạo nhanh/chi tiết, sửa, xóa mềm, khôi phục, nhân bản, check hoàn thành/mở lại, ghim, sắp xếp, kéo thả, chuyển ngày, Inbox (`scheduled_date IS NULL`), gắn project/goal/tags, deadline, ưu tiên (`P1`–`P4`), trạng thái (`pending`, `in_progress`, `completed`, `on_hold`, `cancelled`), bulk actions, lưu trữ, lịch sử (`task_activities`), chế độ xem List/Kanban/Compact.
- **Business Rules**:
  - `scheduled_date` (`DATE`) độc lập với `deadline` (`DATETIME`). Đổi `scheduled_date` không tự đổi `deadline`.
  - Quá hạn là trạng thái suy ra động, không lưu cứng làm trạng thái chính.
  - Xóa mềm giữ tối thiểu 30 ngày, không xóa ngay attachments vật lý.
- **Data Model & Relationships**: `tasks` (belongsTo `User`, `Project`, `Goal`, `RecurringRule`, parent `Task`; hasMany `Task` subtasks, `TaskChecklist`, `TaskAttachment`, `TaskActivity`, `TaskRollover`, `TimeEntry`; belongsToMany `Tag`).
- **Thành phần dự kiến**: `TaskStatus` & `TaskPriority` Enums, `TaskController`, `TaskService`, `TaskPolicy`, `StoreTaskRequest`, `UpdateTaskRequest`, `TaskObserver`/`TaskActivityListener`.
- **Luồng Frontend**: List/Kanban/Compact view; click row mở Right Detail Drawer (desktop) hoặc Full-screen Dialog (mobile); optimistic UI check hoàn thành + Undo toast.
- **Validation**: `title` required, `status` in Enum, `priority` in Enum, `scheduled_date` format date, `scheduled_end_time >= scheduled_start_time`, `parent_id` không tạo vòng lặp.
- **Module phụ thuộc**: `PROJECT`, `GOAL`, `CHECKLIST`, `DAILY_PLAN`, `ATTACHMENT`.
- **Edge cases**: Chỉnh sửa đồng thời từ 2 tab/thiết bị (optimistic locking/updated_at check), bulk update, task không có ngày ở Inbox.
- **Test cases**: CRUD, soft delete & restore, đổi ngày không đổi deadline, hoàn thành/mở lại, bulk actions, ownership check.
- **Đã hoàn thành**: Chưa. **Chưa hoàn thành**: Toàn bộ module.
- **Known issues**: Chưa có.
