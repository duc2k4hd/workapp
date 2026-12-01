# Module Context: ROLLOVER (Tự Động Chuyển Công Việc)

- **Trạng thái**: `[x] Đã triển khai và kiểm thử thành công` (Phase 5 — chờ kiểm thử concurrency thực tế trên MySQL ở Phase 10)
- **Mục tiêu**: Tự động chuyển công việc chưa hoàn thành sang ngày tiếp theo lúc `00:00` (`Asia/Ho_Chi_Minh`), bảo toàn lịch sử ngày cũ và chống race condition.
- **Phạm vi đã triển khai**:
  - Auto rollover `00:00` (`workapp:rollover-tasks`) với `--date` và `--dry-run`, ghi log vào `scheduler_runs`.
  - Lọc chính xác: chỉ chuyển `pending`/`in_progress`, có `scheduled_date < targetDate`, `auto_rollover = true`, chưa xóa mềm, chưa lưu trữ; hỗ trợ `rollover_on_weekends = false` (chuyển sang ngày làm việc tiếp theo).
  - Bảo toàn `task_id`, `original_scheduled_date`, `deadline`, checklist, subtask, `actual_minutes`; ghi snapshot `end_of_day_status` + `rolled_over_to_date` vào `daily_plan_tasks` ngày cũ; đưa vào `daily_plan` ngày mới ở trạng thái `draft` (không tự `confirmed`).
  - Bảo vệ chống race condition & chạy trùng bằng `DB::transaction()`, `lockForUpdate()`, `UNIQUE(task_id, from_date, to_date)` và `SchedulerRunService`.
  - Phục hồi downtime (`workapp:reconcile-daily-plans` chạy mỗi 10 phút): đóng snapshot còn thiếu và chuyển thẳng việc tồn đọng về ngày hiện tại mà không tạo ngày trống giả.
  - Chuyển thủ công (`RolloverController@rolloverDay`, `rolloverTask`) và hoàn tác (`undoRollover`) kèm lịch sử chuyển ngày trong Task Detail Drawer.
- **Files hiện có**:
  - `app/Models/{TaskRollover,SchedulerRun}.php`, `app/Services/{RolloverService,SchedulerRunService}.php`
  - `app/Http/Controllers/RolloverController.php`
  - `app/Console/Commands/{RolloverTasksCommand,ReconcileDailyPlansCommand}.php`, `routes/console.php`
- **Test cases đã pass**: `tests/Feature/Automation/RolloverTest.php` (5 tests).
- **Known issues**: Cần chạy thêm integration test đa worker đồng thời trực tiếp trên MySQL thực tế ở Phase 10.
