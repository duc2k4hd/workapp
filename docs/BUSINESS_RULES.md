# Quy Tắc Nghiệp Vụ Cốt Lõi — Work App

Tài liệu này là nguồn chân lý (Single Source of Truth) cho toàn bộ logic nghiệp vụ của Work App.

---

## 1. Phân biệt `scheduled_date` và `deadline`
- `scheduled_date` (`DATE`, nullable): Ngày người dùng dự kiến thực hiện công việc. Nếu `null`, task nằm ở **Inbox** (hoặc chưa phân bổ ngày).
- `original_scheduled_date` (`DATE`, nullable): Ngày dự kiến thực hiện ban đầu khi task lần đầu được lên lịch; **không thay đổi** khi task bị rollover.
- `deadline` (`DATETIME`, nullable): Hạn chót phải hoàn thành công việc.
- **Quy tắc**: Khi đổi `scheduled_date` (thủ công hoặc do rollover), `deadline` **không được tự động thay đổi**. Trạng thái "Quá hạn" (overdue) được suy ra động: `deadline !== null && deadline < now() && status NOT IN (completed, cancelled)`.

## 2. Mối liên hệ giữa Kế hoạch Ngày, Tuần và Tháng
- Một công việc chỉ tồn tại **1 bản ghi duy nhất** trong bảng `tasks` (`task_id`).
- Kế hoạch ngày (`daily_plans` + `daily_plan_tasks`), kế hoạch tuần (`weekly_plans` + `weekly_plan_tasks`), và kế hoạch tháng (`monthly_plans` + `monthly_plan_tasks`) đều **tham chiếu cùng `task_id`**.
- **Không bao giờ** nhân bản dòng trong `tasks` chỉ để hiển thị ở cả tuần và ngày.
- Tuần bắt đầu từ **Thứ Hai** và kết thúc **Chủ Nhật** (`week_start_date` luôn là Thứ Hai).
- Một tuần có thể giao giữa 2 tháng hoặc 2 năm (ví dụ: 29/12 – 04/01). Do đó `weekly_plans` **không** thuộc duy nhất 1 `monthly_plan_id`; thống kê tháng truy vấn theo khoảng `DATE` thực tế của tháng (`01` đến cuối tháng) và dùng `COUNT(DISTINCT task_id)` để không đếm trùng.

## 3. Trạng thái Kế hoạch Ngày (`daily_plans.status`)
- Các trạng thái: `draft` (Nháp), `confirmed` (Đã Xác Nhận), `closed` (Đã Tổng Kết), `rest_day` (Ngày Nghỉ).
- Ngày không có bản ghi `daily_plans` = **Chưa lập kế hoạch**.
- Ngày có task được rollover sang lúc `00:00`, hệ thống có thể tự tạo `daily_plan` ở trạng thái `draft` (hoặc gắn vào `daily_plan_tasks` của ngày mới ở trạng thái kế hoạch `draft`), nhưng **KHÔNG** tự động chuyển thành `confirmed`.
- Nhắc nhở `08:00` kiểm tra: nếu chưa có bản ghi `daily_plans` HOẶC `status === draft` (và không phải `rest_day`) thì gửi email nhắc xác nhận kế hoạch.
- Kế hoạch `closed` không cho phép xóa âm thầm; nếu sửa sau khi đóng phải ghi `task_activities` / audit log.

## 4. Nghiệp vụ Checklist & Subtask
- **Checklist item** (`task_checklists`): Bước nhỏ trong 1 task, không có deadline/project/rollover riêng.
- **Subtask** (`tasks.parent_id`): Là một `Task` thực thụ có ID, trạng thái, ngày riêng. Chống vòng lặp: không cho `parent_id = self.id` hoặc trỏ vào hậu duệ của chính nó.
- Khi hoàn thành toàn bộ checklist/subtask: gợi ý hoàn thành task cha (tùy chọn tự động hoàn thành mặc định **TẮT**).
- Khi hoàn thành task cha mà còn checklist/subtask chưa xong: hiển thị cảnh báo xác nhận, **không âm thầm** đánh dấu hoàn thành toàn bộ con.
- Khi mở lại task cha: **không** reset các checklist đã hoàn thành.

