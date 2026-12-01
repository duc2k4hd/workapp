# Module Context: RECURRING_TASK (Công Việc Định Kỳ)

- **Trạng thái**: `[x] Đã triển khai và kiểm thử thành công` (Phase 5)
- **Mục tiêu**: Tự động sinh các instance công việc độc lập từ quy tắc lặp, đảm bảo chính xác lịch (ngày 31, năm nhuận) và không tạo trùng.
- **Phạm vi đã triển khai**:
  - Hỗ trợ đầy đủ `RecurrenceFrequency`: hàng ngày, các ngày làm việc (theo `user_settings.working_days`), hàng tuần, mỗi X ngày/tuần/tháng, hàng tháng, hàng năm, ngày cuối tháng.
  - Xử lý ngày 31 & 29/02 năm nhuận theo `month_end_policy` (`skip` hoặc `last_day`).
  - Giới hạn `end_date` hoặc `max_occurrences`, tùy chọn `skip_if_previous_incomplete`, tạm dừng/tiếp tục (`is_paused`), sinh tức thì cho hôm nay.
  - Chỉnh sửa quy tắc (`updateRule` scope `from_now` / `rule_only`) bảo toàn không ghi đè các instance đã `completed` hoặc `cancelled`.
  - Command `workapp:generate-recurring-tasks` chạy lịch `00:05` (`Asia/Ho_Chi_Minh`) với `withoutOverlapping()` và `SchedulerRunService`.
- **Files hiện có**:
  - `app/Enums/RecurrenceFrequency.php`, `app/Models/RecurringRule.php`, `app/Policies/RecurringRulePolicy.php`
  - `app/Services/{RecurrenceService,SchedulerRunService}.php`, `app/Http/Controllers/RecurringRuleController.php`, `app/Http/Requests/Recurring/StoreRecurringRuleRequest.php`
  - `app/Console/Commands/GenerateRecurringTasksCommand.php`, `routes/console.php`
  - `resources/views/recurring-tasks/index.blade.php`
- **Test cases đã pass**: `tests/Feature/Automation/RecurrenceTest.php` (3 tests).
- **Known issues**: Chưa có.
