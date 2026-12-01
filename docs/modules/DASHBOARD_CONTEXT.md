# Module Context: DASHBOARD (Tổng Quan)

- **Trạng thái**: `[ ] Chưa triển khai` (Phase 3 cơ bản, Phase 8 hoàn chỉnh)
- **Mục tiêu**: Cung cấp màn hình làm việc trung tâm thực dụng: thấy ngay kế hoạch hôm nay, việc cần làm, việc quá hạn, việc chuyển tiếp và tiến độ thực tế.
- **Phạm vi**: Ngày hiện tại (`Asia/Ho_Chi_Minh`), kế hoạch hôm nay, thống kê trong ngày (tổng/xong/chưa xong/đang làm/quá hạn/chuyển tiếp), tiến độ ngày/tuần/tháng, deadline sắp tới, P1/P2, mục tiêu đang chạy, việc định kỳ hôm nay, thời gian đã ghi nhận, ghi chú nhanh, thông báo chưa đọc, việc trì hoãn nhiều lần, tùy chỉnh widget.
- **Business Rules**:
  - Không hiển thị hero section hoặc câu chào chiếm diện tích.
  - Trên mobile ưu tiên danh sách việc hôm nay & thao tác nhanh hơn biểu đồ.
  - Số liệu thống kê phải khớp 100% công thức trong `BUSINESS_RULES.md` (không đếm trùng, không đếm `cancelled` vào mẫu số tỷ lệ).
- **Data Model & Relationships**: Tổng hợp read-only từ `daily_plans`, `daily_plan_tasks`, `tasks`, `goals`, `time_entries`, `notes`, `notifications`, `user_settings.dashboard_widgets`.
- **Thành phần dự kiến**: `DashboardController`, `DashboardService` (eager load & query tối ưu, không N+1).
- **Luồng Frontend**: Trang chủ sau đăng nhập (`Tổng Quan | Work App`), hỗ trợ check hoàn thành nhanh & mở Detail Drawer bên phải.
- **Validation**: Validate cấu hình ẩn/hiện & thứ tự widget khi lưu vào `user_settings`.
- **Module phụ thuộc**: `DAILY_PLAN`, `TASK`, `WEEKLY_PLAN`, `MONTHLY_PLAN`, `GOAL`, `TIME_TRACKING`, `NOTIFICATION`.
- **Edge cases**: Ngày chưa có kế hoạch, kế hoạch rỗng (hiển thị "Chưa có dữ liệu"), múi giờ chuyển ngày `00:00` VN.
- **Test cases**: Hiển thị đúng số liệu ngày/tuần/tháng, không N+1 query, lưu tùy chỉnh widget.
- **Đã hoàn thành**: Chưa. **Chưa hoàn thành**: Toàn bộ module.
- **Known issues**: Chưa có.
