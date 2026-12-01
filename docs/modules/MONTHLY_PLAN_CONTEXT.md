# Module Context: MONTHLY_PLAN (Kế Hoạch Tháng)

- **Trạng thái**: `[ ] Chưa triển khai` (Phase 4)
- **Mục tiêu**: Quản lý mục tiêu tháng, các công việc lớn và phân bổ xuống các tuần/ngày mà không bị sai lệch khi tuần giao tháng/năm.
- **Phạm vi**: Mục tiêu tháng, chia nhỏ thành task, phân bổ theo tuần, đặt deadline, xem tiến độ tháng, tổng kết tháng, so sánh với tháng trước.
- **Business Rules**:
  - Một tuần có thể nằm ở 2 tháng hoặc 2 năm; DB không ép `weekly_plans` thuộc duy nhất 1 `monthly_plan_id`.
  - Thống kê tháng truy vấn theo khoảng `DATE` thực tế của tháng và `COUNT(DISTINCT task_id)`.
- **Data Model & Relationships**: `monthly_plans` (`UNIQUE(user_id, year, month)`) hasMany `monthly_plan_tasks` belongsTo `tasks`.
- **Thành phần dự kiến**: `MonthlyPlanController`, `MonthlyPlanService`, `MonthlyPlanRequest`.
- **Luồng Frontend**: Màn hình `Kế Hoạch Tháng | Work App` gồm mục tiêu tháng, danh sách task theo tuần, thanh tiến độ & bảng so sánh tháng trước.
- **Validation**: `year` 2020–2100, `month` 1–12.
- **Module phụ thuộc**: `TASK`, `WEEKLY_PLAN`, `GOAL`, `REPORT`.
- **Edge cases**: Tháng 2 năm nhuận, tuần giao tháng, tháng không có dữ liệu tháng trước để so sánh.
- **Test cases**: Tạo/tổng kết tháng, không đếm trùng task từ tuần giao tháng, so sánh đúng với tháng trước.
- **Đã hoàn thành**: Chưa. **Chưa hoàn thành**: Toàn bộ module.
- **Known issues**: Chưa có.
