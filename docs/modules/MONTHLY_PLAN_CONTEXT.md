# Module Context: MONTHLY_PLAN (Kế Hoạch Tháng)

- **Trạng thái**: `[x] Đã triển khai và kiểm thử thành công` (Phase 4)
- **Mục tiêu**: Quản lý mục tiêu tháng, các công việc lớn phân bổ theo tuần và thống kê chính xác kể cả tuần giao 2 tháng/2 năm.
- **Phạm vi đã triển khai**:
  - Kế hoạch tháng (`UNIQUE(user_id, year, month)`), mục tiêu tháng, thêm việc mới hoặc chọn việc có sẵn, gán tuần dự kiến (`target_week_number`), xác nhận & tổng kết tháng.
  - Thống kê tháng dùng `whereDate` theo khoảng ngày thực tế của tháng và hợp nhất theo `DISTINCT task_id` (với `weekly_plan_tasks` chỉ tính phần `assigned_date` rơi vào tháng đang xem).
  - So sánh tỷ lệ hoàn thành với tháng trước.
- **Files hiện có**:
  - `app/Models/{MonthlyPlan,MonthlyPlanTask}.php`, `app/Policies/MonthlyPlanPolicy.php`
  - `app/Services/MonthlyPlanService.php`, `app/Http/Controllers/MonthlyPlanController.php`
  - `resources/views/monthly-plans/index.blade.php`
- **Test cases đã pass**: `tests/Feature/Planning/WeeklyAndMonthlyPlanTest.php` (bao gồm tuần giao năm `28/12/2026 – 03/01/2027`).
- **Known issues**: Chưa có.
