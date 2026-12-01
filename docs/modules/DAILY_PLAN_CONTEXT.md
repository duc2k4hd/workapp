# Module Context: DAILY_PLAN (Kế Hoạch Ngày)

- **Trạng thái**: `[ ] Chưa triển khai` (Phase 3)
- **Mục tiêu**: Module trọng tâm giúp lập kế hoạch, xác nhận cam kết đầu ngày, theo dõi phát sinh và tổng kết cuối ngày mà không làm sai lệch lịch sử.
- **Phạm vi**: Tạo kế hoạch hôm nay/ngày mai/ngày bất kỳ, chọn việc từ Inbox/Tuần/Tháng/Dự án, Top 3 ưu tiên, xác nhận kế hoạch, đánh dấu ngày nghỉ, tổng kết cuối ngày, thống kê & lịch sử kế hoạch, sao chép mẫu có chủ đích.
- **Business Rules**:
  - Tối đa 1 `daily_plans` cho mỗi `(user_id, planned_date)`.
  - Trạng thái: `draft`, `confirmed`, `closed`, `rest_day`.
  - Ngày có task rollover sang nhưng chưa xác nhận vẫn là `draft` (chưa xác nhận).
  - `daily_plan_tasks` lưu snapshot cuối ngày (`end_of_day_status`, `rolled_over_to_date`, `completed_at_in_plan`).
  - Kế hoạch `closed` không xóa/sửa âm thầm; sửa sau đóng phải ghi log.
- **Data Model & Relationships**: `daily_plans` hasMany `daily_plan_tasks` belongsTo `tasks`.
- **Thành phần dự kiến**: `PlanStatus` Enum, `DailyPlanController`, `DailyPlanService`, `DailyPlanRequest`.
- **Luồng Frontend**: Màn hình `Kế Hoạch Ngày | Work App`, thanh trạng thái kế hoạch (nút Xác nhận / Ngày nghỉ / Tổng kết cuối ngày), khu vực Top 3, danh sách việc theo kế hoạch & việc phát sinh (`is_unplanned`).
- **Validation**: `planned_date` (`DATE`), `top_priority` tối đa 3 task, `self_rating` 1–5.
- **Module phụ thuộc**: `TASK`, `WEEKLY_PLAN`, `MONTHLY_PLAN`, `ROLLOVER`, `NOTIFICATION`.
- **Edge cases**: Tạo trùng ngày (unique constraint), hoàn thành task sau 22:00 trước 00:00, kế hoạch rỗng, sửa kế hoạch đã `closed`.
- **Test cases**: Không tạo trùng ngày, xác nhận kế hoạch, `draft` vs `confirmed`, rollover không tự confirm, đếm chính xác phát sinh/hủy/hoàn thành, tổng kết ngày.
- **Đã hoàn thành**: Chưa. **Chưa hoàn thành**: Toàn bộ module.
- **Known issues**: Chưa có.
