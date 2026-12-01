# Kế Hoạch Kiểm Thử & Test Matrix — Work App

## 1. Phân loại Test
- `tests/Unit/`: Pure logic (Enums, công thức tính tỷ lệ hoàn thành, tính ngày định kỳ ngày 31/năm nhuận, cắt thời lượng time tracking qua nửa đêm).
- `tests/Feature/`: HTTP endpoints, FormRequest validation, Authentication, Authorization/Ownership, CRUD các module, `Mail::fake`, `Notification::fake`, `Queue::fake`, `Storage::fake`.
- `tests/Integration/`: Database transactions, Unique constraints, Row-level locking (`RolloverService`, `RecurrenceService`, `NotificationDispatcher`), kiểm thử với MySQL thực tế và dữ liệu giả lập lớn (>= 10.000 tasks, 100 projects).
- `tests/Browser/`: E2E UI & Responsive trên các kích thước `320px`–`1920px` (Playwright/Dusk).

## 2. Test Matrix Trọng Tâm

| Module | Test Cases Bắt Buộc |
| :--- | :--- |
| **Auth** | Login đúng/sai, rate limit brute-force, logout, chưa login bị chặn, đổi/reset mật khẩu, session invalidation, kiểm tra mọi route nghiệp vụ có `auth` middleware. |
| **Task & Checklist** | CRUD, soft delete & khôi phục, đổi deadline không đổi `scheduled_date`, hoàn thành/mở lại, chống vòng lặp subtask, cảnh báo hoàn thành cha khi con chưa xong, mở lại cha không reset checklist, optimistic conflict. |
| **Daily Plan** | Tối đa 1 plan/ngày (unique), xác nhận kế hoạch, `draft` vs `confirmed` vs `rest_day`, task rollover sang không tự thành `confirmed`, việc phát sinh, tổng kết ngày, đếm chính xác. |
| **Rollover** | 5 việc xong 3 chuyển 2; xong hết không chuyển; `on_hold`/`cancelled`/`deleted`/`auto_rollover=false`/không ngày không chuyển; giữ `task_id`, `deadline`, `original_scheduled_date`, checklist; qua tháng/năm/năm nhuận; chạy scheduler 2 lần; 2 worker đồng thời; user check xong đúng lúc rollover; DB rollback giữa chừng; server downtime nhiều ngày; hoàn thành 23:30 trước `00:00`; hoàn thành ngày mới không làm sai tỷ lệ ngày cũ. |
| **Recurrence** | Hàng ngày, ngày làm việc, tuần, tháng, ngày 31 (`skip`/`last_day`), năm nhuận, giới hạn số lần, `end_date`, pause/resume, không tạo trùng (unique key), instance trước chưa xong, downtime. |
| **Notification** | `08:00` chưa lập/`draft` -> gửi; `confirmed`/`rest_day` -> không gửi; `22:00` còn việc -> gửi 1 mail tổng hợp; xong hết -> không gửi; đổi giờ; queue retry; SMTP fail không trùng delivery; đúng domain `workapp.id.vn` & timezone VN; `Mail::fake` trong test. |
| **Report** | Công thức loại `cancelled` khỏi mẫu số; ngày rỗng hiển thị "Chưa có dữ liệu"; tuần giao 2 tháng/2 năm không đếm trùng `task_id`; time entry qua nửa đêm chia đúng 2 ngày; mở lại task không sai snapshot cũ. |
| **UI & Mobile** | Quick Create mobile, check & Undo, drawer, bottom sheet, full-screen dialog, filter, calendar, keyboard shortcuts (`Ctrl+K`), mất mạng, không horizontal overflow tại `320px`–`1920px`, không lỗi JS console. |

## 3. Quy tắc kiểm thử
- Sử dụng `Carbon::setTestNow()` / `$this->travelTo()` cho mọi test liên quan đến thời gian, `00:00`, `08:00`, `22:00`.
- Không sửa expectation sai để làm test xanh; không skip test lỗi.
- Mục tiêu coverage logic nghiệp vụ cốt lõi: >= 90%.
