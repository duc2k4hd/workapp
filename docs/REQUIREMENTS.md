# Yêu Cầu Hệ Thống — Work App

## 1. Phạm vi & Định vị sản phẩm
- **Sản phẩm**: Web Application quản lý công việc cá nhân chuyên sâu, sử dụng thực tế lâu dài tại `https://workapp.id.vn`.
- **Người dùng**: Duy nhất 1 tài khoản Admin cá nhân (không đa người dùng, không phân quyền nhóm, không đăng ký công khai).

## 2. Yêu cầu chức năng theo nhóm

### 2.1. Xác thực & Cá nhân hóa (Phase 1, 2)
- Đăng nhập, đăng xuất, ghi nhớ đăng nhập, đổi mật khẩu, quên/đặt lại mật khẩu qua email.
- Quản lý hồ sơ, avatar, email nhận thông báo, quản lý phiên đăng nhập & đăng xuất thiết bị khác, 2FA (nếu triển khai an toàn).
- Cài đặt hệ thống tập trung (tài khoản, công việc, thông báo, giao diện, dữ liệu).

### 2.2. Quản lý công việc, Checklist, Subtask, Dự án, Mục tiêu (Phase 2, 4)
- **Công việc**: Tạo nhanh/chi tiết, sửa, xóa mềm, khôi phục, nhân bản, hoàn thành/mở lại, ghim, sắp xếp, kéo thả, Inbox, bulk actions, lưu trữ, lịch sử hoạt động.
- **Phân loại**: Trạng thái (`pending`, `in_progress`, `completed`, `on_hold`, `cancelled`), Ưu tiên (`P1`–`P4`), Tags, Dự án, Mục tiêu.
- **Checklist & Subtask**: Phân biệt checklist item (bước nhỏ) và subtask (task con độc lập), chống vòng lặp cha-con, cảnh báo khi hoàn thành task cha còn item/subtask chưa xong.
- **Chế độ xem & Lọc**: List, Kanban, Calendar, Compact; nhóm theo ngày/trạng thái/dự án/ưu tiên; lưu bộ lọc.

### 2.3. Lập kế hoạch Ngày / Tuần / Tháng (Phase 3, 4)
- **Kế hoạch ngày**: Tối đa 1 bản ghi/ngày (`draft`, `confirmed`, `closed`, `rest_day`), Top 3 ưu tiên, chọn việc từ Inbox/Tuần/Tháng/Dự án, xác nhận kế hoạch, tổng kết cuối ngày, lịch sử kế hoạch.
- **Kế hoạch tuần**: Bắt đầu Thứ Hai, mục tiêu tuần, phân bổ task vào 7 ngày trong tuần (cùng `task_id`), tổng kết tuần.
- **Kế hoạch tháng**: Mục tiêu tháng, phân bổ vào tuần (hỗ trợ tuần giao 2 tháng/2 năm), theo dõi tiến độ & so sánh tháng trước.

### 2.4. Tự động hóa: Định kỳ & Chuyển tiếp (Phase 5)
- **Công việc định kỳ**: Tách `Recurrence Template` và `Task Instance`; hỗ trợ lặp ngày, ngày làm việc, tuần, tháng, năm, mỗi X ngày/tuần/tháng, ngày cuối tháng, xử lý ngày 31 & năm nhuận; tạm dừng/tiếp tục; sửa 1 lần / từ lần này / toàn chuỗi; chống tạo trùng.
- **Tự động chuyển tiếp (Rollover)**: Chạy lúc `00:00` (`Asia/Ho_Chi_Minh`), giữ nguyên `task_id` và toàn bộ dữ liệu liên quan, bảo toàn snapshot lịch sử ngày cũ, idempotent, chống race condition, có reconciliation job phục hồi khi server downtime.

### 2.5. Thông báo & Email (Phase 6)
- Nhắc chưa lập/chưa xác nhận kế hoạch ngày (mặc định `08:00`, trừ ngày nghỉ).
- Email tổng hợp việc chưa hoàn thành lúc `22:00` (không gửi nếu đã xong hết, không rollover lúc 22:00).
- Nhắc deadline, việc quá hạn, việc trì hoãn nhiều lần, báo cáo tuần/tháng.
- Trung tâm thông báo trong app + Delivery log + Outbox/Reconciliation + Retry an toàn.

### 2.6. Năng suất, Báo cáo, PWA, Backup (Phase 7, 8, 9, 10)
- **Calendar**: Ngày/Tuần/Tháng/Agenda/Timeline, xuất ICS.
- **Time Tracking & Focus**: 1 phiên active/tài khoản, lưu timestamp backend (xử lý qua nửa đêm), nhập thủ công có lịch sử, Focus Mode & Pomodoro.
- **Tìm kiếm & Ghi chú & Đính kèm**: Global Search / Command Palette (`Ctrl+K`/`Cmd+K`), ghi chú nhanh/ngày/task/dự án, upload đính kèm an toàn.
- **Báo cáo**: Ngày/Tuần/Tháng/Quý/Năm, công thức minh bạch không đếm trùng, phát hiện việc trì hoãn nhiều lần, xuất Excel/CSV/JSON.
- **PWA & Mobile**: Manifest, Service Worker (chỉ cache static assets & offline shell an toàn), bottom navigation 5 nút, thao tác chạm >= 44x44px.
- **Backup & Thùng rác**: Backup DB + files (không lưu trong public), restore có xác nhận, giữ thùng rác mặc định 30 ngày.

## 3. Yêu cầu phi chức năng
- **Hiệu năng**: Không N+1 query, pagination, index tối ưu, kiểm thử giả lập >= 10.000 tasks, 100 projects, nhiều năm lịch sử.
- **Bảo mật**: Bảo vệ toàn bộ route dữ liệu cá nhân, rate limiting, CSRF, XSS/SQLi prevention, upload validation, CSP & security headers.
- **Responsive**: Kiểm thử 320, 360, 375, 390, 414, 768, 1024, 1280, 1440, 1920px; không horizontal overflow.
- **Độ tin cậy**: Transaction + row-level lock + unique constraints + idempotency key cho rollover, recurrence và notification.
