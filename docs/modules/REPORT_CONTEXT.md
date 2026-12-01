# Module Context: REPORT (Báo Cáo & Thống Kê)

- **Trạng thái**: `[ ] Chưa triển khai` (Phase 8)
- **Mục tiêu**: Cung cấp số liệu hiệu suất trung thực, minh bạch công thức, không đếm trùng và hỗ trợ xuất dữ liệu.
- **Phạm vi**: Báo cáo Ngày/Tuần/Tháng/Quý/Năm/Tùy chọn; lọc theo Dự án/Mục tiêu/Tag; phát hiện task bị trì hoãn nhiều lần; so sánh giữa các kỳ; xuất Excel/CSV/JSON.
- **Business Rules**:
  - Tỷ lệ hoàn thành kế hoạch ngày = `valid_completed / valid_total * 100%` (loại `cancelled` khỏi mẫu số, thống kê `cancelled` riêng).
  - Ngày `valid_total === 0`: trả về `null` (hiển thị "Chưa có dữ liệu").
  - Tổng hợp Tuần/Tháng/Quý/Năm dùng `COUNT(DISTINCT task_id)`, phân biệt số task duy nhất vs lượt xuất hiện kế hoạch vs lượt rollover.
  - Dựa vào snapshot `daily_plan_tasks` cho lịch sử ngày cũ, không bị sai khi task được mở lại hoặc hoàn thành ở ngày mới.
- **Data Model & Relationships**: Đọc từ `tasks`, `daily_plans`, `daily_plan_tasks`, `task_rollovers`, `time_entries`, `projects`, `goals`.
- **Thành phần dự kiến**: `ReportController`, `ReportService`, `ExportService`.
- **Luồng Frontend**: `Báo Cáo Hiệu Suất | Work App`, bộ lọc kỳ báo cáo, bảng số liệu rõ ràng, biểu đồ vừa đủ (không lạm dụng).
- **Validation**: `start_date <= end_date`, format export in `csv|xlsx|json`.
- **Module phụ thuộc**: `TASK`, `DAILY_PLAN`, `WEEKLY_PLAN`, `MONTHLY_PLAN`, `ROLLOVER`, `TIME_TRACKING`.
- **Edge cases**: Tuần giao 2 tháng/2 năm, kế hoạch rỗng, task mở lại sau khi ngày đã đóng, time entry qua nửa đêm.
- **Test cases**: Công thức tỷ lệ, kế hoạch rỗng, loại `cancelled`, `COUNT(DISTINCT task_id)`, xuất CSV/JSON đúng dữ liệu.
- **Đã hoàn thành**: Chưa. **Chưa hoàn thành**: Toàn bộ module.
- **Known issues**: Chưa có.
