# Module Context: REPORT (Báo Cáo & Thống Kê)

- **Trạng thái**: `[x] Đã triển khai và kiểm thử thành công` (Phase 8)
- **Mục tiêu**: Cung cấp số liệu hiệu suất trung thực, minh bạch công thức, không đếm trùng và hỗ trợ xuất dữ liệu an toàn.
- **Phạm vi**: Báo cáo Ngày/Tuần/Tháng/Quý/Năm/Tùy chọn; so sánh với kỳ trước; lọc theo Dự án/Mục tiêu/Tag; phát hiện task bị trì hoãn nhiều lần; xuất CSV (UTF-8 BOM) / Excel `.xlsx` (OOXML) / JSON.
- **Business Rules**:
  - Tỷ lệ hoàn thành = `valid_completed / valid_total * 100%` (loại `cancelled` khỏi mẫu số, thống kê `cancelled` riêng).
  - Kỳ/Ngày `valid_total === 0`: trả về `null` (hiển thị `"Chưa có dữ liệu"`).
  - Tổng hợp dùng `COUNT(DISTINCT task_id)`, tách rõ chỉ số task duy nhất với số lượt xuất hiện trong kế hoạch ngày (`daily_plan_snapshot`) và lượt `rollover_events`.
  - Dựa vào snapshot `daily_plan_tasks.end_of_day_status` cho chuỗi diễn biến từng ngày và lịch sử kế hoạch.
  - Xuất CSV/XLSX chống CSV Formula Injection (escape prefix `=`/`+`/`-`/`@`).
- **Data Model & Relationships**: Đọc từ `tasks`, `daily_plans`, `daily_plan_tasks`, `weekly_plan_tasks`, `task_rollovers`, `time_entries`, `projects`, `goals`.
- **Routes**: `reports.index` (`GET /reports`), `reports.export` (`GET /reports/export`).
- **Controllers & Services**: `ReportController`, `ReportService`, `ExportService`.
- **Luồng Frontend**: `resources/views/reports/index.blade.php` (`Báo Cáo Hiệu Suất | Work App`) tích hợp Task Detail Drawer, bộ lọc kỳ báo cáo, 4 KPI card so sánh, bảng diễn biến theo ngày/tháng, hiệu suất dự án & mục tiêu, bảng cảnh báo trì hoãn.
- **Validation**: `period in:day,week,month,quarter,year,custom`, `end_date >= start_date`, `format in:csv,xlsx,json`.
- **Module phụ thuộc**: `TASK`, `DAILY_PLAN`, `WEEKLY_PLAN`, `MONTHLY_PLAN`, `ROLLOVER`, `TIME_TRACKING`.
- **Test cases**: `ReportAndExportTest` (công thức loại `cancelled`, `valid_total=0` trả null, `DISTINCT task_id`, tách `rollover_count` vs `delayed_days`, xuất CSV BOM + chống injection, JSON, XLSX `ZipArchive`).
- **Đã hoàn thành**: Toàn bộ module Report & Export. **Chưa hoàn thành**: Không.
- **Known issues**: Chưa có.
