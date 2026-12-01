# Module Context: RECURRING_TASK (Công Việc Định Kỳ)

- **Trạng thái**: `[ ] Chưa triển khai` (Phase 5)
- **Mục tiêu**: Tự động sinh các instance công việc độc lập từ quy tắc lặp, đảm bảo chính xác lịch (ngày 31, năm nhuận) và không tạo trùng.
- **Phạm vi**: Hỗ trợ lặp hàng ngày, ngày làm việc, hàng tuần, ngày cụ thể trong tuần, hàng tháng, hàng năm, mỗi X ngày/tuần/tháng, ngày cuối tháng; giới hạn ngày kết thúc hoặc số lần; tạm dừng/tiếp tục; sửa 1 lần / từ lần này / toàn chuỗi.
- **Business Rules**:
  - Tách `recurring_rules` (Template) và `tasks` (Instance).
  - Ràng buộc `UNIQUE(recurring_rule_id, occurrence_key)` chống tạo trùng.
  - Sửa template không sửa đè các instance đã hoàn thành/hủy.
  - Ngày 31: hỗ trợ `month_end_policy` (`skip` hoặc `last_day`).
  - Mặc định tạo instance mới ngay cả khi instance trước chưa xong (`skip_if_previous_incomplete = false`).
- **Data Model & Relationships**: `recurring_rules` hasMany `tasks`.
- **Thành phần dự kiến**: `RecurrenceFrequency` Enum, `RecurringRuleController`, `RecurrenceService`, `workapp:generate-recurring-tasks` command.
- **Luồng Frontend**: Form cấu hình lặp trong Task Drawer/Modal, màn hình quản lý chuỗi lặp (pause/resume/edit scope).
- **Validation**: `interval_value >= 1`, `end_date >= start_date`, `days_of_week` hợp lệ 1–7.
- **Module phụ thuộc**: `TASK`, `DAILY_PLAN`, `ROLLOVER`.
- **Edge cases**: Ngày 29/02 năm nhuận, ngày 31 tháng 2/4/6/9/11, server downtime nhiều ngày (chỉ sinh bù hợp lệ hoặc đến hạn hiện tại theo chính sách rõ ràng, không tạo trùng).
- **Test cases**: Tất cả loại lặp, ngày 31 (`skip`/`last_day`), năm nhuận, giới hạn số lần, pause/resume, unique key chống trùng, downtime.
- **Đã hoàn thành**: Chưa. **Chưa hoàn thành**: Toàn bộ module.
- **Known issues**: Chưa có.