## 5. Công việc định kỳ (Recurring Tasks)
- Tách biệt `recurring_rules` (Template) và `tasks` (Instance có `recurring_rule_id` + `occurrence_key`).
- Ràng buộc `UNIQUE(recurring_rule_id, occurrence_key)` chống tạo trùng instance.
- Hỗ trợ: hàng ngày, ngày làm việc (T2–T6 hoặc theo cấu hình), hàng tuần, ngày cụ thể trong tuần, hàng tháng, hàng năm, mỗi X ngày/tuần/tháng, ngày cuối tháng.
- **Ngày 31**: Mặc định cấu hình `month_end_policy` (`skip` hoặc `last_day_of_month`), xử lý chuẩn tháng 28/29/30/31 và năm nhuận.
- Sửa quy tắc template không sửa đè các instance đã `completed` hoặc `cancelled`.
- Nếu instance cũ chưa xong khi đến kỳ mới: mặc định vẫn tạo instance mới độc lập (tùy chọn `skip_if_previous_incomplete` mặc định `false`).

## 6. Tự động chuyển tiếp công việc (Rollover) & Lịch sử
- Chạy lúc `00:00` theo `Asia/Ho_Chi_Minh`.
- **Điều kiện chuyển**: `scheduled_date < today` AND `scheduled_date IS NOT NULL` AND `status IN (pending, in_progress)` AND `auto_rollover = true` AND `deleted_at IS NULL` AND `archived_at IS NULL`.
- **Không chuyển**: `completed`, `cancelled`, `on_hold`, `scheduled_date IS NULL`, đã xóa mềm, đã lưu trữ, `auto_rollover = false`.
- **Bảo toàn dữ liệu**: Giữ nguyên `task_id`, `original_scheduled_date`, `deadline`, mô tả, checklist (và trạng thái đã check), subtask, attachments, project, goal, tags, `actual_minutes`. Chỉ cập nhật `scheduled_date = today`, tăng `rollover_count` (+1 cho mỗi lần chuyển), và ghi bản ghi vào `task_rollovers` (`UNIQUE(task_id, from_date, to_date)`).
- **Bảo toàn lịch sử ngày cũ**: Bảng `daily_plan_tasks` lưu snapshot cuối ngày (`end_of_day_status`, `rolled_over_to_date`, `completed_at_in_plan`). Khi task E chưa xong ngày 01/12 được chuyển sang 02/12 rồi hoàn thành vào 02/12:
  - Lịch sử ngày 01/12 vẫn giữ nguyên: E ở trạng thái chưa hoàn thành & đã chuyển tiếp sang 02/12 (ví dụ 4/5 = 80%).
  - Lịch sử ngày 02/12 ghi nhận E hoàn thành.
- **Phân biệt chỉ số trì hoãn**:
  - `rollover_count`: Số lần task bị chuyển tiếp qua các ngày/lần chạy.
  - `delayed_days`: Số ngày lịch chênh lệch giữa `original_scheduled_date` và `scheduled_date` (hoặc ngày hoàn thành). Hai chỉ số này tách biệt, không đánh đồng.

## 7. Idempotency, Race Condition & Phục hồi Downtime
- **Race condition khi hoàn thành task đúng lúc rollover**: Trong `RolloverService`, mỗi batch/task chạy trong `DB::transaction()` kết hợp `SELECT ... FOR UPDATE` (`lockForUpdate()`). Kiểm tra lại `status` và `scheduled_date` **bên trong transaction** trước khi cập nhật. Nếu user vừa check `completed` ở 23:59:59 hoặc 00:00:00, rollover bỏ qua task đó.
- **Chống chạy trùng**: Unique constraint `task_rollovers(task_id, from_date, to_date)` + bảng `scheduler_runs(command_name, run_date, status)` + `withoutOverlapping()`.
- **Phục hồi khi server downtime nhiều ngày**: `workapp:reconcile-daily-plans` phát hiện các ngày bị bỏ lỡ, đóng snapshot các ngày cũ dựa trên dữ liệu thực tế (không bịa dữ liệu giả), chuyển thẳng task tồn đọng đến `today` (ghi `from_date` -> `to_date` thực tế), và **không** gửi bù hàng loạt email nhắc nhở đã lỗi thời của các ngày trước.

