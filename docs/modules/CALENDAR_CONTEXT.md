# Module Context: CALENDAR (Lịch Công Việc)

- **Trạng thái**: `[ ] Chưa triển khai` (Phase 7)
- **Mục tiêu**: Trực quan hóa công việc cả ngày, theo khung giờ, deadline và công việc định kỳ theo lịch; hỗ trợ tương tác nhanh và xuất ICS.
- **Phạm vi**: Chế độ Ngày, Tuần, Tháng, Agenda, Timeline; tạo task trực tiếp trên lịch; kéo thả đổi ngày/giờ; lọc dự án/tag/trạng thái; nút Hôm Nay; xuất `.ics`.
- **Business Rules**:
  - Phân biệt hiển thị theo `scheduled_date` (+ `scheduled_start_time`/`end_time`) và mốc `deadline`.
  - Đổi ngày trên lịch cập nhật `scheduled_date` (giữ nguyên `deadline`).
  - Mobile ưu tiên Agenda + Mini Calendar, không nhồi 7 cột tuần lên màn hình nhỏ.
- **Data Model & Relationships**: Đọc/cập nhật `tasks`, `recurring_rules` (hiện instance dự kiến hoặc đã sinh).
- **Thành phần dự kiến**: `CalendarController`, `CalendarService`, `IcsExportService`.
- **Luồng Frontend**: `Lịch Công Việc | Work App`, toolbar chuyển Ngày/Tuần/Tháng/Agenda, click ô ngày mở Quick Create hoặc Detail Drawer.
- **Validation**: Khoảng `start`–`end` hợp lệ, `scheduled_end_time >= scheduled_start_time`.
- **Module phụ thuộc**: `TASK`, `RECURRING_TASK`, `PROJECT`.
- **Edge cases**: Task kéo dài qua nửa đêm, nhiều task trùng giờ, chuyển múi giờ hiển thị `Asia/Ho_Chi_Minh`.
- **Test cases**: Render đúng theo khoảng ngày, kéo thả đổi `scheduled_date` không đổi `deadline`, xuất ICS hợp lệ RFC 5545.
- **Đã hoàn thành**: Chưa. **Chưa hoàn thành**: Toàn bộ module.
- **Known issues**: Chưa có.
