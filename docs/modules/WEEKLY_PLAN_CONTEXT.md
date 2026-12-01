# Module Context: WEEKLY_PLAN (Kế Hoạch Tuần)

- **Trạng thái**: `[x] Đã triển khai và kiểm thử thành công` (Phase 4)
- **Mục tiêu**: Lập kế hoạch và phân bổ khối lượng công việc cho tuần (Thứ Hai – Chủ Nhật), đồng bộ `task_id` với kế hoạch ngày.
- **Phạm vi đã triển khai**:
  - Chuẩn hóa tuần bắt đầu Thứ Hai (`week_start_date`) đến Chủ Nhật (`week_end_date`), ràng buộc `UNIQUE(user_id, week_start_date)`.
  - Mục tiêu tuần, thêm việc mới hoặc chọn từ Inbox, phân bổ công việc vào từng ngày trong tuần hoặc giữ ở danh sách chưa phân bổ ngày, xác nhận & tổng kết tuần.
  - Đồng bộ cùng `task_id` khi phân bổ ngày (`tasks.scheduled_date` + `daily_plan_tasks` nếu ngày đó đã có kế hoạch chưa đóng).
  - Thống kê tuần dựa trên `DISTINCT task_id` (không đếm trùng khi task xuất hiện ở nhiều ngày) và khối lượng từng ngày T2–CN.
  - Giao diện 7 cột trên desktop / stack agenda theo ngày trên mobile.
- **Files hiện có**:
  - `app/Models/{WeeklyPlan,WeeklyPlanTask}.php`, `app/Policies/WeeklyPlanPolicy.php`
  - `app/Services/WeeklyPlanService.php`, `app/Http/Controllers/WeeklyPlanController.php`
  - `resources/views/weekly-plans/index.blade.php`
- **Test cases đã pass**: `tests/Feature/Planning/WeeklyAndMonthlyPlanTest.php` (bao gồm kiểm tra Thứ Hai, validate ngoài tuần, không đếm trùng).
- **Known issues**: Chưa có.