## 8. Thông báo & Tránh gửi Email trùng
- **08:00**: Gửi email nhắc chưa xác nhận kế hoạch ngày (chỉ gửi 1 lần/ngày qua `idempotency_key = "daily_plan_reminder:{user_id}:{Y-m-d}"`).
- **22:00**: Gửi 1 email tổng hợp các task chưa hoàn thành trong ngày (chỉ gửi nếu còn >= 1 task `pending`/`in_progress`). Không rollover lúc 22:00; task hoàn thành lúc 23:30 vẫn tính là hoàn thành trong ngày trước khi rollover `00:00`.
- **Transactional Outbox / Delivery Log**: Lưu bản ghi `notification_deliveries` với `UNIQUE(idempotency_key)` trước hoặc cùng transaction; chỉ dispatch job sau `DB::afterCommit()`. Nếu SMTP lỗi, job retry theo backoff; nếu mail đã gửi nhưng DB chưa kịp cập nhật `sent`, reconciliation kiểm tra trạng thái `unknown`/`processing` để tránh spam lại.

## 9. Thống kê không đếm trùng & Công thức chuẩn
- **Tỷ lệ hoàn thành kế hoạch ngày**:
  `valid_completed / valid_total * 100%`
  Trong đó `valid_total` = tổng task trong `daily_plan_tasks` của ngày đó **loại trừ** các task có `end_of_day_status = cancelled`. `cancelled` được thống kê thành chỉ số riêng.
- Nếu `valid_total === 0`: trả về `null` (UI hiển thị *"Chưa có dữ liệu"*, không hiển thị 0% hay 100%).
- **Thống kê Tuần / Tháng / Quý / Năm**: Dùng `COUNT(DISTINCT task_id)` cho số lượng công việc duy nhất; tách riêng số liệu "lượt xuất hiện trong kế hoạch" và "số lần chuyển tiếp".

## 10. Time Tracking qua nửa đêm
- Chỉ cho phép tối đa 1 `time_entries` có `ended_at IS NULL` (hoặc `status = running`) cho mỗi `user_id`.
- Lưu `started_at`, `paused_at`, `ended_at` bằng UTC timestamp ở backend (không tin cậy `setInterval` frontend).
- Khi báo cáo thời lượng theo ngày (`Asia/Ho_Chi_Minh`), nếu 1 phiên kéo dài từ `23:30` ngày D đến `01:00` ngày D+1, hệ thống cắt và phân bổ đúng `30 phút` cho ngày D và `60 phút` cho ngày D+1.

## 11. Trải nghiệm Mobile & PWA
- Mobile dùng bottom navigation 5 mục: `Hôm Nay`, `Kế Hoạch`, `Thêm` (Quick Create ở giữa), `Lịch`, `Thêm Nữa`.
- Vùng chạm tối thiểu `44x44px`, input `>= 16px` tránh iOS zoom, xử lý `env(safe-area-inset-bottom)`.
- PWA Service Worker chỉ cache static assets (`public/assets/*`) và offline shell an toàn; **không** cache API/HTML chứa dữ liệu cá nhân; xóa cache khi logout.

## 12. Bảo mật dữ liệu cá nhân
- Dù chỉ có 1 Admin, 100% route nghiệp vụ phải qua `auth` middleware và kiểm tra `$model->user_id === auth()->id()`.
- Không lưu file nhạy cảm trên `public` disk. Backup lưu ngoài `public/` và yêu cầu xác thực khi tải.
