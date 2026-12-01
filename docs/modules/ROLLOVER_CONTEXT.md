# Module Context: ROLLOVER (Tự Động Chuyển Công Việc)

- **Trạng thái**: `[ ] Chưa triển khai` (Phase 5)
- **Mục tiêu**: Tự động chuyển công việc chưa hoàn thành sang ngày tiếp theo lúc `00:00` (`Asia/Ho_Chi_Minh`) với độ tin cậy tuyệt đối, bảo toàn lịch sử ngày cũ và chống race condition.
- **Phạm vi**: Auto rollover `00:00`, rollover thủ công (1 task hoặc hàng loạt), tắt auto-rollover cho từng task, xem lịch sử chuyển ngày, hoàn tác khi chưa xung đột, reconciliation job khi server downtime.
- **Business Rules**:
  - Chỉ chuyển task có `scheduled_date < today`, `status IN (pending, in_progress)`, `auto_rollover = true`, chưa xóa mềm, chưa lưu trữ.
  - Giữ nguyên `task_id`, `original_scheduled_date`, `deadline`, checklist, subtask, attachments, `actual_minutes`.
  - Cập nhật `daily_plan_tasks` của ngày cũ (`end_of_day_status`, `rolled_over_to_date`), tạo `task_rollovers` (`UNIQUE(task_id, from_date, to_date)`), tăng `rollover_count`.
  - Chạy trong `DB::transaction()` + `lockForUpdate()` kiểm tra lại trạng thái task bên trong transaction.
  - Ngày mới được rollover sang vẫn ở trạng thái `draft` (chưa xác nhận).
- **Data Model & Relationships**: `task_rollovers` (belongsTo `Task`), `daily_plan_tasks`, `scheduler_runs`.
- **Thành phần dự kiến**: `RolloverService`, `RolloverController` (manual/undo), `workapp:rollover-tasks`, `workapp:reconcile-daily-plans`.
- **Luồng Frontend**: Nhãn nhận biết task chuyển tiếp (`Chuyển tiếp x lần`), modal xem lịch sử chuyển ngày, nút chuyển ngày/hoàn tác.
- **Validation**: Ngày đích >= ngày hiện tại hoặc hợp lệ khi chuyển thủ công.
- **Module phụ thuộc**: `TASK`, `DAILY_PLAN`, `REPORT`.
- **Edge cases**: Chạy scheduler 2 lần, 2 worker đồng thời, user check hoàn thành lúc 23:59:59/00:00:00, DB rollback giữa chừng, server downtime nhiều ngày, chuyển qua cuối tháng/cuối năm/năm nhuận.
- **Test cases**: Toàn bộ ma trận rollover trong `TESTING_PLAN.md`, bao gồm MySQL concurrency integration test.
- **Đã hoàn thành**: Chưa. **Chưa hoàn thành**: Toàn bộ module.
- **Known issues**: Cần test locking trên MySQL thực tế (không chỉ SQLite).
