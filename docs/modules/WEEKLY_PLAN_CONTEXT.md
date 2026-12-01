# Module Context: WEEKLY_PLAN (Kế Hoạch Tuần)

- **Trạng thái**: `[ ] Chưa triển khai` (Phase 4)
- **Mục tiêu**: Lập kế hoạch và phân bổ khối lượng công việc cho tuần (Thứ Hai – Chủ Nhật), đồng bộ `task_id` với kế hoạch ngày.
- **Phạm vi**: Tạo kế hoạch tuần, mục tiêu tuần, thêm task, phân bổ vào từng ngày trong tuần hoặc để chưa phân bổ, kéo thả chuyển ngày, xem khối lượng mỗi ngày, tổng kết tuần, lập kế hoạch tuần tiếp theo.
- **Business Rules**:
  - `week_start_date` luôn là Thứ Hai, `week_end_date` là Chủ Nhật.
  - Tham chiếu cùng `task_id` với `daily_plans`, không tạo task trùng.
  - Thống kê tuần không đếm trùng `task_id` dù task xuất hiện ở nhiều ngày (do rollover).
- **Data Model & Relationships**: `weekly_plans` (`UNIQUE(user_id, week_start_date)`) hasMany `weekly_plan_tasks` belongsTo `tasks`.
- **Thành phần dự kiến**: `WeeklyPlanController`, `WeeklyPlanService`, `WeeklyPlanRequest`.
- **Luồng Frontend**: Desktop hiển thị 7 cột ngày + cột chưa phân bổ; Mobile dùng horizontal date selector + danh sách agenda theo ngày.
- **Validation**: `week_start_date` phải là ngày Thứ Hai; `assigned_date` nằm trong `[week_start_date, week_end_date]`.
- **Module phụ thuộc**: `TASK`, `DAILY_PLAN`, `MONTHLY_PLAN`, `REPORT`.
- **Edge cases**: Tuần giao giữa 2 tháng hoặc 2 năm (29/12 – 04/01), phân bổ task vào ngày đã qua.
- **Test cases**: Tạo tuần bắt buộc Thứ Hai, phân bổ ngày đồng bộ `tasks.scheduled_date` & `daily_plan_tasks`, thống kê không đếm trùng task rollover trong tuần.
- **Đã hoàn thành**: Chưa. **Chưa hoàn thành**: Toàn bộ module.
- **Known issues**: Chưa có.
