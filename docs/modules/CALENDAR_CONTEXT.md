# Module Context: CALENDAR (Lịch Công Việc)

- **Trạng thái**: `[x] Đã triển khai và kiểm thử thành công` (Phase 7)
- **Mục tiêu**: Trực quan hóa công việc cả ngày, theo khung giờ, deadline và công việc định kỳ theo lịch; hỗ trợ tương tác nhanh và xuất ICS.
- **Phạm vi**: Chế độ Ngày, Tuần, Tháng, Agenda; kéo thả đổi `scheduled_date`; lọc dự án/mức độ ưu tiên; nút Hôm Nay; xuất `.ics` chuẩn RFC 5545.
- **Business Rules**:
  - Phân biệt hiển thị theo `scheduled_date` (+ `scheduled_start_time`/`end_time`) và mốc `deadline`.
  - Đổi ngày trên lịch cập nhật `scheduled_date` (giữ nguyên `deadline`).
  - Mobile ưu tiên Agenda + Mini Calendar, không nhồi 7 cột tuần lên màn hình nhỏ.
- **Data Model & Relationships**: Đọc/cập nhật `tasks`, `recurring_rules` (hiển thị cả instance dự kiến trong khoảng xem).
- **Routes**: `calendar.index` (`GET /calendar`), `calendar.ics` (`GET /calendar/ics`), `calendar.tasks.move` (`PATCH /calendar/tasks/{task}/move`).
- **Controllers & Services**: `CalendarController`, `CalendarService`, `IcsExportService`.
- **Luồng Frontend**: `resources/views/calendar/index.blade.php` với toolbar chuyển Ngày/Tuần/Tháng/Agenda, drag-and-drop trong `resources/js/app.js` cập nhật trực tiếp qua `PATCH /calendar/tasks/{task}/move`, click mở Task Detail Drawer.
- **Validation**: `scheduled_date` (`Y-m-d`), `scheduled_start_time`/`scheduled_end_time` (`H:i`, `end >= start`).
- **Module phụ thuộc**: `TASK`, `RECURRING_TASK`, `PROJECT`.
- **Test cases**: `CalendarAndSearchTest` (render 4 mode, kéo thả đổi `scheduled_date` không đổi `deadline`, ownership check 403, xuất ICS RFC 5545).
- **Đã hoàn thành**: Toàn bộ module Calendar & xuất ICS. **Chưa hoàn thành**: Không.
- **Known issues**: Chưa có.
