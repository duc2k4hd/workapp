# Module Context: GOAL (Quản Lý Mục Tiêu)

- **Trạng thái**: `[ ] Chưa triển khai` (Phase 4)
- **Mục tiêu**: Theo dõi mục tiêu cá nhân đa tầm nhìn (ngày, tuần, tháng, quý, năm, dài hạn) gắn với các cột mốc và công việc thực tế.
- **Phạm vi**: CRUD mục tiêu (lý do, tiêu chí thành công, deadline, đánh giá), `goal_milestones`, gắn task vào mục tiêu, 3 chế độ tính tiến độ rõ ràng.
- **Business Rules**:
  - Mỗi mục tiêu chọn **1 phương pháp tính tiến độ duy nhất** (`progress_mode`):
    1. `task_count`: `completed_tasks / total_non_cancelled_tasks * 100%`.
    2. `metric`: `current_value / target_value * 100%` (dùng `DECIMAL`, không dùng `FLOAT`).
    3. `manual`: Giá trị `0–100` nhập thủ công.
  - Không trộn lẫn các công thức gây sai số.
- **Data Model & Relationships**: `goals` hasMany `goal_milestones`, hasMany `tasks`.
- **Thành phần dự kiến**: `GoalHorizon` & `GoalProgressMode` Enums, `GoalController`, `GoalService`, `GoalMilestoneController`, `GoalPolicy`.
- **Luồng Frontend**: `Quản Lý Mục Tiêu | Work App`, nhóm theo tầm nhìn, thanh tiến độ & danh sách cột mốc check nhanh.
- **Validation**: `target_value > 0` khi `progress_mode = metric`, `manual_progress` 0–100.
- **Module phụ thuộc**: `TASK`, `MONTHLY_PLAN`, `REPORT`.
- **Edge cases**: `target_value = 0`, mục tiêu gắn 0 task ở chế độ `task_count`, đổi `progress_mode` giữa chừng.
- **Test cases**: Tính đúng 3 chế độ tiến độ, cập nhật milestone, liên kết task, ownership check.
- **Đã hoàn thành**: Chưa. **Chưa hoàn thành**: Toàn bộ module.
- **Known issues**: Chưa có.
